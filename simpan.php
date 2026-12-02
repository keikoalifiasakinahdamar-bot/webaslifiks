<?php
// Proses TAMBAH: siswa (default), ?aksi=kompetensi, ?aksi=user
require 'konek.php';
wajib_login();
wajib_post();
$aksi = $_GET['aksi'] ?? 'siswa';

if ($aksi === 'kompetensi') {
    $k = trim($_POST['kode'] ?? ''); $n = trim($_POST['nama'] ?? '');
    if ($k === '' || $n === '') balik("tampil.php?page=kompetensi", "Kode dan kompetensi wajib diisi.", false);
    $c = $db->prepare("SELECT 1 FROM kategori_kelompok WHERE kode=?");
    $c->bind_param("s", $k); $c->execute();
    if ($c->get_result()->num_rows) balik("tampil.php?page=kompetensi", "Kode sudah ada.", false);
    $s = $db->prepare("INSERT INTO kategori_kelompok (kode,kompetensi) VALUES (?,?)");
    $s->bind_param("ss", $k, $n); $s->execute();
    pindah("tampil.php?page=kompetensi");
}

if ($aksi === 'user') {
    $u = trim($_POST['username'] ?? ''); $p = $_POST['password'] ?? ''; $st = $_POST['status'] ?? '';
    if ($u === '' || strlen($p) < 6 || !in_array($st, ['aktif','nonaktif']))
        balik("tampil.php?page=user", "Username wajib diisi, password minimal 6 karakter.", false);
    $c = $db->prepare("SELECT 1 FROM login_user WHERE `user`=?");
    $c->bind_param("s", $u); $c->execute();
    if ($c->get_result()->num_rows) balik("tampil.php?page=user", "Username sudah dipakai.", false);
    $h = password_hash($p, PASSWORD_DEFAULT);
    $s = $db->prepare("INSERT INTO login_user (`user`,`password`,`status`) VALUES (?,?,?)");
    $s->bind_param("sss", $u, $h, $st); $s->execute();
    pindah("tampil.php?page=user");
}

// ---- tambah siswa ----
$err = "";
$d = ambil_input_siswa($db, $err);
if ($d === false) balik("form_input.php", $err);

$foto = $d['foto'] ?? "";
$s = $db->prepare("INSERT INTO nama_kelas (kode,kompetensi,nis,nama,tahun_angkatan,file_foto) VALUES (?,?,?,?,?,?)");
$s->bind_param("ssssss", $d['kode'], $d['kompetensi'], $d['nis'], $d['nama'], $d['thn'], $foto);
$s->execute();
pindah("tampil.php");
