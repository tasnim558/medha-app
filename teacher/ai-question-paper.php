<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_teacher();
$pageTitle = t('ai_question_paper');
include __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:900px;margin:0 auto;">
  <h2 style="margin-bottom:8px;">📄 AI Question Paper Generator</h2>
  <p style="color:var(--text-muted);margin-bottom:18px;">Generate exam-ready question papers (MCQ + Creative/Short Questions) with Gemini AI.</p>
  <div class="grid-3">
    <div class="form-group">
      <label class="form-label">Class / Level</label>
      <input type="text" id="qp_class" class="form-control" placeholder="e.g. Class 10 / SSC">
    </div>
    <div class="form-group">
      <label class="form-label">Subject</label>
      <input type="text" id="qp_subject" class="form-control" placeholder="e.g. Chemistry">
    </div>
    <div class="form-group">
      <label class="form-label">Total Marks</label>
      <input type="number" id="qp_marks" class="form-control" value="50">
    </div>
  </div>
  <div class="form-group">
    <label class="form-label">Chapters / Topics</label>
    <textarea id="qp_topics" class="form-control" rows="2" placeholder="e.g. Chemical Bonding, Periodic Table"></textarea>
  </div>
  <button onclick="genQuestionPaper()" id="btn_qp" class="btn btn-primary">✨ Generate Question Paper</button>
  <div id="qp_out" style="margin-top:20px;padding:18px;background:var(--surface-2);border-radius:12px;white-space:pre-wrap;display:none;"></div>
</div>
<script>
async function genQuestionPaper() {
  const cls = document.getElementById('qp_class').value.trim();
  const sub = document.getElementById('qp_subject').value.trim();
  const marks = document.getElementById('qp_marks').value;
  const topics = document.getElementById('qp_topics').value.trim();
  if (!cls || !sub || !topics) return alert('Please fill in class, subject, and topics.');
  const btn = document.getElementById('btn_qp');
  const out = document.getElementById('qp_out');
  btn.disabled = true; btn.textContent = 'Generating...';
  const fd = new FormData();
  fd.append('action', 'generate');
  fd.append('context_type', 'question_paper');
  fd.append('prompt', `Create a formal exam question paper for ${cls}, Subject: ${sub}, Total Marks: ${marks}. Topics: ${topics}. Include Section A (MCQs) and Section B (Short & Creative Questions) with mark distribution.`);
  const res = await sendAIRequest(fd, '<?= url('api/ai.php') ?>');
  btn.disabled = false; btn.textContent = '✨ Generate Question Paper';
  out.style.display = 'block';
  out.innerHTML = res.ok ? res.reply : `<span style="color:var(--danger);">${res.error}</span>`;
  if (res.ok) MedhaSound.play('success');
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
