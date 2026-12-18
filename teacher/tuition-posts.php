<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_teacher();
$pageTitle = t('tuition_posts');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $phone = trim($_POST['phone'] ?? '');
        $fee = trim($_POST['monthly_fee'] ?? '');
        if (!preg_match('/^\d{11}$/', $phone)) {
            set_flash('danger', 'Contact Phone must be exactly 11 digits (numbers only).');
        } elseif (!preg_match('/^\d+$/', $fee)) {
            set_flash('danger', 'Monthly Fee must be a valid number (digits only).');
        } else {
            $pdo->prepare('INSERT INTO tuition_posts (teacher_id, teacher_name, qualification_summary, subjects, class_levels, teaching_mode, location, schedule_days, monthly_fee, phone, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([
                    $user['id'],
                    trim($_POST['teacher_name'] ?? $user['full_name']),
                    trim($_POST['qualification_summary'] ?? ''),
                    trim($_POST['subjects'] ?? ''),
                    trim($_POST['class_levels'] ?? ''),
                    $_POST['teaching_mode'] ?? 'Both',
                    trim($_POST['location'] ?? ''),
                    trim($_POST['schedule_days'] ?? ''),
                    $fee,
                    $phone,
                    trim($_POST['description'] ?? '')
                ]);
            set_flash('success', 'Tuition post published! Students can now find you in Find a Teacher.');
        }
    } elseif ($action === 'toggle' && !empty($_POST['id'])) {
        $pdo->prepare('UPDATE tuition_posts SET is_active = NOT is_active WHERE id = ? AND teacher_id = ?')
            ->execute([(int)$_POST['id'], $user['id']]);
        set_flash('success', 'Tuition post status updated.');
    } elseif ($action === 'delete' && !empty($_POST['id'])) {
        $pdo->prepare('DELETE FROM tuition_posts WHERE id = ? AND teacher_id = ?')
            ->execute([(int)$_POST['id'], $user['id']]);
        set_flash('success', 'Tuition post deleted.');
    }
    header('Location: ' . url('teacher/tuition-posts.php'));
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM tuition_posts WHERE teacher_id = ? ORDER BY created_at DESC');
$stmt->execute([$user['id']]);
$posts = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="grid-2" style="align-items:start;">
  <div class="card">
    <h3 style="margin-bottom:14px;">🎓 Create "Available to Teach" Post</h3>
    <form method="POST">
      <input type="hidden" name="action" value="create">
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Teacher Name *</label>
          <input type="text" name="teacher_name" class="form-control" required value="<?= e($user['full_name']) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Contact Phone * (11 digits)</label>
          <input type="text" name="phone" class="form-control" required pattern="\d{11}" minlength="11" maxlength="11" title="Enter exactly 11 digits" value="<?= e($user['phone'] ?? '') ?>" placeholder="01XXXXXXXXX">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Qualification & Experience Summary *</label>
        <input type="text" name="qualification_summary" class="form-control" required placeholder="e.g. BSc in Physics (DU), 3 Years Experience">
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Subjects Offered *</label>
          <input type="text" name="subjects" class="form-control" required placeholder="e.g. Physics, Math, ICT">
        </div>
        <div class="form-group">
          <label class="form-label">Classes / Levels *</label>
          <input type="text" name="class_levels" class="form-control" required placeholder="e.g. Class 9-12 / HSC">
        </div>
      </div>
      <div class="grid-3">
        <div class="form-group">
          <label class="form-label">Teaching Mode</label>
          <select name="teaching_mode" class="form-control">
            <option value="Both">Both (Online & Offline)</option>
            <option value="Online">Online Only</option>
            <option value="Offline">Offline Only</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Location / Area</label>
          <input type="text" name="location" class="form-control" placeholder="e.g. Dhanmondi, Dhaka">
        </div>
        <div class="form-group">
          <label class="form-label">Monthly Fee * (Numbers only)</label>
          <input type="number" name="monthly_fee" class="form-control" required min="0" placeholder="e.g. 3000">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Preferred Schedule / Days</label>
        <input type="text" name="schedule_days" class="form-control" placeholder="e.g. Sat, Mon, Wed (5 PM - 7 PM)">
      </div>
      <div class="form-group">
        <label class="form-label">Detailed Description</label>
        <textarea name="description" class="form-control" rows="2" placeholder="Teaching style, batch or 1-on-1 details..."></textarea>
      </div>
      <button type="submit" class="btn btn-primary">Publish Tuition Post</button>
    </form>
  </div>

  <div class="card">
    <h3 style="margin-bottom:14px;">📋 My Tuition Posts</h3>
    <?php if (empty($posts)): ?>
      <p style="color:var(--text-muted);">No tuition posts yet.</p>
    <?php else: ?>
      <div style="display:grid;gap:12px;">
        <?php foreach ($posts as $p): ?>
          <div style="padding:14px;border:1px solid var(--border);border-radius:12px;">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
              <strong><?= e($p['subjects']) ?> (<?= e($p['class_levels']) ?>)</strong>
              <span style="font-size:0.78rem;padding:3px 10px;border-radius:99px;background:<?= $p['is_active'] ? 'rgba(16,185,129,0.15)' : 'rgba(239,68,68,0.15)' ?>;color:<?= $p['is_active'] ? '#10b981' : '#ef4444' ?>;font-weight:700;">
                <?= $p['is_active'] ? 'ACTIVE' : 'INACTIVE' ?>
              </span>
            </div>
            <div style="font-size:0.84rem;color:var(--text-muted);margin:6px 0;">
              Mode: <strong><?= e($p['teaching_mode']) ?></strong> · Fee: <?= e($p['monthly_fee']) ?> · 📞 <?= e($p['phone']) ?>
            </div>
            <div style="display:flex;gap:8px;margin-top:8px;">
              <form method="POST"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-outline btn-sm">Toggle Active</button></form>
              <form method="POST" onsubmit="return confirm('Delete this post?');"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-danger btn-sm">Delete</button></form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
