<?php
$judul = 'Admin'; require 'includes/config.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') { header('Location: login.php'); exit; }
$rows = $db->query("SELECT nama,email,dibuat FROM users WHERE role='pelanggan' ORDER BY dibuat DESC");
include 'includes/header.php';
?>
<h1>Dashboard Admin</h1>
<p>Total pelanggan terdaftar: <strong><?= $rows->num_rows ?></strong></p>
<table>
  <tr><th>No</th><th>Nama</th><th>Email</th><th>Tanggal Daftar</th></tr>
  <?php $no = 1; while ($r = $rows->fetch_assoc()): ?>
  <tr><td><?= $no++ ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['email']) ?></td><td><?= e($r['dibuat']) ?></td></tr>
  <?php endwhile; ?>
</table>
<?php include 'includes/footer.php'; ?>
