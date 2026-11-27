<?php
require_once __DIR__ . '/includes/auth.php';

logoutUser();
session_start();
$_SESSION['flash'] = ['type' => 'success', 'message' => 'Anda telah berhasil keluar dari sistem.'];
header('Location: login.php');
exit;
