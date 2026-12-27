<?php
require 'includes/paket.php';
$judul = 'Harga';
include 'includes/header.php';

// Harga diubah di includes/paket.php
$reguler = array_filter(PAKET, function ($p) { return !$p['malam']; });
$malam = array_filter(PAKET, function ($p) { return $p['malam']; });
?>
<h1>Daftar harga</h1>
<p>Pilih paket sesuai lama mainmu, lalu booking langsung di website.</p>

<section class="paket reguler">
  <h2><span class="tanda"></span>Paket reguler</h2>
  <table>
    <thead><tr><th>Paket</th><th>Harga</th><th>Durasi</th></tr></thead>
    <tbody>
      <?php foreach ($reguler as $p): ?>
      <tr><td><?= e($p['nama']) ?></td><td class="harga"><?= rupiah($p['harga']) ?></td><td><?= (int)$p['jam'] ?> jam</td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<section class="paket malam">
  <h2>
    <svg class="bulan" width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5Z" fill="currentColor"/></svg>
    Paket malam
  </h2>
  <p class="catatan">Paket malam hanya bisa dipesan atau diambil pada pukul <strong>22.00</strong> (jam 10 malam).</p>
  <table>
    <thead><tr><th>Paket</th><th>Harga</th><th>Durasi</th></tr></thead>
    <tbody>
      <?php foreach ($malam as $p): ?>
      <tr><td><?= e($p['nama']) ?></td><td class="harga"><?= rupiah($p['harga']) ?></td><td><?= (int)$p['jam'] ?> jam</td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<div class="aksi"><a class="btn" href="booking.php">Booking sekarang</a></div>
<?php include 'includes/footer.php'; ?>
