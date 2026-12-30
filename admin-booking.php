<?php
$judul = 'Admin - Booking'; require 'includes/config.php'; require 'includes/paket.php';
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
    $aksi = $_POST['aksi'] ?? 'batal';
    // booking aktif yang belum pernah diakhiri lebih awal
    $q = $db->prepare("SELECT b.id,b.pc,b.paket,b.harga,b.mulai,b.selesai,u.nama FROM booking b JOIN users u ON u.id = b.user_id WHERE b.id = ? AND b.status = 'aktif' AND NOT EXISTS (SELECT 1 FROM booking_selesai_awal s WHERE s.booking_id = b.id)");
    $q->bind_param('i', $id); $q->execute();
    $b = $q->get_result()->fetch_assoc();
    $sekarang = time();
    if (!$b) {
      $galat = 'Booking tidak ditemukan, sudah dibatalkan, atau sudah diakhiri.';

    } elseif ($aksi === 'akhiri') {
      // ---- pelanggan pulang sebelum waktunya: catat pemakaian, sisa waktu hangus ----
      if ($sekarang < strtotime($b['mulai'])) {
        $galat = 'Booking ini belum dimulai. Gunakan tombol Batalkan.';
      } elseif ($sekarang >= strtotime($b['selesai'])) {
        $galat = 'Waktu booking ini sudah habis.';
      } else {
        $h = hitung_sisa($b['mulai'], $b['selesai'], (int)$b['harga'], $sekarang);
        $selesaiAktual = date('Y-m-d H:i:s', $sekarang);
        $admin = $_SESSION['user']['email'];
        $kebijakan = 'hangus';
        // jam penuh berikutnya yang belum terpakai dilepas supaya PC bisa dipesan orang lain
        $jamBerikutnya = date('Y-m-d H:00:00', strtotime(date('Y-m-d H:00:00', $sekarang)) + 3600);
        $ringkas = 'PC ' . $b['pc'] . ', ' . nama_paket($b['paket']) . ', milik ' . $b['nama'];
        $db->begin_transaction();
        try {
          $i = $db->prepare('INSERT INTO booking_selesai_awal (booking_id,selesai_aktual,menit_pakai,menit_sisa,nilai_sisa,kebijakan,admin,dicatat) VALUES (?,?,?,?,?,?,?,?)');
          $i->bind_param('isiiisss', $id, $selesaiAktual, $h['pakai'], $h['sisa'], $h['nilai'], $kebijakan, $admin, $selesaiAktual);
          $i->execute();
          $d = $db->prepare('DELETE FROM booking_slot WHERE booking_id = ? AND jam >= ?');
          $d->bind_param('is', $id, $jamBerikutnya); $d->execute();
          $dilepas = $d->affected_rows;
          $db->commit();
          $ket = 'dipakai ' . $h['pakai'] . ' menit dari ' . $h['total'] . ', sisa ' . $h['sisa'] . ' menit senilai ' . rupiah($h['nilai']) . ' hangus (tidak dikembalikan)';
          $pesan = 'Booking diakhiri lebih awal: ' . $ringkas . ', ' . $ket . '.' . ($dilepas > 0 ? ' ' . $dilepas . ' jam berikutnya dibuka untuk booking lain.' : '');
          catat('booking_selesai_awal', 'Admin mengakhiri booking #' . $id . ' lebih awal: ' . $ringkas . ', ' . $ket);
        } catch (mysqli_sql_exception $ex) {
          $db->rollback();
          $galat = 'Booking ini sudah diakhiri sebelumnya.';
        }
      }

    } else {
      // ---- batalkan booking ----
      if ($sekarang >= strtotime($b['selesai'])) {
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
$dasar = 'SELECT b.id,b.pc,b.paket,b.harga,b.mulai,b.selesai,b.status,u.nama,u.email,s.menit_pakai,s.menit_sisa,s.nilai_sisa FROM booking b JOIN users u ON u.id = b.user_id LEFT JOIN booking_selesai_awal s ON s.booking_id = b.id';
if ($pakaiTgl) {
  $q = $db->prepare($dasar . ' WHERE DATE(b.mulai) = ? ORDER BY b.mulai, b.pc');
  $q->bind_param('s', $tgl); $q->execute();
} else {
  $q = $db->prepare($dasar . ' ORDER BY b.mulai DESC LIMIT 100');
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
<p class="hint"><?= $pakaiTgl ? 'Booking yang mulai pada ' . e(date('d/m/Y', strtotime($tgl))) . '.' : '100 booking terbaru.' ?> Pelanggan yang pulang sebelum waktunya: klik <strong>Akhiri lebih awal</strong>, sisa waktunya hangus dan tercatat di event log.</p>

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
      <?php if ($awal): ?><br><small>dipakai <?= (int)$r['menit_pakai'] ?> mnt, sisa <?= (int)$r['menit_sisa'] ?> mnt (<?= rupiah($r['nilai_sisa']) ?>) hangus</small><?php endif; ?>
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
