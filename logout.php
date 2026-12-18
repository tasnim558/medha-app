<?php
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    $stmt = getDB()->prepare('UPDATE users SET remember_token = NULL WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
}
setcookie('medha_remember', '', time() - 3600, '/');
session_destroy();
header('Location: ' . url('login.php'));
exit;
