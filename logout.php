<?php
require_once 'config.php';

if (isset($_SESSION['admin_id'])) {
    $pdo->prepare("UPDATE admin_users SET remember_token = NULL WHERE id = ?")->execute([$_SESSION['admin_id']]);
}

if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, "/");
}

session_unset();
session_destroy();
header("Location: index.php");
exit();
?>
