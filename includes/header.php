<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/i18n.php';

$user = current_user();
$lang = current_lang();
$theme = $_SESSION['theme'] ?? ($user['preferred_theme'] ?? 'light');
$pageTitle = $pageTitle ?? APP_NAME;
$unreadCount = $user ? get_unread_notification_count((int)$user['id']) : 0;
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" data-theme="<?= e($theme) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — <?= APP_NAME ?></title>
  <link rel="stylesheet" href="<?= url('assets/css/style.css?v=5') ?>">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body>
<?php if ($user): ?>
<div class="app-shell">
  <?php include __DIR__ . '/sidebar.php'; ?>
  <div class="main-wrap">
    <header class="topbar">
      <div class="topbar-left">
        <button class="menu-toggle" onclick="toggleSidebar()" aria-label="Menu">☰</button>
        <h3 style="font-size:1.05rem;font-weight:700;"><?= e($pageTitle) ?></h3>
      </div>
      <div class="topbar-right">
        <a href="?lang=<?= $lang === 'en' ? 'bn' : 'en' ?>" class="btn btn-outline btn-sm">
          <?= $lang === 'en' ? 'বাংলা' : 'EN' ?>
        </a>
        <button onclick="toggleTheme()" class="btn btn-outline btn-sm" title="Toggle Light/Dark">🌓</button>
        <a href="<?= url($user['role'] . '/notifications.php') ?>" class="btn btn-outline btn-sm">
          🔔 <?= $unreadCount > 0 ? "<span style='color:var(--sky);font-weight:800;'>{$unreadCount}</span>" : '' ?>
        </a>
        <span style="font-size:0.88rem;font-weight:600;"><?= e($user['full_name']) ?></span>
      </div>
    </header>
    <main class="content">
      <?php if ($flash = get_flash()): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
      <?php endif; ?>
<?php endif; ?>
