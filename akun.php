<?php
$judul = 'Akun Saya'; require 'includes/config.php';
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
include 'includes/header.php';
?>
<h1>Halo, <?= e($_SESSION['user']['nama']) ?></h1>
<table>
  <tr><th>Nama</th><td><?= e($_SESSION['user']['nama']) ?></td></tr>
  <tr><th>Email</th><td><?= e($_SESSION['user']['email']) ?></td></tr>
</table>
<p>Mau main? Booking PC langsung dari website.</p>
<p><a class="btn" href="booking.php">Booking sekarang</a></p>
<p><a class="btn" href="logout.php">Logout</a></p>
<?php include 'includes/footer.php'; ?>
