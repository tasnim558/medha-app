<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_student();
$pageTitle = t('ai_assistant');
$pdo = getDB();

$activeChatId = (int)($_GET['chat_id'] ?? 0);
$chats = $pdo->prepare('SELECT * FROM ai_chats WHERE user_id = ? AND context_type = "global" ORDER BY created_at DESC LIMIT 15');
$chats->execute([$user['id']]);
$chatList = $chats->fetchAll();

$messages = [];
if ($activeChatId) {
    $stmt = $pdo->prepare('SELECT m.* FROM ai_messages m JOIN ai_chats c ON c.id = m.chat_id WHERE m.chat_id = ? AND c.user_id = ? ORDER BY m.id ASC');
    $stmt->execute([$activeChatId, $user['id']]);
    $messages = $stmt->fetchAll();
}

include __DIR__ . '/../includes/header.php';
?>
<div class="grid-2" style="grid-template-columns: 260px 1fr; align-items:start;">
  <div class="card">
    <a href="<?= url('student/ai-assistant.php') ?>" class="btn btn-primary" style="width:100%;margin-bottom:14px;">+ New Chat</a>
    <h4 style="font-size:0.85rem;color:var(--text-muted);margin-bottom:8px;">Chat History</h4>
    <div style="display:grid;gap:6px;">
      <?php foreach ($chatList as $c): ?>
        <a href="?chat_id=<?= $c['id'] ?>" class="btn btn-outline btn-sm" style="justify-content:flex-start;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
          💬 <?= e($c['title']) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card">
    <h3 style="margin-bottom:10px;">✨ MEDHA Student AI Assistant</h3>
    <div class="chat-box" id="global_chat_box">
      <?php foreach ($messages as $m): ?>
        <div class="chat-msg <?= $m['sender'] === 'user' ? 'user' : 'ai' ?>">
          <div class="chat-bubble"><?= nl2br(e($m['message'])) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <input type="file" id="ai_pdf_file" accept="application/pdf,image/jpeg,image/png,image/webp" class="form-control" style="max-width:220px;" title="Optional PDF or Photo">
      <input type="text" id="global_ai_input" class="form-control" style="flex:1;" placeholder="Ask any study question, or attach a PDF to summarize..." onkeydown="if(event.key==='Enter') sendGlobalAI()">
      <button onclick="sendGlobalAI()" id="btn_global_ai" class="btn btn-primary">Send</button>
    </div>
    <div style="margin-top:16px;padding:14px;border:1px solid var(--border);border-radius:12px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;background:var(--surface-2);">
      <div>
        <strong>🎨 Gamma AI Study Slides</strong>
        <div style="font-size:0.84rem;color:var(--text-muted);">Generate a study slide-deck outline with Gemini or open Gamma AI.</div>
      </div>
      <div style="display:flex;gap:8px;">
        <button type="button" onclick="document.getElementById('global_ai_input').value='Create a 7-slide study presentation outline on ';document.getElementById('global_ai_input').focus();" class="btn btn-outline btn-sm">✨ Slide Outline</button>
        <a href="https://gamma.app" target="_blank" rel="noopener" class="btn btn-primary btn-sm">Open Gamma AI ↗</a>
      </div>
    </div>
  </div>
</div>

<script>
let currentChatId = <?= $activeChatId ?: 'null' ?>;
async function sendGlobalAI() {
  const input = document.getElementById('global_ai_input');
  const pdf = document.getElementById('ai_pdf_file').files[0];
  const box = document.getElementById('global_chat_box');
  const btn = document.getElementById('btn_global_ai');
  const msg = input.value.trim();
  if (!msg) return;

  box.innerHTML += `<div class="chat-msg user"><div class="chat-bubble">${msg}</div></div>`;
  input.value = '';
  btn.disabled = true; btn.textContent = '...';

  const fd = new FormData();
  fd.append('action', 'chat');
  fd.append('context_type', 'global');
  if (currentChatId) fd.append('chat_id', currentChatId);
  fd.append('prompt', msg);
  if (pdf) fd.append('pdf_file', pdf);

  const res = await sendAIRequest(fd, '<?= url('api/ai.php') ?>');
  btn.disabled = false; btn.textContent = 'Send';
  if (res.ok) {
    currentChatId = res.chat_id;
    box.innerHTML += `<div class="chat-msg ai"><div class="chat-bubble">${res.reply}</div></div>`;
    MedhaSound.play('success');
  } else {
    box.innerHTML += `<div class="chat-msg ai"><div class="chat-bubble" style="color:var(--danger);">${res.error}</div></div>`;
  }
  box.scrollTop = box.scrollHeight;
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
