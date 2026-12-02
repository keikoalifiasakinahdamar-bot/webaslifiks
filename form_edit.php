<?php
require 'konek.php';
wajib_login();
$no = (int)($_GET['no'] ?? 0);
$s = $db->prepare("SELECT * FROM nama_kelas WHERE `no`=?");
$s->bind_param("i", $no); $s->execute();
$d = $s->get_result()->fetch_assoc();
if (!$d) pindah("tampil.php");
if (!empty($_SESSION['old'])) { $d = array_merge($d, $_SESSION['old']); unset($_SESSION['old']); }

header_halaman($db, 'edit');
?>
<h3>Edit Siswa</h3>
<form method="POST" action="update.php" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <input type="hidden" name="no" value="<?= $no ?>">
  Kompetensi<br>
  <select name="kode" required><option value="">-- Pilih --</option>
    <?php foreach (daftar_kompetensi($db) as $k): ?>
      <option value="<?= e($k['kode']) ?>" <?= $d['kode']===$k['kode']?'selected':'' ?>><?= e($k['kompetensi']) ?> (<?= e($k['kode']) ?>)</option>
    <?php endforeach; ?>
  </select><br>
  NIS<br><input type="text" name="nis" value="<?= e($d['nis']) ?>" required><br>
  Nama<br><input type="text" name="nama" value="<?= e($d['nama']) ?>" required><br>
  Tahun Angkatan<br><input type="text" name="tahun_angkatan" value="<?= e($d['tahun_angkatan']) ?>" required><br>
  Foto (kosongkan jika tidak diganti)<br>
  <?php if (!empty($d['file_foto'])) echo "<img class='foto' src='fotoup/".e(rawurlencode($d['file_foto']))."'><br>"; ?>
  <input type="file" name="foto" accept="image/*"><br><br>
  <button>Simpan</button> <a href="tampil.php">Batal</a>
</form>
<?php akhir_halaman();
