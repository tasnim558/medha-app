<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_student();
$pageTitle = t('ai_planner');
include __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:900px;margin:0 auto;">
  <h2 style="margin-bottom:8px;">🧠 AI Study Planner</h2>
  <p style="color:var(--text-muted);margin-bottom:18px;">Enter your upcoming exam, syllabus topics, and days remaining. Gemini AI will craft a day-by-day study plan.</p>
  <div class="grid-3">
    <div class="form-group">
      <label class="form-label">Subject / Exam</label>
      <input type="text" id="plan_subject" class="form-control" placeholder="e.g. HSC Physics 1st Paper">
    </div>
    <div class="form-group">
      <label class="form-label">Days Remaining</label>
      <input type="number" id="plan_days" class="form-control" value="14" min="1" max="180">
    </div>
    <div class="form-group">
      <label class="form-label">Daily Hours</label>
      <input type="number" id="plan_hours" class="form-control" value="3" min="1" max="14">
    </div>
  </div>
  <div class="form-group">
    <label class="form-label">Topics / Chapters to Cover</label>
    <textarea id="plan_topics" class="form-control" rows="3" placeholder="e.g. Vector, Newtonian Mechanics, Work & Energy, Gravitation"></textarea>
  </div>
  <button onclick="generateStudyPlan()" id="btn_plan" class="btn btn-primary">✨ Generate AI Study Plan</button>
  <div id="plan_result" style="margin-top:20px;padding:18px;background:var(--surface-2);border-radius:12px;white-space:pre-wrap;display:none;"></div>
</div>
<script>
async function generateStudyPlan() {
  const subj = document.getElementById('plan_subject').value.trim();
  const days = document.getElementById('plan_days').value;
  const hrs = document.getElementById('plan_hours').value;
  const topics = document.getElementById('plan_topics').value.trim();
  if (!subj || !topics) return alert('Please enter subject and topics.');
  const btn = document.getElementById('btn_plan');
  const out = document.getElementById('plan_result');
  btn.disabled = true; btn.textContent = 'Generating Plan...';
  const fd = new FormData();
  fd.append('action', 'generate');
  fd.append('context_type', 'study_planner');
  fd.append('prompt', `Create a detailed ${days}-day study plan (${hrs} hours/day) for ${subj}. Topics: ${topics}. Include revision days and practice tips.`);
  const res = await sendAIRequest(fd, '<?= url('api/ai.php') ?>');
  btn.disabled = false; btn.textContent = '✨ Generate AI Study Plan';
  out.style.display = 'block';
  out.innerHTML = res.ok ? res.reply : `<span style="color:var(--danger);">${res.error}</span>`;
  if (res.ok) MedhaSound.play('success');
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
