<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_student();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM books WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$book = $stmt->fetch();

if (!$book) {
    set_flash('danger', 'Book not found.');
    header('Location: ' . url('student/library.php'));
    exit;
}

$pageTitle = $book['title'];
include __DIR__ . '/../includes/header.php';
?>
<div style="margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
  <div>
    <a href="<?= url('student/library.php') ?>" class="btn btn-outline btn-sm">← Back to Library</a>
    <strong style="margin-left:10px;font-size:1.1rem;"><?= e($book['title']) ?></strong>
    <span style="color:var(--text-muted);font-size:0.88rem;">by <?= e($book['author']) ?></span>
  </div>
  <a href="<?= url($book['pdf_file_path']) ?>" download class="btn btn-outline btn-sm">⬇ Download PDF</a>
</div>

<div class="grid-2" style="grid-template-columns: 1.35fr 0.85fr; align-items:start;">
  <div class="card" style="padding:10px;">
    <iframe src="<?= url($book['pdf_file_path']) ?>" style="width:100%;height:620px;border:none;border-radius:10px;"></iframe>
  </div>

  <div class="card">
    <h3 style="margin-bottom:6px;">✨ Context-Aware AI Tutor</h3>
    <p style="font-size:0.84rem;color:var(--text-muted);margin-bottom:12px;">
      Ask questions about <strong><?= e($book['title']) ?></strong> (<?= e($book['subject']) ?>).
    </p>
    <div class="chat-box" id="book_chat_box" style="height:420px;"></div>
    <div style="display:flex;gap:8px;">
      <input type="text" id="book_ai_input" class="form-control" placeholder="Ask about this book..." onkeydown="if(event.key==='Enter') askBookAI()">
      <button onclick="askBookAI()" id="btn_book_ai" class="btn btn-primary">Send</button>
    </div>
  </div>
</div>

<script>
async function askBookAI() {
  const input = document.getElementById('book_ai_input');
  const box = document.getElementById('book_chat_box');
  const btn = document.getElementById('btn_book_ai');
  const msg = input.value.trim();
  if (!msg) return;

  box.innerHTML += `<div class="chat-msg user"><div class="chat-bubble">${msg}</div></div>`;
  input.value = '';
  btn.disabled = true;

  const fd = new FormData();
  fd.append('action', 'chat');
  fd.append('context_type', 'book_reader');
  fd.append('context_ref_id', '<?= (int)$book['id'] ?>');
  fd.append('prompt', msg);

  const res = await sendAIRequest(fd, '<?= url('api/ai.php') ?>');
  btn.disabled = false;
  box.innerHTML += `<div class="chat-msg ai"><div class="chat-bubble">${res.ok ? res.reply : 'Error: ' + res.error}</div></div>`;
  box.scrollTop = box.scrollHeight;
  if (res.ok) MedhaSound.play('success');
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
