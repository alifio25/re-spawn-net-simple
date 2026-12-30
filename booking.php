<?php
$judul = 'Booking'; require 'includes/config.php'; require 'includes/paket.php'; require 'includes/akhiri.php';
wajib_login();
if ($_SESSION['user']['role'] === 'admin') { header('Location: admin-booking.php'); exit; }
$uid = (int)$_SESSION['user']['id'];

// pesan hasil aksi sebelumnya (dibawa lewat session setelah redirect)
$pesan = $_SESSION['flash_ok'] ?? ''; $galat = $_SESSION['flash_err'] ?? '';
unset($_SESSION['flash_ok'], $_SESSION['flash_err']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $pesan = ''; $galat = '';
  if (!csrf_ok()) {
    $galat = 'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.';

  } elseif (($_POST['aksi'] ?? '') === 'batal') {
    // ---- batalkan booking milik sendiri ----
    $id = (int)($_POST['id'] ?? 0);
    $q = $db->prepare("SELECT id,pc,paket,mulai FROM booking WHERE id = ? AND user_id = ? AND status = 'aktif'");
    $q->bind_param('ii', $id, $uid); $q->execute();
    $b = $q->get_result()->fetch_assoc();
    if (!$b) {
      $galat = 'Booking tidak ditemukan atau sudah dibatalkan.';
    } elseif (strtotime($b['mulai']) <= time()) {
      $galat = 'Booking yang sudah dimulai tidak bisa dibatalkan.';
    } else {
      $db->begin_transaction();
      $u = $db->prepare("UPDATE booking SET status = 'batal' WHERE id = ?"); $u->bind_param('i', $id); $u->execute();
      $h = $db->prepare('DELETE FROM booking_slot WHERE booking_id = ?'); $h->bind_param('i', $id); $h->execute();
      $db->commit();
      $ringkas = 'PC ' . $b['pc'] . ', ' . nama_paket($b['paket']) . ', ' . waktu_tampil($b['mulai']);
      $pesan = 'Booking dibatalkan: ' . $ringkas . '.';
      catat('booking_batal', 'Booking #' . $id . ' dibatalkan: ' . $ringkas);
    }

  } elseif (($_POST['aksi'] ?? '') === 'akhiri') {
    // ---- pulang sebelum waktunya: akhiri booking sendiri, sisa waktu hangus ----
    [$galat, $pesan] = akhiri_lebih_awal($db, (int)($_POST['id'] ?? 0), $_SESSION['user']['email'], $uid);

  } else {
    // ---- buat booking baru ----
    $kunci = $_POST['paket'] ?? '';
    $tanggal = $_POST['tanggal'] ?? '';
    $jamMulai = $_POST['jam'] ?? '';
    $pc = (int)($_POST['pc'] ?? 0);
    [$err, $slot] = hitung_slot($kunci, $tanggal, $jamMulai, time());
    if ($pc < 1 || $pc > JUMLAH_PC) $err = $err ?? 'Nomor PC tidak valid.';
    if ($err) {
      $galat = $err;
      catat('booking', 'Ditolak: ' . $err . ' (PC ' . $pc . ', ' . $tanggal . ', jam ' . $jamMulai . ')', 'ditolak');
    } else {
      $semua = PAKET; $p = $semua[$kunci]; $harga = (int)$p['harga'];
      $mulai = $slot[0];
      $selesai = date('Y-m-d H:00:00', strtotime(end($slot)) + 3600);
      $ringkas = 'PC ' . $pc . ', ' . $p['nama'] . ', ' . waktu_tampil($mulai) . ' sampai ' . date('H.i', strtotime($selesai));
      $db->begin_transaction();
      try {
        $q = $db->prepare('INSERT INTO booking (user_id,pc,paket,harga,mulai,selesai) VALUES (?,?,?,?,?,?)');
        $q->bind_param('iisiss', $uid, $pc, $kunci, $harga, $mulai, $selesai); $q->execute();
        $bid = $db->insert_id;
        // satu baris per jam. Aturan UNIQUE (pc, jam) di database menolak jam yang sudah dipakai booking lain.
        $s = $db->prepare('INSERT INTO booking_slot (booking_id,pc,jam) VALUES (?,?,?)');
        foreach ($slot as $jam) { $s->bind_param('iis', $bid, $pc, $jam); $s->execute(); }
        $db->commit();
        $pesan = 'Booking berhasil: ' . $ringkas . '. Total ' . rupiah($harga) . '.';
        catat('booking', 'Booking #' . $bid . ': ' . $ringkas);
      } catch (mysqli_sql_exception $ex) {
        $db->rollback();
        if ((int)$ex->getCode() === 1062) {
          $galat = 'PC ' . $pc . ' sudah dipesan orang lain pada sebagian jam itu. Pilih PC atau jam lain.';
          catat('booking', 'Ditolak, bentrok: ' . $ringkas . ' sudah dipesan orang lain', 'ditolak');
        } else {
          $galat = 'Booking gagal diproses. Coba lagi sebentar.';
          catat('booking', 'Gagal: ' . $ringkas . ' (' . $ex->getMessage() . ')', 'gagal');
        }
      }
    }
  }
  $_SESSION['flash_ok'] = $pesan; $_SESSION['flash_err'] = $galat;
  header('Location: booking.php'); exit;
}

$q = $db->prepare('SELECT b.id,b.pc,b.paket,b.harga,b.mulai,b.selesai,b.status,s.menit_pakai,s.menit_sisa FROM booking b LEFT JOIN booking_selesai_awal s ON s.booking_id = b.id WHERE b.user_id = ? ORDER BY b.id DESC LIMIT 20');
$q->bind_param('i', $uid); $q->execute();
$riwayat = $q->get_result();
$malamKunci = array_keys(array_filter(PAKET, function ($p) { return $p['malam']; }));
include 'includes/header.php';
?>
<h1>Booking PC</h1>
<p>Warnet punya <?= JUMLAH_PC ?> PC dan buka 09.00 - 06.00. Pilih paket, tanggal, jam mulai, dan nomor PC.</p>
<?php if ($pesan): ?><p class="ok"><?= e($pesan) ?></p><?php endif; ?>
<?php if ($galat): ?><p class="error"><?= e($galat) ?></p><?php endif; ?>

<form method="post" class="form lebar">
  <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
  <label>Paket
    <select name="paket" id="paket" required>
      <?php foreach (PAKET as $k => $p): ?>
      <option value="<?= e($k) ?>"><?= e($p['nama']) ?> - <?= rupiah($p['harga']) ?> (<?= (int)$p['jam'] ?> jam<?= $p['malam'] ? ', malam' : '' ?>)</option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Tanggal
    <input type="date" name="tanggal" required value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+' . MAKS_HARI . ' days')) ?>">
  </label>
  <label>Jam mulai
    <select name="jam" id="jam" required>
      <?php foreach (daftar_jam() as $h): ?><option value="<?= $h ?>"><?= e(label_jam($h)) ?></option><?php endforeach; ?>
    </select>
  </label>
  <label>Nomor PC
    <select name="pc" required>
      <?php for ($i = 1; $i <= JUMLAH_PC; $i++): ?><option value="<?= $i ?>">PC <?= $i ?></option><?php endfor; ?>
    </select>
  </label>
  <p class="hint">Paket malam hanya bisa mulai pukul 22.00. Booking maksimal <?= MAKS_HARI ?> hari ke depan. Satu PC tidak bisa dipesan dua orang pada jam yang sama.</p>
  <button class="btn">Booking</button>
</form>

<h2 class="judul-bagian">Booking saya</h2>
<div class="tabel-scroll">
<table>
  <tr><th>Paket</th><th>PC</th><th>Mulai</th><th>Selesai</th><th>Harga</th><th>Status</th><th>Aksi</th></tr>
  <?php $ada = false; while ($r = $riwayat->fetch_assoc()): $ada = true; [$teks, $kls] = label_status($r['status'], $r['mulai'], $r['selesai'], null, $r['menit_pakai'] !== null); ?>
  <tr>
    <td><?= e(nama_paket($r['paket'])) ?></td>
    <td><?= (int)$r['pc'] ?></td>
    <td><?= e(waktu_tampil($r['mulai'])) ?></td>
    <td><?= e(waktu_tampil($r['selesai'])) ?></td>
    <td><?= rupiah($r['harga']) ?></td>
    <td><span class="lencana <?= e($kls) ?>"><?= e($teks) ?></span><?php if ($r['menit_pakai'] !== null): ?><br><small>dipakai <?= (int)$r['menit_pakai'] ?> menit, sisa <?= (int)$r['menit_sisa'] ?> menit hangus</small><?php endif; ?></td>
    <td>
      <?php if ($r['status'] === 'aktif' && strtotime($r['mulai']) > time()): ?>
      <form method="post" onsubmit="return confirm('Batalkan booking ini?')">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <input type="hidden" name="aksi" value="batal">
        <button class="btn kecil bahaya">Batalkan</button>
      </form>
      <?php elseif ($r['status'] === 'aktif' && $r['menit_pakai'] === null && strtotime($r['mulai']) <= time() && strtotime($r['selesai']) > time()): ?>
      <form method="post" onsubmit="return confirm('Selesai sekarang? Sisa waktu booking ini hangus dan tidak dikembalikan.')">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <input type="hidden" name="aksi" value="akhiri">
        <button class="btn kecil ghost">Selesai sekarang</button>
      </form>
      <?php endif; ?>
    </td>
  </tr>
  <?php endwhile; ?>
  <?php if (!$ada): ?><tr><td colspan="7">Belum ada booking.</td></tr><?php endif; ?>
</table>
</div>
<p class="hint">Harus pulang sebelum waktunya? Klik <strong>Selesai sekarang</strong> pada booking yang sedang berlangsung. Sisa waktunya hangus dan tidak dikembalikan, tetapi tercatat dengan jelas.</p>

<script>
// paket malam hanya bisa mulai pukul 22.00, jadi jamnya diisi otomatis
var paketMalam = <?= json_encode($malamKunci) ?>;
document.getElementById('paket').addEventListener('change', function (e) {
  if (paketMalam.indexOf(e.target.value) !== -1) document.getElementById('jam').value = '22';
});
</script>
<?php include 'includes/footer.php'; ?>
