<?php
require_once __DIR__ . '/config.php';
$hal = basename($_SERVER['PHP_SELF']);
// satu link navbar; kelas "aktif" dipasang kalau halaman yang sedang dibuka cocok
function nav($href, $teks, $grup = [], $kelas = '') {
  global $hal;
  $aktif = ($hal === $href) || in_array($hal, $grup);
  $semua = trim($kelas . ($aktif ? ' aktif' : ''));
  echo '<a href="' . $href . '"' . ($semua ? ' class="' . $semua . '"' : '') . ($aktif ? ' aria-current="page"' : '') . '>' . $teks . '</a>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul ?? 'Home') ?> - Re-spawn Net</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Chakra+Petch:wght@600;700&family=Hanken+Grotesk:wght@400;600&display=swap">
<link rel="stylesheet" href="css/style.css">
</head>
<body class="<?= e($kelas ?? '') ?>">
<div class="latar" aria-hidden="true">
<?php $durasi = [90, 110, 80, 100]; foreach ([1, 2, 3, 4] as $i): ?>
  <div class="baris <?= $i % 2 ? 'kiri' : 'kanan' ?>" style="--durasi: <?= $durasi[$i - 1] ?>s">
    <?php for ($k = 0; $k < 3; $k++): ?><img src="images/baris-<?= $i ?>.jpg" alt=""><?php endfor; ?>
  </div>
<?php endforeach; ?>
</div>
<header>
  <div class="bar">
    <a class="logo" href="index.php">
      <svg width="26" height="26" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 1 0 8.2 5.3" fill="none" stroke="#ffb020" stroke-width="3" stroke-linecap="round"/><circle cx="12" cy="12" r="3.2" fill="#ffb020"/></svg>
      Re-spawn Net
    </a>
    <input type="checkbox" id="menu" class="menu-cek">
    <label for="menu" class="menu-tombol" aria-label="Buka menu"><span></span></label>
    <nav>
      <?php
      nav('index.php', 'Beranda');
      nav('harga.php', 'Harga');
      nav('fasilitas.php', 'Fasilitas');
      nav('kontak.php', 'Kontak');
      nav('booking.php', 'Booking');
      if (isset($_SESSION['user'])) {
        nav($_SESSION['user']['role'] === 'admin' ? 'admin.php' : 'akun.php', 'Akun', ['akun.php', 'admin.php', 'admin-booking.php', 'admin-log.php']);
        nav('logout.php', 'Logout');
      } else {
        nav('login.php', 'Login');
        nav('daftar.php', 'Daftar', [], 'btn');
      }
      ?>
    </nav>
  </div>
</header>
<main>
