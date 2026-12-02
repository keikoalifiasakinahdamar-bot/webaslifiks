<?php
// Proses EDIT siswa
require 'konek.php';
wajib_login();
wajib_post();

$no = (int)($_POST['no'] ?? 0);
$err = "";
$d = ambil_input_siswa($db, $err);
if ($d === false) balik("form_edit.php?no=$no", $err);

if ($d['foto']) {
    // foto diganti: hapus foto lama
    $q = $db->prepare("SELECT file_foto FROM nama_kelas WHERE `no`=?");
    $q->bind_param("i", $no); $q->execute();
    if ($lama = $q->get_result()->fetch_assoc()) hapus_file_foto($lama['file_foto']);

    $s = $db->prepare("UPDATE nama_kelas SET kode=?,kompetensi=?,nis=?,nama=?,tahun_angkatan=?,file_foto=? WHERE `no`=?");
    $s->bind_param("ssssssi", $d['kode'], $d['kompetensi'], $d['nis'], $d['nama'], $d['thn'], $d['foto'], $no);
} else {
    $s = $db->prepare("UPDATE nama_kelas SET kode=?,kompetensi=?,nis=?,nama=?,tahun_angkatan=? WHERE `no`=?");
    $s->bind_param("sssssi", $d['kode'], $d['kompetensi'], $d['nis'], $d['nama'], $d['thn'], $no);
}
$s->execute();
pindah("tampil.php");
