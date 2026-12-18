<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_teacher();
$pageTitle = t('announcements');
$pdo = getDB();

$classes = $pdo->prepare('SELECT id, name FROM classrooms WHERE teacher_id = ?');
$classes->execute([$user['id']]);
$classList = $classes->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'publish') {
    $cid = (int)($_POST['classroom_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    if ($cid && $title && $content) {
        $pdo->prepare('INSERT INTO announcements (classroom_id, teacher_id, title, content) VALUES (?, ?, ?, ?)')
            ->execute([$cid, $user['id'], $title, $content]);

        // Notify enrolled students
        $st = $pdo->prepare('SELECT student_id FROM classroom_enrollments WHERE classroom_id = ?');
        $st->execute([$cid]);
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $sid) {
            add_notification((int)$sid, 'New Announcement: ' . $title, $content, 'announcement');
        }
        set_flash('success', 'Announcement published & students notified!');
    }
    header('Location: ' . url('teacher/announcements.php'));
    exit;
}

$anns = $pdo->prepare('SELECT a.*, c.name AS class_name FROM announcements a JOIN classrooms c ON c.id = a.classroom_id WHERE a.teacher_id = ? ORDER BY a.created_at DESC');
$anns->execute([$user['id']]);
$annList = $anns->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="grid-2">
  <div class="card">
    <h3 style="margin-bottom:14px;">📢 Publish Announcement</h3>
    <form method="POST">
      <input type="hidden" name="action" value="publish">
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
        <label class="form-label">Title *</label>
        <input type="text" name="title" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label">Message *</label>
        <textarea name="content" id="ann_content" class="form-control" rows="4" required></textarea>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <button type="submit" class="btn btn-primary">Publish</button>
        <button type="button" onclick="generateAnnouncementAI()" id="btn_ann_ai" class="btn btn-outline">✨ Generate with AI</button>
      </div>
    </form>
  </div>
<script>
async function generateAnnouncementAI() {
  const title = document.querySelector('input[name="title"]').value.trim() || 'Class Update';
  const btn = document.getElementById('btn_ann_ai');
  btn.disabled = true; btn.textContent = 'Generating...';
  const fd = new FormData();
  fd.append('action', 'generate');
  fd.append('context_type', 'announcement');
  fd.append('prompt', `Write a clear, encouraging classroom announcement for students about: "${title}". Keep it concise and professional.`);
  const res = await sendAIRequest(fd, '<?= url('api/ai.php') ?>');
  btn.disabled = false; btn.textContent = '✨ Generate with AI';
  if (res.ok) {
    document.getElementById('ann_content').value = res.reply;
    MedhaSound.play('success');
  } else {
    alert(res.error);
  }
}
</script>

  <div class="card">
    <h3 style="margin-bottom:14px;">📜 Published Announcements</h3>
    <?php if (empty($annList)): ?>
      <p style="color:var(--text-muted);">No announcements yet.</p>
    <?php else: ?>
      <div style="display:grid;gap:10px;">
        <?php foreach ($annList as $a): ?>
          <div style="padding:12px;border:1px solid var(--border);border-radius:10px;">
            <div style="font-size:0.8rem;color:var(--sky);font-weight:700;"><?= e($a['class_name']) ?></div>
            <strong><?= e($a['title']) ?></strong>
            <p style="font-size:0.88rem;color:var(--text-muted);margin-top:4px;"><?= nl2br(e($a['content'])) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
