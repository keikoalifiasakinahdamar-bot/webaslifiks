<?php
// ===== KONEKSI + FUNGSI BANTU + TAMPILAN (di-include semua halaman) =====
session_start();
// ---------- KONEKSI DATABASE ----------
// Error ditangani sendiri (tanpa stack trace) supaya pesannya jelas.
mysqli_report(MYSQLI_REPORT_OFF);

// Akun yang dicoba berurutan sampai ada yang berhasil:
//  - keiko / Admin123 : VM Ubuntu (dan XAMPP kalau user ini sudah dibuat)
//  - root  / (kosong) : khusus XAMPP di Windows
$akun_db = [['keiko', 'Admin123']];
if (stripos(PHP_OS, 'WIN') === 0) $akun_db[] = ['root', ''];

$db = null; $db_errno = 0; $db_error = '';
foreach ($akun_db as [$dbu, $dbp]) {
    $k = @mysqli_connect('localhost', $dbu, $dbp, 'ujian_keiko');
    if ($k) { $db = $k; break; }
    // simpan error yang paling informatif (selain "access denied")
    if ($db_errno === 0 || mysqli_connect_errno() != 1045) {
        $db_errno = mysqli_connect_errno(); $db_error = mysqli_connect_error();
    }
}
unset($k, $dbu, $dbp);

if (!$db) {
    $saran = [
        1045 => 'Username/password database salah, atau user keiko belum dibuat.',
        1049 => 'Database ujian_keiko belum ada. Buat database lalu import ujian_keiko.sql.',
        2002 => 'MySQL/MariaDB belum berjalan. Nyalakan dulu (XAMPP: tombol Start pada MySQL).',
    ];
    http_response_code(500);
    die("<h3>Koneksi database gagal</h3><p>" . htmlspecialchars($db_error) . " (kode $db_errno)</p><p>"
        . htmlspecialchars($saran[$db_errno] ?? '') . "</p>");
}
$db->set_charset("utf8mb4");
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);   // query berikutnya: error jadi exception

define('FOLDER_FOTO', __DIR__ . '/fotoup/');

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function pindah($url) { header("Location: $url"); exit; }

function csrf() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function cek_csrf() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) die("Token tidak valid.");
}
function wajib_login() {
    if (empty($_SESSION['user'])) pindah("tampil.php?page=login");
}
function wajib_post() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') pindah("tampil.php");
    cek_csrf();
}
function daftar_kompetensi($db) {
    return $db->query("SELECT * FROM kategori_kelompok ORDER BY `no`")->fetch_all(MYSQLI_ASSOC);
}

// ---------- FOTO ----------
// Return: null (tidak ada file), false (gagal), atau nama file baru
function simpan_foto($f, &$err) {
    if (empty($f['name'])) return null;
    if ($f['error'] !== 0) { $err = "Foto gagal dikirim."; return false; }
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg','jpeg','png','gif','webp']) || !getimagesize($f['tmp_name'])) {
        $err = "File harus berupa gambar (jpg/png/gif/webp)."; return false;
    }
    $nama = bin2hex(random_bytes(8)) . "." . $ext;
    if (!is_dir(FOLDER_FOTO)) mkdir(FOLDER_FOTO, 0755, true);
    if (!move_uploaded_file($f['tmp_name'], FOLDER_FOTO . $nama)) { $err = "Foto gagal diupload."; return false; }
    return $nama;
}
function hapus_file_foto($nama) {
    $f = basename((string)$nama);
    if ($f !== '' && is_file(FOLDER_FOTO . $f)) unlink(FOLDER_FOTO . $f);
}

// ---------- INPUT SISWA (dipakai simpan.php & update.php) ----------
function ambil_input_siswa($db, &$err) {
    $kode = trim($_POST['kode'] ?? '');
    $nis  = trim($_POST['nis'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $thn  = trim($_POST['tahun_angkatan'] ?? '');

    $k = $db->prepare("SELECT kompetensi FROM kategori_kelompok WHERE kode=?");
    $k->bind_param("s", $kode); $k->execute();
    $kr = $k->get_result()->fetch_assoc();

    if (!$kr || $nis === '' || $nama === '' || $thn === '') {
        $err = "Semua kolom wajib diisi dengan benar."; return false;
    }
    $foto = simpan_foto($_FILES['foto'] ?? ['name' => ''], $err);
    if ($foto === false) return false;

    return ['kode'=>$kode, 'kompetensi'=>$kr['kompetensi'], 'nis'=>$nis,
            'nama'=>$nama, 'thn'=>$thn, 'foto'=>$foto];
}
// Kembali ke form dengan pesan error + isian lama
function balik($url, $err, $simpan_isian = true) {
    $_SESSION['err'] = $err;
    if ($simpan_isian) $_SESSION['old'] = $_POST;
    pindah($url);
}

// ---------- TAMPILAN ----------
function kepala_html($judul = 'Data Sekolah') { ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?></title>
<style>
  body{font-family:Arial,sans-serif;margin:0;background:#f4f5f7;color:#222}
  .bingkai{max-width:960px;margin:24px auto;background:#fff;border:1px solid #ccc}
  .banner{padding:14px;text-align:center;font-weight:bold;border-bottom:1px solid #ccc;position:relative}
  .banner small{position:absolute;right:12px;top:16px;font-weight:normal}
  .isi{display:flex}
  .menu{width:190px;padding:15px;border-right:1px solid #ccc}
  .menu a{display:block;padding:4px 0;color:#0645ad;text-decoration:none}
  .menu a.aktif{font-weight:bold}
  .menu h4{margin:14px 0 6px}
  .konten{flex:1;padding:15px;overflow-x:auto}
  table{border-collapse:collapse;width:100%}
  th,td{border:1px solid #999;padding:6px;text-align:left}
  th{background:#eee}
  input,select{padding:6px;margin:3px 0;width:100%;max-width:340px;box-sizing:border-box}
  button,.btn{padding:6px 12px;cursor:pointer;text-decoration:none;background:#0645ad;color:#fff;border:0;display:inline-block}
  .merah{background:#c0392b}
  .error{color:#c0392b}
  img.foto{width:70px}
  @media(max-width:700px){.isi{flex-direction:column}.menu{width:auto;border-right:0;border-bottom:1px solid #ccc}}
</style>
</head>
<body>
<?php }

function header_halaman($db, $aktif = '') {
    wajib_login();
    kepala_html();
    $kode_aktif = $_GET['kode'] ?? '';
    $pesan = $_SESSION['err'] ?? ''; unset($_SESSION['err']);
?>
<div class="bingkai">
  <div class="banner">BANNER GAMBAR <small><?= e($_SESSION['user']) ?> | <a href="tampil.php?page=logout">Logout</a></small></div>
  <div class="isi">
    <div class="menu">
      <h4>Menu</h4>
      <a href="tampil.php" class="<?= $aktif==='home' && !$kode_aktif ? 'aktif':'' ?>">Semua Siswa</a>
      <a href="form_input.php" class="<?= $aktif==='input' ? 'aktif':'' ?>">+ Tambah Siswa</a>
      <a href="tampil.php?page=kompetensi" class="<?= $aktif==='kompetensi' ? 'aktif':'' ?>">Kompetensi</a>
      <a href="tampil.php?page=user" class="<?= $aktif==='user' ? 'aktif':'' ?>">Pengguna</a>
      <h4>Filter Kompetensi</h4>
      <?php foreach (daftar_kompetensi($db) as $k): ?>
        <a href="tampil.php?kode=<?= e($k['kode']) ?>" class="<?= $kode_aktif===$k['kode'] ? 'aktif':'' ?>"><?= e($k['kompetensi']) ?></a>
      <?php endforeach; ?>
    </div>
    <div class="konten">
<?php if ($pesan) echo "<p class='error'>".e($pesan)."</p>";
}

function akhir_halaman() { ?>
    </div>
  </div>
</div>
</body>
</html>
<?php }
