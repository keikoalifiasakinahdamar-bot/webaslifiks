<?php
// Halaman utama: daftar siswa. Juga: ?page=login, logout, kompetensi, user
require 'konek.php';
$page = $_GET['page'] ?? 'home';

// ---------- LOGOUT ----------
if ($page === 'logout') { session_destroy(); pindah("tampil.php?page=login"); }

// ---------- LOGIN ----------
if ($page === 'login') {
    $err = "";
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        cek_csrf();
        $s = $db->prepare("SELECT `no`, `user`, `password`, `status` FROM login_user WHERE `user`=?");
        $s->bind_param("s", $_POST['username']); $s->execute();
        $u = $s->get_result()->fetch_assoc();
        if ($u && $u['status'] !== 'nonaktif') {
            $pw = $u['password'];
            $sudah_hash = (bool)password_get_info($pw)['algo'];
            // Password lama (teks biasa) dicocokkan, lalu otomatis diubah jadi hash
            $ok = $sudah_hash ? password_verify($_POST['password'], $pw)
                              : hash_equals($pw, $_POST['password']);
            if ($ok) {
                if (!$sudah_hash) {
                    $h = password_hash($_POST['password'], PASSWORD_DEFAULT);
                    $up = $db->prepare("UPDATE login_user SET `password`=? WHERE `no`=?");
                    $up->bind_param("si", $h, $u['no']); $up->execute();
                }
                session_regenerate_id(true);
                $_SESSION['user'] = $u['user'];
                pindah("tampil.php");
            }
        }
        $err = "Username/password salah atau akun nonaktif.";
    }
    kepala_html('Login'); ?>
<div class="bingkai" style="max-width:380px"><div class="banner">Login</div><div class="konten">
  <?php if ($err) echo "<p class='error'>".e($err)."</p>"; ?>
  <form method="POST">
    <input type="hidden" name="csrf" value="<?= csrf() ?>">
    Username<br><input type="text" name="username" required><br>
    Password<br><input type="password" name="password" required><br><br>
    <button>Masuk</button>
  </form>
</div></div>
</body></html>
<?php
    exit;
}

// ---------- HALAMAN LAIN (wajib login) ----------
header_halaman($db, $page);

if ($page === 'kompetensi'): ?>
  <h3>Kompetensi</h3>
  <table><tr><th>No</th><th>Kode</th><th>Kompetensi</th></tr>
    <?php foreach (daftar_kompetensi($db) as $i => $k): ?>
    <tr><td><?= $i+1 ?></td><td><?= e($k['kode']) ?></td><td><?= e($k['kompetensi']) ?></td></tr>
    <?php endforeach; ?>
  </table>
  <h4>Tambah Kompetensi</h4>
  <form method="POST" action="simpan.php?aksi=kompetensi"><input type="hidden" name="csrf" value="<?= csrf() ?>">
    Kode<br><input type="text" name="kode" required><br>
    Kompetensi<br><input type="text" name="nama" required><br><br>
    <button>Tambah</button>
  </form>

<?php elseif ($page === 'user'):
  $users = $db->query("SELECT `user`,`status` FROM login_user ORDER BY `no`")->fetch_all(MYSQLI_ASSOC); ?>
  <h3>Pengguna</h3>
  <table><tr><th>No</th><th>Username</th><th>Status</th></tr>
    <?php foreach ($users as $i => $u): ?>
    <tr><td><?= $i+1 ?></td><td><?= e($u['user']) ?></td><td><?= e($u['status']) ?></td></tr>
    <?php endforeach; ?>
  </table>
  <h4>Tambah Pengguna</h4>
  <form method="POST" action="simpan.php?aksi=user"><input type="hidden" name="csrf" value="<?= csrf() ?>">
    Username<br><input type="text" name="username" required><br>
    Password (min. 6 karakter)<br><input type="password" name="password" required><br>
    Status<br><select name="status"><option>aktif</option><option>nonaktif</option></select><br><br>
    <button>Tambah</button>
  </form>

<?php elseif ($page === 'home'):
  $kode_aktif = $_GET['kode'] ?? '';
  if ($kode_aktif !== '') {
      $st = $db->prepare("SELECT * FROM nama_kelas WHERE kode=? ORDER BY `no`");
      $st->bind_param("s", $kode_aktif);
  } else {
      $st = $db->prepare("SELECT * FROM nama_kelas ORDER BY `no`");
  }
  $st->execute(); $rows = $st->get_result(); ?>
  <h3>Data Siswa</h3>
  <?php if ($rows->num_rows === 0): ?>
    <p>Data masih kosong.</p>
  <?php else: ?>
  <table>
    <tr><th>No</th><th>Kode</th><th>Kompetensi</th><th>NIS</th><th>Nama</th><th>Angkatan</th><th>Foto</th><th>Aksi</th></tr>
    <?php $n = 1; foreach ($rows as $r): ?>
    <tr>
      <td><?= $n++ ?></td>
      <td><?= e($r['kode']) ?></td>
      <td><?= e($r['kompetensi']) ?></td>
      <td><?= e($r['nis']) ?></td>
      <td><?= e($r['nama']) ?></td>
      <td><?= e($r['tahun_angkatan']) ?></td>
      <td><?= $r['file_foto'] ? "<img class='foto' src='fotoup/".e(rawurlencode($r['file_foto']))."'>" : "-" ?></td>
      <td>
        <a class="btn" href="form_edit.php?no=<?= (int)$r['no'] ?>">Edit</a>
        <form method="POST" action="delete.php" style="display:inline" onsubmit="return confirm('Hapus data ini?')">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <input type="hidden" name="no" value="<?= (int)$r['no'] ?>">
          <button class="merah">Hapus</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>

<?php else: echo "<p>Halaman tidak ditemukan.</p>"; endif;

akhir_halaman();
