<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_student();
$pageTitle = t('study_routine');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'add') {
        $day = $_POST['day_of_week'] ?? 'Saturday';
        $start = $_POST['start_time'] ?? '18:00';
        $end = $_POST['end_time'] ?? '19:30';
        $subject = trim($_POST['subject'] ?? '');
        $activity = trim($_POST['activity'] ?? '');
        if ($subject) {
            $pdo->prepare('INSERT INTO study_routines (student_id, day_of_week, start_time, end_time, subject, activity) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$user['id'], $day, $start, $end, $subject, $activity]);
            set_flash('success', 'Routine slot added!');
        }
    } elseif (($_POST['action'] ?? '') === 'delete' && !empty($_POST['id'])) {
        $pdo->prepare('DELETE FROM study_routines WHERE id = ? AND student_id = ?')->execute([(int)$_POST['id'], $user['id']]);
    }
    header('Location: ' . url('student/study-routine.php'));
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM study_routines WHERE student_id = ? ORDER BY FIELD(day_of_week,"Saturday","Sunday","Monday","Tuesday","Wednesday","Thursday","Friday"), start_time');
$stmt->execute([$user['id']]);
$routines = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="grid-2" style="margin-bottom:20px;">
  <div class="card">
    <h3 style="margin-bottom:14px;">⏰ Add Routine Slot</h3>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="grid-3">
        <div class="form-group">
          <label class="form-label">Day</label>
          <select name="day_of_week" class="form-control">
            <?php foreach (['Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday'] as $d): ?>
              <option value="<?= $d ?>"><?= $d ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Start</label>
          <input type="time" name="start_time" class="form-control" value="18:00" required>
        </div>
        <div class="form-group">
          <label class="form-label">End</label>
          <input type="time" name="end_time" class="form-control" value="19:30" required>
        </div>
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Subject *</label>
          <input type="text" name="subject" class="form-control" required placeholder="e.g. Mathematics">
        </div>
        <div class="form-group">
          <label class="form-label">Activity</label>
          <input type="text" name="activity" class="form-control" placeholder="Practice problems">
        </div>
      </div>
      <button type="submit" class="btn btn-primary">Add Slot</button>
    </form>
  </div>

  <div class="card">
    <h3 style="margin-bottom:10px;">✨ AI Routine Generator</h3>
    <p style="font-size:0.88rem;color:var(--text-muted);margin-bottom:12px;">Tell MEDHA AI your subjects & daily free hours to generate a smart routine.</p>
    <textarea id="ai_routine_prompt" class="form-control" rows="3" placeholder="e.g. I am in Class 10. Subjects: Math, Physics, Chemistry, English. I can study 4 hours daily after 5 PM."></textarea>
    <button onclick="generateRoutineAI()" id="btn_ai_routine" class="btn btn-primary" style="margin-top:10px;">✨ Generate with Gemini AI</button>
    <div id="ai_routine_out" style="margin-top:14px;white-space:pre-wrap;font-size:0.9rem;"></div>
  </div>
</div>

<div class="card">
  <h3 style="margin-bottom:14px;">📋 My Weekly Routine</h3>
  <?php if (empty($routines)): ?>
    <p style="color:var(--text-muted);">No routine slots added yet.</p>
  <?php else: ?>
    <div style="display:grid;gap:10px;">
      <?php foreach ($routines as $r): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:12px;border:1px solid var(--border);border-radius:10px;">
          <div>
            <strong><?= e($r['day_of_week']) ?></strong> · <?= e(substr($r['start_time'],0,5)) ?> - <?= e(substr($r['end_time'],0,5)) ?>
            — <span style="color:var(--purple);font-weight:700;"><?= e($r['subject']) ?></span>
            <span style="color:var(--text-muted);font-size:0.85rem;"><?= e($r['activity']) ?></span>
          </div>
          <form method="POST">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= $r['id'] ?>">
            <button class="btn btn-danger btn-sm">🗑</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<script>
async function generateRoutineAI() {
  const prompt = document.getElementById('ai_routine_prompt').value.trim();
  if (!prompt) return alert('Please describe your subjects and schedule.');
  const btn = document.getElementById('btn_ai_routine');
  const out = document.getElementById('ai_routine_out');
  btn.disabled = true; btn.textContent = 'Generating...';
  const fd = new FormData();
  fd.append('action', 'generate');
  fd.append('context_type', 'study_routine');
  fd.append('prompt', 'Create a structured weekly study routine for: ' + prompt);
  const res = await sendAIRequest(fd, '<?= url('api/ai.php') ?>');
  btn.disabled = false; btn.textContent = '✨ Generate with Gemini AI';
  out.innerHTML = res.ok ? res.reply : `<span style="color:var(--danger);">${res.error}</span>`;
  if (res.ok) MedhaSound.play('success');
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
