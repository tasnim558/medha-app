<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_student();
$pageTitle = t('study_timeline');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $targetDate = $_POST['target_date'] ?? date('Y-m-d');
        $notes = trim($_POST['notes'] ?? '');
        if ($title) {
            $pdo->prepare('INSERT INTO study_timeline (student_id, title, subject, target_date, notes) VALUES (?, ?, ?, ?, ?)')
                ->execute([$user['id'], $title, $subject, $targetDate, $notes]);
            set_flash('success', 'Study goal added to timeline!');
        }
    } elseif ($action === 'status' && !empty($_POST['id'])) {
        $status = $_POST['status'] ?? 'completed';
        $pdo->prepare('UPDATE study_timeline SET status = ? WHERE id = ? AND student_id = ?')
            ->execute([$status, (int)$_POST['id'], $user['id']]);
    } elseif ($action === 'delete' && !empty($_POST['id'])) {
        $pdo->prepare('DELETE FROM study_timeline WHERE id = ? AND student_id = ?')
            ->execute([(int)$_POST['id'], $user['id']]);
    }
    header('Location: ' . url('student/study-timeline.php'));
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM study_timeline WHERE student_id = ? ORDER BY target_date ASC');
$stmt->execute([$user['id']]);
$items = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="grid-2">
  <div class="card">
    <h3 style="margin-bottom:14px;">➕ Add Study Milestone</h3>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-group">
        <label class="form-label">Goal / Topic Title *</label>
        <input type="text" name="title" class="form-control" required placeholder="e.g. Complete Physics Chapter 4">
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Subject</label>
          <input type="text" name="subject" class="form-control" placeholder="Physics">
        </div>
        <div class="form-group">
          <label class="form-label">Target Date *</label>
          <input type="date" name="target_date" class="form-control" required value="<?= date('Y-m-d') ?>">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Notes</label>
        <textarea name="notes" class="form-control" rows="2"></textarea>
      </div>
      <button type="submit" class="btn btn-primary">Add to Timeline</button>
    </form>
  </div>

  <div class="card">
    <h3 style="margin-bottom:14px;">📅 Your Study Timeline</h3>
    <?php if (empty($items)): ?>
      <div style="text-align:center;padding:24px;">
        <img src="<?= url('assets/images/empty-state.svg') ?>" alt="Empty" style="width:140px;">
        <p style="color:var(--text-muted);margin-top:8px;">No study milestones yet. Add one!</p>
      </div>
    <?php else: ?>
      <div style="display:grid;gap:12px;">
        <?php foreach ($items as $item): ?>
          <div style="padding:14px;border:1px solid var(--border);border-radius:10px;display:flex;justify-content:space-between;align-items:center;gap:10px;">
            <div>
              <strong><?= e($item['title']) ?></strong>
              <div style="font-size:0.82rem;color:var(--text-muted);">
                <?= e($item['subject'] ?: 'General') ?> · Due: <?= e($item['target_date']) ?> ·
                <span style="color:var(--sky);font-weight:700;"><?= strtoupper(e($item['status'])) ?></span>
              </div>
            </div>
            <div style="display:flex;gap:6px;">
              <?php if ($item['status'] !== 'completed'): ?>
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="action" value="status">
                  <input type="hidden" name="id" value="<?= $item['id'] ?>">
                  <input type="hidden" name="status" value="completed">
                  <button class="btn btn-outline btn-sm">✓</button>
                </form>
              <?php endif; ?>
              <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $item['id'] ?>">
                <button class="btn btn-danger btn-sm">🗑</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
