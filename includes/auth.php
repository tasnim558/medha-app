<?php
/**
 * MEDHA — Authentication, Session & Role Guards
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/i18n.php';

function current_user(): ?array {
    if (!empty($_SESSION['user_id'])) {
        $stmt = getDB()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        if ($user) {
            return $user;
        }
        unset($_SESSION['user_id'], $_SESSION['user_role']);
    }

    // Check Remember Me cookie
    if (!empty($_COOKIE['medha_remember'])) {
        $token = $_COOKIE['medha_remember'];
        $stmt = getDB()->prepare('SELECT * FROM users WHERE remember_token = ? LIMIT 1');
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['lang'] = $user['preferred_lang'] ?? 'en';
            $_SESSION['theme'] = $user['preferred_theme'] ?? 'light';
            return $user;
        }
    }

    return null;
}

function is_logged_in(): bool {
    return current_user() !== null;
}

function redirect_to_dashboard(?string $role = null): void {
    $user = current_user();
    $role = $role ?? ($user['role'] ?? '');
    if ($role === 'student') {
        header('Location: ' . url('student/dashboard.php'));
        exit;
    }
    if ($role === 'teacher') {
        header('Location: ' . url('teacher/dashboard.php'));
        exit;
    }
    header('Location: ' . url('login.php'));
    exit;
}

function require_login(): array {
    $user = current_user();
    if (!$user) {
        set_flash('warning', 'Please log in to continue.');
        header('Location: ' . url('login.php'));
        exit;
    }
    return $user;
}

function require_student(): array {
    $user = require_login();
    if ($user['role'] !== 'student') {
        redirect_to_dashboard($user['role']);
    }
    return $user;
}

function require_teacher(): array {
    $user = require_login();
    if ($user['role'] !== 'teacher') {
        redirect_to_dashboard($user['role']);
    }
    return $user;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): bool {
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function add_notification(int $userId, string $title, string $message, string $type = 'info'): void {
    $stmt = getDB()->prepare('INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)');
    $stmt->execute([$userId, $title, $message, $type]);
}

function get_unread_notification_count(int $userId): int {
    $stmt = getDB()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}
