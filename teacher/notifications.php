<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_teacher();
$pageTitle = t('notifications');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_read') {
    $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$user['id']]);
    header('Location: ' . url('teacher/notifications.php'));
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 30');
$stmt->execute([$user['id']]);
$notifs = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
    <h3>🔔 Notifications</h3>
    <form method="POST"><input type="hidden" name="action" value="mark_read"><button class="btn btn-outline btn-sm">Mark all as read</button></form>
  </div>
  <?php if (empty($notifs)): ?>
    <p style="color:var(--text-muted);">No notifications yet.</p>
  <?php else: ?>
    <div style="display:grid;gap:10px;">
      <?php foreach ($notifs as $n): ?>
        <div style="padding:14px;border:1px solid var(--border);border-radius:10px;opacity:<?= $n['is_read'] ? '0.7' : '1' ?>;">
          <strong><?= e($n['title']) ?></strong>
          <p style="font-size:0.9rem;color:var(--text-muted);margin:4px 0;"><?= e($n['message']) ?></p>
          <small style="color:var(--text-muted);"><?= e($n['created_at']) ?></small>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
