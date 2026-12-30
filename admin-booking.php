<?php
$judul = 'Admin - Booking'; require 'includes/config.php'; require 'includes/paket.php'; require 'includes/akhiri.php';
wajib_admin();

$pesan = $_SESSION['flash_ok'] ?? ''; $galat = $_SESSION['flash_err'] ?? '';
unset($_SESSION['flash_ok'], $_SESSION['flash_err']);

// aksi admin: batalkan booking, atau akhiri booking lebih awal
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $pesan = ''; $galat = '';
  if (!csrf_ok()) {
    $galat = 'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.';
  } else {
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['aksi'] ?? 'batal') === 'akhiri') {
      // pelanggan pulang sebelum waktunya: catat pemakaian, sisa waktu hangus
      [$galat, $pesan] = akhiri_lebih_awal($db, $id, $_SESSION['user']['email']);
    } else {
      // batalkan booking (hanya booking aktif yang belum pernah diakhiri lebih awal)
      $q = $db->prepare("SELECT b.id,b.pc,b.paket,b.mulai,b.selesai,u.nama FROM booking b JOIN users u ON u.id = b.user_id WHERE b.id = ? AND b.status = 'aktif' AND NOT EXISTS (SELECT 1 FROM booking_selesai_awal s WHERE s.booking_id = b.id)");
      $q->bind_param('i', $id); $q->execute();
      $b = $q->get_result()->fetch_assoc();
      if (!$b) {
        $galat = 'Booking tidak ditemukan, sudah dibatalkan, atau sudah diakhiri.';
      } elseif (time() >= strtotime($b['selesai'])) {
        $galat = 'Booking ini sudah selesai.';
      } else {
        $db->begin_transaction();
        $u = $db->prepare("UPDATE booking SET status = 'batal' WHERE id = ?"); $u->bind_param('i', $id); $u->execute();
        $d = $db->prepare('DELETE FROM booking_slot WHERE booking_id = ?'); $d->bind_param('i', $id); $d->execute();
        $db->commit();
        $ringkas = 'PC ' . $b['pc'] . ', ' . nama_paket($b['paket']) . ', ' . waktu_tampil($b['mulai']) . ' milik ' . $b['nama'];
        $pesan = 'Booking dibatalkan: ' . $ringkas . '.';
        catat('booking_batal', 'Admin membatalkan booking #' . $id . ': ' . $ringkas);
      }
    }
  }
  $_SESSION['flash_ok'] = $pesan; $_SESSION['flash_err'] = $galat;
  header('Location: admin-booking.php'); exit;
}

// filter tanggal (opsional)
$tgl = trim($_GET['tanggal'] ?? '');
$pakaiTgl = (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl);
$dasar = 'SELECT b.id,b.pc,b.paket,b.harga,b.mulai,b.selesai,b.status,u.nama,u.email,s.menit_pakai,s.menit_sisa,s.nilai_sisa,s.admin AS diakhiri_oleh FROM booking b JOIN users u ON u.id = b.user_id LEFT JOIN booking_selesai_awal s ON s.booking_id = b.id';
if ($pakaiTgl) {
  $q = $db->prepare($dasar . ' WHERE DATE(b.mulai) = ? ORDER BY b.mulai, b.pc');
  $q->bind_param('s', $tgl); $q->execute();
} else {
  $q = $db->prepare($dasar . ' ORDER BY b.id DESC LIMIT 100');
  $q->execute();
}
$rows = $q->get_result();
include 'includes/header.php';
?>
<h1>Dashboard admin</h1>
<?php include 'includes/admin-nav.php'; ?>
<?php if ($pesan): ?><p class="ok"><?= e($pesan) ?></p><?php endif; ?>
<?php if ($galat): ?><p class="error"><?= e($galat) ?></p><?php endif; ?>

<form method="get" class="cari">
  <input type="date" name="tanggal" value="<?= e($pakaiTgl ? $tgl : '') ?>" aria-label="Filter tanggal booking">
  <button class="btn kecil">Tampilkan</button>
  <?php if ($pakaiTgl): ?><a class="btn kecil ghost" href="admin-booking.php">Semua tanggal</a><?php endif; ?>
</form>
<p class="hint"><?= $pakaiTgl ? 'Booking yang mulai pada ' . e(date('d/m/Y', strtotime($tgl))) . '.' : '100 booking terbaru.' ?> Pelanggan yang pulang sebelum waktunya bisa menekan <strong>Selesai sekarang</strong> sendiri, atau admin menekan <strong>Akhiri lebih awal</strong>. Sisa waktunya hangus dan tercatat di event log.</p>

<div class="tabel-scroll">
<table>
  <tr><th>Pelanggan</th><th>PC</th><th>Paket</th><th>Mulai</th><th>Selesai</th><th>Harga</th><th>Status</th><th>Aksi</th></tr>
  <?php $ada = false; while ($r = $rows->fetch_assoc()):
    $ada = true;
    $awal = $r['menit_pakai'] !== null;
    [$teks, $kls] = label_status($r['status'], $r['mulai'], $r['selesai'], null, $awal);
    $mulaiTs = strtotime($r['mulai']); $selesaiTs = strtotime($r['selesai']);
    $aktif = $r['status'] === 'aktif' && !$awal && $selesaiTs > time();
    $berlangsung = $aktif && $mulaiTs <= time();
  ?>
  <tr>
    <td><?= e($r['nama']) ?><br><small><?= e($r['email']) ?></small></td>
    <td><?= (int)$r['pc'] ?></td>
    <td><?= e(nama_paket($r['paket'])) ?></td>
    <td><?= e(waktu_tampil($r['mulai'])) ?></td>
    <td><?= e(waktu_tampil($r['selesai'])) ?></td>
    <td><?= rupiah($r['harga']) ?></td>
    <td>
      <span class="lencana <?= e($kls) ?>"><?= e($teks) ?></span>
      <?php if ($awal): ?><br><small>dipakai <?= (int)$r['menit_pakai'] ?> mnt, sisa <?= (int)$r['menit_sisa'] ?> mnt (<?= rupiah($r['nilai_sisa']) ?>) hangus<br>diakhiri oleh <?= $r['diakhiri_oleh'] === $r['email'] ? 'pelanggan' : 'admin' ?></small><?php endif; ?>
    </td>
    <td class="aksi-baris">
      <?php if ($berlangsung): ?>
      <form method="post" onsubmit="return confirm('Akhiri booking ini sekarang? Sisa waktunya hangus dan tidak dikembalikan.')">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <input type="hidden" name="aksi" value="akhiri">
        <button class="btn kecil ghost">Akhiri lebih awal</button>
      </form>
      <?php endif; ?>
      <?php if ($aktif): ?>
      <form method="post" onsubmit="return confirm('Batalkan booking ini?')">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <input type="hidden" name="aksi" value="batal">
        <button class="btn kecil bahaya">Batalkan</button>
      </form>
      <?php endif; ?>
    </td>
  </tr>
  <?php endwhile; ?>
  <?php if (!$ada): ?><tr><td colspan="8">Belum ada booking.</td></tr><?php endif; ?>
</table>
</div>
<?php include 'includes/footer.php'; ?>
