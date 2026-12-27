<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli('localhost', 'root', '', 'respawn_net');
if ($db->connect_error) die('Koneksi database gagal: ' . $db->connect_error);
$db->set_charset('utf8mb4');
define('WA_NUMBER', '6282281934381');
function e($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

// ---- fungsi bantu ----
function wajib_login() { if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; } }
function wajib_admin() { if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') { header('Location: login.php'); exit; } }
function csrf() { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function csrf_ok() { return hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? ''); }

// Event log: mencatat siapa melakukan apa, kapan, dan hasilnya (berhasil / ditolak / gagal).
// Kalau pencatatan gagal, website tetap jalan.
function catat($aksi, $detail = '', $hasil = 'berhasil', $aktor = null, $user_id = null) {
  global $db;
  try {
    if ($aktor === null) $aktor = isset($_SESSION['user']) ? $_SESSION['user']['email'] : 'tamu';
    if ($user_id === null && isset($_SESSION['user'])) $user_id = (int)$_SESSION['user']['id'];
    $waktu = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $detail = mb_substr($detail, 0, 255);
    $aktor = mb_substr($aktor, 0, 100);
    $q = $db->prepare('INSERT INTO event_log (waktu,user_id,aktor,aksi,detail,hasil,ip) VALUES (?,?,?,?,?,?,?)');
    $q->bind_param('sisssss', $waktu, $user_id, $aktor, $aksi, $detail, $hasil, $ip);
    $q->execute();
  } catch (Throwable $t) { /* abaikan */ }
}
