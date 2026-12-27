<?php
$judul = 'Login'; require 'includes/config.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim($_POST['email'] ?? ''); $pw = $_POST['password'] ?? '';
  $q = $db->prepare('SELECT id,nama,email,password,role FROM users WHERE email = ?'); $q->bind_param('s', $email); $q->execute();
  $u = $q->get_result()->fetch_assoc();
  if ($u && password_verify($pw, $u['password'])) {
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => $u['id'], 'nama' => $u['nama'], 'email' => $u['email'], 'role' => $u['role']];
    catat('login', 'Login sebagai ' . $u['role'], 'berhasil', $u['email'], $u['id']);
    header('Location: ' . ($u['role'] === 'admin' ? 'admin.php' : 'akun.php')); exit;
  }
  $error = 'Email atau password salah.';
  catat('login_gagal', 'Percobaan login dengan email: ' . $email, 'gagal', $email !== '' ? $email : 'tamu');
}
include 'includes/header.php';
?>
<h1>Login</h1>
<?php if (isset($_GET['daftar'])): ?><p class="ok">Pendaftaran berhasil, silakan login.</p><?php endif; ?>
<?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
<form method="post" class="form">
  <label>Email<input type="email" name="email" required></label>
  <label>Password<input type="password" name="password" required></label>
  <button class="btn">Login</button>
</form>
<?php include 'includes/footer.php'; ?>
