<?php
$judul = 'Daftar'; require 'includes/config.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $nama = trim($_POST['nama'] ?? ''); $email = trim($_POST['email'] ?? ''); $pw = $_POST['password'] ?? '';
  if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 6) {
    $error = 'Isi semua data dengan benar. Password minimal 6 karakter.';
  } else {
    $cek = $db->prepare('SELECT id FROM users WHERE email = ?'); $cek->bind_param('s', $email); $cek->execute();
    if ($cek->get_result()->num_rows > 0) { $error = 'Email sudah terdaftar.'; catat('daftar', 'Email sudah terdaftar: ' . $email, 'ditolak', $email); }
    else {
      $hash = password_hash($pw, PASSWORD_DEFAULT);
      $ins = $db->prepare('INSERT INTO users (nama,email,password) VALUES (?,?,?)'); $ins->bind_param('sss', $nama, $email, $hash); $ins->execute();
      catat('daftar', 'Akun baru: ' . $nama . ' (' . $email . ')', 'berhasil', $email, $db->insert_id);
      header('Location: login.php?daftar=ok'); exit;
    }
  }
}
include 'includes/header.php';
?>
<h1>Daftar</h1>
<?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
<form method="post" class="form">
  <label>Nama<input type="text" name="nama" required value="<?= e($_POST['nama'] ?? '') ?>"></label>
  <label>Email<input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
  <label>Password<input type="password" name="password" required minlength="6"></label>
  <button class="btn">Daftar</button>
</form>
<?php include 'includes/footer.php'; ?>
