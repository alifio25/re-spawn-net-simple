<?php
$judul = 'Admin'; require 'includes/config.php';
wajib_admin();

// pesan hasil aksi sebelumnya (dibawa lewat session setelah redirect)
$pesan = $_SESSION['flash_ok'] ?? ''; $galat = $_SESSION['flash_err'] ?? '';
unset($_SESSION['flash_ok'], $_SESSION['flash_err']);

// aksi admin: hapus akun atau reset password (hanya untuk akun pelanggan)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $pesan = ''; $galat = '';
  if (!csrf_ok()) {
    $galat = 'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.';
  } else {
    $id = (int)($_POST['id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';
    $cek = $db->prepare("SELECT nama,email FROM users WHERE id = ? AND role = 'pelanggan'");
    $cek->bind_param('i', $id); $cek->execute();
    $target = $cek->get_result()->fetch_assoc();
    if (!$target) {
      $galat = 'Akun pelanggan tidak ditemukan.';
    } elseif ($aksi === 'hapus') {
      $q = $db->prepare("DELETE FROM users WHERE id = ? AND role = 'pelanggan'");
      $q->bind_param('i', $id); $q->execute();
      $pesan = 'Akun ' . $target['nama'] . ' sudah dihapus.';
      catat('hapus_akun', 'Akun ' . $target['nama'] . ' (' . $target['email'] . ') dihapus beserta booking-nya');
    } elseif ($aksi === 'reset') {
      $baru = bin2hex(random_bytes(4)); // password sementara 8 karakter
      $hash = password_hash($baru, PASSWORD_DEFAULT);
      $q = $db->prepare("UPDATE users SET password = ? WHERE id = ? AND role = 'pelanggan'");
      $q->bind_param('si', $hash, $id); $q->execute();
      $pesan = 'Password baru untuk ' . $target['nama'] . ': ' . $baru . ' (catat dan berikan ke pelanggan).';
      catat('reset_password', 'Password akun ' . $target['nama'] . ' (' . $target['email'] . ') direset');
    }
  }
  // pindah ke halaman biasa supaya refresh tidak mengulang aksi
  $_SESSION['flash_ok'] = $pesan; $_SESSION['flash_err'] = $galat;
  header('Location: admin.php'); exit;
}

// daftar pelanggan, bisa dicari berdasarkan nama atau email
$cari = trim($_GET['cari'] ?? '');
$total = $db->query("SELECT COUNT(*) AS n FROM users WHERE role = 'pelanggan'")->fetch_assoc()['n'];
if ($cari !== '') {
  $like = '%' . $cari . '%';
  $q = $db->prepare("SELECT id,nama,email,dibuat FROM users WHERE role = 'pelanggan' AND (nama LIKE ? OR email LIKE ?) ORDER BY dibuat DESC");
  $q->bind_param('ss', $like, $like); $q->execute();
  $rows = $q->get_result();
} else {
  $rows = $db->query("SELECT id,nama,email,dibuat FROM users WHERE role = 'pelanggan' ORDER BY dibuat DESC");
}
include 'includes/header.php';
?>
<h1>Dashboard admin</h1>
<?php include 'includes/admin-nav.php'; ?>
<?php if ($pesan): ?><p class="ok"><?= e($pesan) ?></p><?php endif; ?>
<?php if ($galat): ?><p class="error"><?= e($galat) ?></p><?php endif; ?>

<p>Total pelanggan terdaftar: <strong><?= (int)$total ?></strong></p>
<form method="get" class="cari">
  <input type="search" name="cari" placeholder="Cari nama atau email" value="<?= e($cari) ?>" aria-label="Cari pelanggan">
  <button class="btn kecil">Cari</button>
  <?php if ($cari !== ''): ?><a class="btn kecil ghost" href="admin.php">Hapus pencarian</a><?php endif; ?>
</form>

<div class="tabel-scroll">
<table>
  <tr><th>No</th><th>Nama</th><th>Email</th><th>Tanggal daftar</th><th>Aksi</th></tr>
  <?php $no = 1; while ($r = $rows->fetch_assoc()): ?>
  <tr>
    <td><?= $no++ ?></td>
    <td><?= e($r['nama']) ?></td>
    <td><?= e($r['email']) ?></td>
    <td><?= e($r['dibuat']) ?></td>
    <td class="aksi-baris">
      <form method="post" onsubmit="return confirm('Reset password akun ini? Password lama tidak berlaku lagi.')">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <input type="hidden" name="aksi" value="reset">
        <button class="btn kecil ghost">Reset password</button>
      </form>
      <form method="post" onsubmit="return confirm('Hapus akun ini beserta semua booking-nya? Tindakan ini tidak bisa dibatalkan.')">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <input type="hidden" name="aksi" value="hapus">
        <button class="btn kecil bahaya">Hapus</button>
      </form>
    </td>
  </tr>
  <?php endwhile; ?>
  <?php if ($no === 1): ?>
  <tr><td colspan="5"><?= $cari !== '' ? 'Tidak ada pelanggan yang cocok dengan pencarian.' : 'Belum ada pelanggan terdaftar.' ?></td></tr>
  <?php endif; ?>
</table>
</div>
<?php include 'includes/footer.php'; ?>
