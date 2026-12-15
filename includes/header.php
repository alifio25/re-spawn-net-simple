<?php require_once __DIR__ . '/config.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul ?? 'Home') ?> - Re-spawn Net</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<header>
  <a class="logo" href="index.php">Re-spawn Net</a>
  <nav>
    <a href="index.php">Beranda</a>
    <a href="harga.php">Harga</a>
    <a href="fasilitas.php">Fasilitas</a>
    <a href="kontak.php">Kontak</a>
    <?php if (isset($_SESSION['user'])): ?>
      <a href="<?= $_SESSION['user']['role'] === 'admin' ? 'admin.php' : 'akun.php' ?>">Akun</a>
      <a href="logout.php">Logout</a>
    <?php else: ?>
      <a href="login.php">Login</a>
      <a class="btn" href="daftar.php">Daftar</a>
    <?php endif; ?>
  </nav>
</header>
<main>
