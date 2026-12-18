<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_student();
$pageTitle = t('learning_eval');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_eval') {
    $subject = trim($_POST['subject'] ?? 'General');
    $topic = trim($_POST['topic'] ?? 'Practice');
    $score = (float)($_POST['score'] ?? 0);
    $total = (int)($_POST['total'] ?? 5);
    $feedback = trim($_POST['feedback'] ?? '');
    $pdo->prepare('INSERT INTO learning_evaluations (student_id, subject, topic, score, total_questions, ai_feedback) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$user['id'], $subject, $topic, $score, $total, $feedback]);
    set_flash('success', 'Evaluation saved to your progress!');
    header('Location: ' . url('student/learning-evaluation.php'));
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM learning_evaluations WHERE student_id = ? ORDER BY created_at DESC LIMIT 10');
$stmt->execute([$user['id']]);
$history = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="grid-2">
  <div class="card">
    <h3 style="margin-bottom:10px;">📊 AI Learning Evaluation</h3>
    <p style="font-size:0.88rem;color:var(--text-muted);margin-bottom:14px;">Generate a quick 5-question practice quiz & evaluation on any topic.</p>
    <div class="form-group">
      <label class="form-label">Subject</label>
      <input type="text" id="eval_subject" class="form-control" placeholder="e.g. Biology">
    </div>
    <div class="form-group">
      <label class="form-label">Topic</label>
      <input type="text" id="eval_topic" class="form-control" placeholder="e.g. Cell Division">
    </div>
    <button onclick="startEvalAI()" id="btn_eval" class="btn btn-primary">✨ Generate Quiz & Evaluate</button>
    <div id="eval_out" style="margin-top:16px;white-space:pre-wrap;font-size:0.92rem;"></div>
  </div>

  <div class="card">
    <h3 style="margin-bottom:14px;">📈 Past Evaluations</h3>
    <?php if (empty($history)): ?>
      <p style="color:var(--text-muted);">No evaluations recorded yet.</p>
    <?php else: ?>
      <div style="display:grid;gap:10px;">
        <?php foreach ($history as $h): ?>
          <div style="padding:12px;border:1px solid var(--border);border-radius:10px;">
            <strong><?= e($h['subject']) ?> — <?= e($h['topic']) ?></strong>
            <div style="font-size:0.84rem;color:var(--sky);font-weight:700;">Score: <?= e($h['score']) ?> / <?= e($h['total_questions']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<script>
async function startEvalAI() {
  const s = document.getElementById('eval_subject').value.trim();
  const t = document.getElementById('eval_topic').value.trim();
  if (!s || !t) return alert('Enter subject and topic.');
  const btn = document.getElementById('btn_eval');
  const out = document.getElementById('eval_out');
  btn.disabled = true; btn.textContent = 'Generating...';
  const fd = new FormData();
  fd.append('action', 'generate');
  fd.append('context_type', 'learning_evaluation');
  fd.append('prompt', `Generate 5 multiple-choice questions on ${s} (${t}) with an answer key and brief explanations at the bottom.`);
  const res = await sendAIRequest(fd, '<?= url('api/ai.php') ?>');
  btn.disabled = false; btn.textContent = '✨ Generate Quiz & Evaluate';
  out.innerHTML = res.ok ? res.reply : `<span style="color:var(--danger);">${res.error}</span>`;
  if (res.ok) MedhaSound.play('success');
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
