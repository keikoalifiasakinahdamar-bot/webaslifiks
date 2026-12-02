<?php
require 'konek.php';
header_halaman($db, 'input');
$d = array_merge(['kode'=>'','nis'=>'','nama'=>'','tahun_angkatan'=>date('Y')], $_SESSION['old'] ?? []);
unset($_SESSION['old']);
?>
<h3>Tambah Siswa</h3>
<form method="POST" action="simpan.php" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  Kompetensi<br>
  <select name="kode" required><option value="">-- Pilih --</option>
    <?php foreach (daftar_kompetensi($db) as $k): ?>
      <option value="<?= e($k['kode']) ?>" <?= $d['kode']===$k['kode']?'selected':'' ?>><?= e($k['kompetensi']) ?> (<?= e($k['kode']) ?>)</option>
    <?php endforeach; ?>
  </select><br>
  NIS<br><input type="text" name="nis" value="<?= e($d['nis']) ?>" required><br>
  Nama<br><input type="text" name="nama" value="<?= e($d['nama']) ?>" required><br>
  Tahun Angkatan<br><input type="text" name="tahun_angkatan" value="<?= e($d['tahun_angkatan']) ?>" required><br>
  Foto<br><input type="file" name="foto" accept="image/*"><br><br>
  <button>Simpan</button> <a href="tampil.php">Batal</a>
</form>
<?php akhir_halaman();
