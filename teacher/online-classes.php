<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_teacher();
$pageTitle = t('online_classes');
$pdo = getDB();

$classes = $pdo->prepare('SELECT id, name FROM classrooms WHERE teacher_id = ?');
$classes->execute([$user['id']]);
$classList = $classes->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'schedule') {
    $cid = (int)($_POST['classroom_id'] ?? 0);
    $topic = trim($_POST['topic'] ?? '');
    $platform = $_POST['platform'] ?? 'Google Meet';
    $link = trim($_POST['meeting_link'] ?? '');
    $dt = $_POST['scheduled_at'] ?? '';
    if ($cid && $topic && $link && $dt) {
        $pdo->prepare('INSERT INTO online_classes (classroom_id, teacher_id, topic, platform, meeting_link, scheduled_at) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$cid, $user['id'], $topic, $platform, $link, $dt]);
        set_flash('success', 'Online class scheduled!');
    }
    header('Location: ' . url('teacher/online-classes.php'));
    exit;
}

$list = $pdo->prepare('SELECT o.*, c.name AS class_name FROM online_classes o JOIN classrooms c ON c.id = o.classroom_id WHERE o.teacher_id = ? ORDER BY o.scheduled_at DESC');
$list->execute([$user['id']]);
$onlineList = $list->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="grid-2">
  <div class="card">
    <h3 style="margin-bottom:14px;">🎥 Schedule Online Class (Zoom / Meet)</h3>
    <form method="POST">
      <input type="hidden" name="action" value="schedule">
      <div class="form-group">
        <label class="form-label">Classroom *</label>
        <select name="classroom_id" class="form-control" required>
          <option value="">Select Classroom</option>
          <?php foreach ($classList as $c): ?>
            <option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Topic *</label>
        <input type="text" name="topic" class="form-control" required placeholder="e.g. Chapter 5 Live Revision">
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Platform</label>
          <select name="platform" class="form-control">
            <option value="Google Meet">Google Meet</option>
            <option value="Zoom">Zoom</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Date & Time *</label>
          <input type="datetime-local" name="scheduled_at" class="form-control" required>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">External Meeting Link *</label>
        <input type="url" name="meeting_link" class="form-control" required placeholder="https://meet.google.com/xxx-yyyy-zzz">
      </div>
      <button type="submit" class="btn btn-primary">Schedule Class</button>
    </form>
  </div>

  <div class="card">
    <h3 style="margin-bottom:14px;">📅 Scheduled Classes</h3>
    <?php if (empty($onlineList)): ?>
      <p style="color:var(--text-muted);">No classes scheduled yet.</p>
    <?php else: ?>
      <div style="display:grid;gap:10px;">
        <?php foreach ($onlineList as $o): ?>
          <div style="padding:12px;border:1px solid var(--border);border-radius:10px;display:flex;justify-content:space-between;align-items:center;">
            <div>
              <strong><?= e($o['topic']) ?></strong>
              <div style="font-size:0.82rem;color:var(--text-muted);"><?= e($o['class_name']) ?> · <?= e($o['platform']) ?> · <?= e($o['scheduled_at']) ?></div>
            </div>
            <a href="<?= e($o['meeting_link']) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Open Link</a>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
