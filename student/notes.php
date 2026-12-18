<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_student();
$pageTitle = t('my_notes');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'add') {
        $title = trim($_POST['title'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $content = trim($_POST['content'] ?? '');
        if ($title && $content) {
            $pdo->prepare('INSERT INTO notes (student_id, title, subject, content) VALUES (?, ?, ?, ?)')->execute([$user['id'], $title, $subject, $content]);
            set_flash('success', 'Note saved!');
        }
    } elseif (($_POST['action'] ?? '') === 'delete' && !empty($_POST['id'])) {
        $pdo->prepare('DELETE FROM notes WHERE id = ? AND student_id = ?')->execute([(int)$_POST['id'], $user['id']]);
    }
    header('Location: ' . url('student/notes.php'));
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM notes WHERE student_id = ? ORDER BY updated_at DESC');
$stmt->execute([$user['id']]);
$notes = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="grid-2">
  <div class="card">
    <h3 style="margin-bottom:14px;">📝 Create Note</h3>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-group">
        <label class="form-label">Title *</label>
        <input type="text" name="title" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label">Subject</label>
        <input type="text" name="subject" class="form-control">
      </div>
      <div class="form-group">
        <label class="form-label">Content *</label>
        <textarea name="content" class="form-control" rows="5" required></textarea>
      </div>
      <button type="submit" class="btn btn-primary">Save Note</button>
    </form>
  </div>

  <div class="card">
    <h3 style="margin-bottom:14px;">📒 Saved Notes</h3>
    <?php if (empty($notes)): ?>
      <p style="color:var(--text-muted);">No notes yet.</p>
    <?php else: ?>
      <div style="display:grid;gap:12px;">
        <?php foreach ($notes as $n): ?>
          <div style="padding:14px;border:1px solid var(--border);border-radius:10px;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <strong><?= e($n['title']) ?></strong>
              <form method="POST"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $n['id'] ?>"><button class="btn btn-danger btn-sm">🗑</button></form>
            </div>
            <div style="font-size:0.8rem;color:var(--sky);margin-bottom:6px;"><?= e($n['subject'] ?: 'General') ?></div>
            <p style="font-size:0.9rem;color:var(--text-muted);"><?= nl2br(e($n['content'])) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
