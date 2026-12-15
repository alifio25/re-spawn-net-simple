<?php
session_start();
$db = new mysqli('localhost', 'root', '', 'respawn_net');
if ($db->connect_error) die('Koneksi database gagal: ' . $db->connect_error);
$db->set_charset('utf8mb4');
define('WA_NUMBER', '6282281934381');
function e($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
