<?php
// Proses HAPUS siswa
require 'konek.php';
wajib_login();
wajib_post();

$no = (int)($_POST['no'] ?? 0);
$s = $db->prepare("SELECT file_foto FROM nama_kelas WHERE `no`=?");
$s->bind_param("i", $no); $s->execute();
if ($r = $s->get_result()->fetch_assoc()) {
    hapus_file_foto($r['file_foto']);
    $d = $db->prepare("DELETE FROM nama_kelas WHERE `no`=?");
    $d->bind_param("i", $no); $d->execute();
}
pindah("tampil.php");
