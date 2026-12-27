<?php
$judul = 'Kontak';
$lokasi = 'Bajak, Teluk Segara, Kota Bengkulu'; // kata kunci lokasi di Google Maps, ubah kalau mau lebih tepat
include 'includes/header.php';
$q = urlencode($lokasi);
?>
<h1>Kontak dan lokasi</h1>
<div class="kontak">
  <div class="info">
    <h2>Alamat</h2>
    <p>Bajak, Kec. Tlk. Segara<br>Kota Bengkulu, Bengkulu</p>
    <h2>Jam buka</h2>
    <p>09.00 - 06.00</p>
    <h2>Booking</h2>
    <p>Booking PC bisa langsung lewat website. Untuk tanya-tanya, hubungi kami lewat WhatsApp.</p>
    <div class="aksi">
      <a class="btn" href="booking.php">Booking sekarang</a>
      <a class="btn ghost" href="https://wa.me/<?= WA_NUMBER ?>">Chat WhatsApp</a>
      <a class="btn ghost" href="https://www.google.com/maps/search/?api=1&query=<?= $q ?>" target="_blank" rel="noopener">Buka di Google Maps</a>
    </div>
  </div>
  <div class="peta">
    <iframe src="https://maps.google.com/maps?q=<?= $q ?>&amp;output=embed" title="Peta lokasi Re-spawn Net" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
