<?php
$judul = 'Admin - Event log'; require 'includes/config.php';
wajib_admin();

const AKSI_LOG = [
  'daftar' => 'Daftar akun',
  'login' => 'Login',
  'login_gagal' => 'Login gagal',
  'logout' => 'Logout',
  'booking' => 'Booking',
  'booking_batal' => 'Pembatalan booking',
  'booking_selesai_awal' => 'Selesai lebih awal',
  'reset_password' => 'Reset password',
  'hapus_akun' => 'Hapus akun',
];

$hasil = $_GET['hasil'] ?? '';
$aksi = $_GET['aksi'] ?? '';
$where = []; $tipe = ''; $nilai = [];
if (in_array($hasil, ['berhasil', 'ditolak', 'gagal'], true)) { $where[] = 'hasil = ?'; $tipe .= 's'; $nilai[] = $hasil; } else { $hasil = ''; }
if (isset(AKSI_LOG[$aksi])) { $where[] = 'aksi = ?'; $tipe .= 's'; $nilai[] = $aksi; } else { $aksi = ''; }
$sql = 'SELECT waktu,aktor,aksi,detail,hasil,ip FROM event_log' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY id DESC LIMIT 200';
$q = $db->prepare($sql);
if ($nilai) $q->bind_param($tipe, ...$nilai);
$q->execute();
$rows = $q->get_result();

$bentrok = $db->query("SELECT COUNT(*) AS n FROM event_log WHERE aksi = 'booking' AND hasil = 'ditolak'")->fetch_assoc()['n'];
include 'includes/header.php';
?>
<h1>Dashboard admin</h1>
<?php include 'includes/admin-nav.php'; ?>
<p>Setiap kejadian penting dicatat otomatis: siapa, melakukan apa, kapan, dan hasilnya. Booking yang ditolak (termasuk karena bentrok) tercatat: <strong><?= (int)$bentrok ?></strong>.</p>

<form method="get" class="cari">
  <select name="hasil" aria-label="Filter hasil">
    <option value="">Semua hasil</option>
    <?php foreach (['berhasil', 'ditolak', 'gagal'] as $h): ?><option value="<?= $h ?>"<?= $hasil === $h ? ' selected' : '' ?>><?= ucfirst($h) ?></option><?php endforeach; ?>
  </select>
  <select name="aksi" aria-label="Filter aksi">
    <option value="">Semua aksi</option>
    <?php foreach (AKSI_LOG as $k => $v): ?><option value="<?= $k ?>"<?= $aksi === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
  </select>
  <button class="btn kecil">Terapkan</button>
  <?php if ($hasil !== '' || $aksi !== ''): ?><a class="btn kecil ghost" href="admin-log.php">Hapus filter</a><?php endif; ?>
</form>
<p class="hint">200 kejadian terbaru.</p>

<div class="tabel-scroll">
<table>
  <tr><th>Waktu</th><th>Pelaku</th><th>Aksi</th><th>Detail</th><th>Hasil</th></tr>
  <?php $ada = false; while ($r = $rows->fetch_assoc()): $ada = true; ?>
  <tr>
    <td class="nowrap"><?= e(date('d/m/Y H.i.s', strtotime($r['waktu']))) ?></td>
    <td><?= e($r['aktor']) ?></td>
    <td><?= e(AKSI_LOG[$r['aksi']] ?? $r['aksi']) ?></td>
    <td><?= e($r['detail']) ?></td>
    <td><span class="lencana <?= e($r['hasil']) ?>"><?= e($r['hasil']) ?></span></td>
  </tr>
  <?php endwhile; ?>
  <?php if (!$ada): ?><tr><td colspan="5">Belum ada kejadian yang tercatat.</td></tr><?php endif; ?>
</table>
</div>
<?php include 'includes/footer.php'; ?>
