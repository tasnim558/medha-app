<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_teacher();
$pageTitle = t('ai_lesson_plan');
include __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:900px;margin:0 auto;">
  <h2 style="margin-bottom:8px;">📋 AI Lesson Plan Generator</h2>
  <p style="color:var(--text-muted);margin-bottom:18px;">Create structured, engaging lesson plans with learning objectives, activities, and assessments.</p>
  <div class="grid-3">
    <div class="form-group">
      <label class="form-label">Class / Level</label>
      <input type="text" id="lp_class" class="form-control" placeholder="e.g. Class 9">
    </div>
    <div class="form-group">
      <label class="form-label">Subject</label>
      <input type="text" id="lp_subject" class="form-control" placeholder="e.g. Mathematics">
    </div>
    <div class="form-group">
      <label class="form-label">Duration (Minutes)</label>
      <input type="number" id="lp_dur" class="form-control" value="45">
    </div>
  </div>
  <div class="form-group">
    <label class="form-label">Lesson Topic</label>
    <input type="text" id="lp_topic" class="form-control" placeholder="e.g. Quadratic Equations">
  </div>
  <button onclick="genLessonPlan()" id="btn_lp" class="btn btn-primary">✨ Generate Lesson Plan</button>
  <div id="lp_out" style="margin-top:20px;padding:18px;background:var(--surface-2);border-radius:12px;white-space:pre-wrap;display:none;"></div>
</div>
<script>
async function genLessonPlan() {
  const cls = document.getElementById('lp_class').value.trim();
  const sub = document.getElementById('lp_subject').value.trim();
  const dur = document.getElementById('lp_dur').value;
  const topic = document.getElementById('lp_topic').value.trim();
  if (!cls || !sub || !topic) return alert('Please fill in all fields.');
  const btn = document.getElementById('btn_lp');
  const out = document.getElementById('lp_out');
  btn.disabled = true; btn.textContent = 'Generating...';
  const fd = new FormData();
  fd.append('action', 'generate');
  fd.append('context_type', 'lesson_plan');
  fd.append('prompt', `Create a ${dur}-minute lesson plan for ${cls} ${sub} on "${topic}". Include Learning Objectives, Warm-up, Core Instruction, Student Activity, and Quick Assessment.`);
  const res = await sendAIRequest(fd, '<?= url('api/ai.php') ?>');
  btn.disabled = false; btn.textContent = '✨ Generate Lesson Plan';
  out.style.display = 'block';
  out.innerHTML = res.ok ? res.reply : `<span style="color:var(--danger);">${res.error}</span>`;
  if (res.ok) MedhaSound.play('success');
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
