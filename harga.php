<?php
$judul = 'Harga';
include 'includes/header.php';

// Ubah harga di sini: [nama paket, harga, durasi]
$reguler = [
  ['Reguler', 'Rp 8.000', '1 jam'],
  ['Paket A', 'Rp 23.000', '3 jam'],
  ['Paket B', 'Rp 35.000', '5 jam'],
  ['Paket C', 'Rp 50.000', '7 jam'],
];
$malam = [
  ['Paket X', 'Rp 17.000', '3 jam'],
  ['Paket Y', 'Rp 26.000', '5 jam'],
];
?>
<h1>Daftar harga</h1>
<p>Pilih paket sesuai lama mainmu, lalu booking lewat WhatsApp.</p>

<section class="paket reguler">
  <h2><span class="tanda"></span>Paket reguler</h2>
  <table>
    <thead><tr><th>Paket</th><th>Harga</th><th>Durasi</th></tr></thead>
    <tbody>
      <?php foreach ($reguler as $p): ?>
      <tr><td><?= e($p[0]) ?></td><td class="harga"><?= e($p[1]) ?></td><td><?= e($p[2]) ?></td></tr>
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
      <tr><td><?= e($p[0]) ?></td><td class="harga"><?= e($p[1]) ?></td><td><?= e($p[2]) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<div class="aksi"><a class="btn" href="https://wa.me/<?= WA_NUMBER ?>">Booking lewat WhatsApp</a></div>
<?php include 'includes/footer.php'; ?>
