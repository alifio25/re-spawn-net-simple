<?php
require 'includes/config.php';
if (isset($_SESSION['user'])) catat('logout', 'Keluar dari akun');
session_destroy();
header('Location: index.php');
