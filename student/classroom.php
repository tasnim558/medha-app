<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_student();
$pageTitle = t('my_classroom');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'join') {
    $code = strtoupper(trim($_POST['join_code'] ?? ''));
    if ($code) {
        $stmt = $pdo->prepare('SELECT id, name FROM classrooms WHERE join_code = ? LIMIT 1');
        $stmt->execute([$code]);
        $cls = $stmt->fetch();
        if (!$cls) {
            set_flash('danger', 'Invalid classroom joining code.');
        } else {
            $chk = $pdo->prepare('SELECT id FROM classroom_enrollments WHERE classroom_id = ? AND student_id = ?');
            $chk->execute([$cls['id'], $user['id']]);
            if ($chk->fetch()) {
                set_flash('warning', 'You are already enrolled in ' . $cls['name']);
            } else {
                $pdo->prepare('INSERT INTO classroom_enrollments (classroom_id, student_id) VALUES (?, ?)')->execute([$cls['id'], $user['id']]);
                set_flash('success', 'Joined classroom: ' . $cls['name']);
            }
        }
    }
    header('Location: ' . url('student/classroom.php'));
    exit;
}

$stmt = $pdo->prepare('
    SELECT c.*, u.full_name AS teacher_name
    FROM classroom_enrollments ce
    JOIN classrooms c ON c.id = ce.classroom_id
    JOIN users u ON u.id = c.teacher_id
    WHERE ce.student_id = ?
    ORDER BY ce.joined_at DESC
');
$stmt->execute([$user['id']]);
$classrooms = $stmt->fetchAll();

// Announcements, Online Classes & Assignments (filtered by selected classroom if ?view= is set)
$viewId = (int)($_GET['view'] ?? 0);
$classIds = array_column($classrooms, 'id');
if ($viewId && in_array($viewId, $classIds)) {
    $filterIds = [$viewId];
} else {
    $filterIds = $classIds;
}
$announcements = [];
$onlineClasses = [];
if ($filterIds) {
    $in = implode(',', array_map('intval', $filterIds));
    $announcements = $pdo->query("SELECT a.*, c.name AS class_name FROM announcements a JOIN classrooms c ON c.id = a.classroom_id WHERE a.classroom_id IN ($in) ORDER BY a.created_at DESC LIMIT 10")->fetchAll();
    $onlineClasses = $pdo->query("SELECT o.*, c.name AS class_name FROM online_classes o JOIN classrooms c ON c.id = o.classroom_id WHERE o.classroom_id IN ($in) ORDER BY o.scheduled_at DESC LIMIT 10")->fetchAll();
    $assignments = $pdo->query("SELECT a.*, c.name AS class_name, (SELECT s.id FROM assignment_submissions s WHERE s.assignment_id = a.id AND s.student_id = {$user['id']} LIMIT 1) AS my_sub_id FROM assignments a JOIN classrooms c ON c.id = a.classroom_id WHERE a.classroom_id IN ($in) ORDER BY a.created_at DESC LIMIT 15")->fetchAll();
} else {
    $assignments = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_assignment') {
    $aid = (int)($_POST['assignment_id'] ?? 0);
    $ans = trim($_POST['answer_text'] ?? '');
    $chk = $pdo->prepare('SELECT submission_open FROM assignments WHERE id = ? LIMIT 1');
    $chk->execute([$aid]);
    $asg = $chk->fetch();
    if (!$asg || !$asg['submission_open']) {
        set_flash('danger', 'Submissions for this assignment are currently CLOSED by the teacher.');
    } elseif (!$ans && empty($_FILES['sub_file']['tmp_name'])) {
        set_flash('danger', 'Please enter an answer or attach a file.');
    } else {
        $fileRel = null;
        if (!empty($_FILES['sub_file']['tmp_name']) && $_FILES['sub_file']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['sub_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['pdf', 'docx', 'jpg', 'jpeg', 'png'], true)) {
                $fname = 'sub_' . $user['id'] . '_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['sub_file']['tmp_name'], ASSIGN_UPLOAD_DIR . '/' . $fname);
                $fileRel = 'uploads/assignments/' . $fname;
            }
        }
        $pdo->prepare('INSERT INTO assignment_submissions (assignment_id, student_id, answer_text, file_path) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE answer_text = VALUES(answer_text), file_path = COALESCE(VALUES(file_path), file_path)')
            ->execute([$aid, $user['id'], $ans, $fileRel]);
        set_flash('success', 'Assignment submitted successfully!');
    }
    header('Location: ' . url('student/classroom.php'));
    exit;
}

include __DIR__ . '/../includes/header.php';
?>
<div class="card" style="margin-bottom:20px;">
  <form method="POST" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
    <input type="hidden" name="action" value="join">
    <strong style="font-size:1.05rem;">🏫 Join a Classroom:</strong>
    <input type="text" name="join_code" class="form-control" style="max-width:240px;" placeholder="Enter Join Code (e.g. MEDHA12)" required>
    <button type="submit" class="btn btn-primary">Join Classroom</button>
  </form>
</div>

<div class="grid-2" style="margin-bottom:20px;">
  <div class="card">
    <h3 style="margin-bottom:14px;">📚 My Enrolled Classrooms</h3>
    <?php if (empty($classrooms)): ?>
      <p style="color:var(--text-muted);">You haven't joined any classrooms yet.</p>
    <?php else: ?>
      <div style="display:grid;gap:12px;">
        <?php foreach ($classrooms as $c): ?>
          <div onclick="window.location='?view=<?= $c['id'] ?>'" style="cursor:pointer;padding:14px;border:1px solid <?= $viewId === (int)$c['id'] ? 'var(--sky)' : 'var(--border)' ?>;border-radius:10px;display:flex;justify-content:space-between;align-items:center;gap:10px;">
            <div>
              <strong><?= e($c['name']) ?></strong>
              <div style="font-size:0.85rem;color:var(--text-muted);">
                <?= e($c['subject']) ?> · <?= e($c['class_level']) ?> · Teacher: <?= e($c['teacher_name']) ?>
              </div>
            </div>
            <a href="?view=<?= $c['id'] ?>" class="btn btn-outline btn-sm">Open</a>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h3 style="margin-bottom:14px;">🎥 Upcoming Online Classes (Zoom / Meet)</h3>
    <?php if (empty($onlineClasses)): ?>
      <p style="color:var(--text-muted);">No online classes scheduled.</p>
    <?php else: ?>
      <div style="display:grid;gap:12px;">
        <?php foreach ($onlineClasses as $oc): ?>
          <div style="padding:14px;border:1px solid var(--border);border-radius:10px;display:flex;justify-content:space-between;align-items:center;gap:10px;">
            <div>
              <strong><?= e($oc['topic']) ?></strong>
              <div style="font-size:0.82rem;color:var(--text-muted);">
                <?= e($oc['class_name']) ?> · <?= e($oc['platform']) ?> · <?= e($oc['scheduled_at']) ?>
              </div>
            </div>
            <a href="<?= e($oc['meeting_link']) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm">Join Link</a>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="card" style="margin-bottom:20px;">
  <h3 style="margin-bottom:14px;">📝 Classroom Assignments</h3>
  <?php if (empty($assignments)): ?>
    <p style="color:var(--text-muted);">No assignments posted yet.</p>
  <?php else: ?>
    <div style="display:grid;gap:14px;">
      <?php foreach ($assignments as $a): ?>
        <div style="padding:14px;border:1px solid var(--border);border-radius:10px;">
          <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
            <div>
              <strong><?= e($a['title']) ?></strong>
              <span style="font-size:0.8rem;color:var(--text-muted);"> · <?= e($a['class_name']) ?> <?= $a['due_date'] ? '· Due: ' . e($a['due_date']) : '' ?></span>
            </div>
            <span style="font-size:0.76rem;padding:2px 10px;border-radius:99px;background:<?= $a['submission_open'] ? 'rgba(16,185,129,0.15)' : 'rgba(239,68,68,0.15)' ?>;color:<?= $a['submission_open'] ? '#10b981' : '#ef4444' ?>;font-weight:700;">
              <?= $a['submission_open'] ? 'SUBMISSION OPEN' : 'SUBMISSION CLOSED' ?>
            </span>
          </div>
          <?php if ($a['instructions']): ?><p style="font-size:0.88rem;color:var(--text-muted);margin:6px 0;"><?= nl2br(e($a['instructions'])) ?></p><?php endif; ?>
          <?php if ($a['my_sub_id']): ?><div style="font-size:0.82rem;color:#10b981;font-weight:700;margin-bottom:6px;">✓ Submitted</div><?php endif; ?>
          <?php if ($a['submission_open']): ?>
            <form method="POST" enctype="multipart/form-data" style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap;">
              <input type="hidden" name="action" value="submit_assignment">
              <input type="hidden" name="assignment_id" value="<?= $a['id'] ?>">
              <input type="text" name="answer_text" class="form-control" style="flex:1;min-width:200px;" placeholder="Write your answer...">
              <input type="file" name="sub_file" class="form-control" style="max-width:220px;">
              <button type="submit" class="btn btn-primary btn-sm"><?= $a['my_sub_id'] ? 'Resubmit' : 'Submit' ?></button>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<div class="card">
  <h3 style="margin-bottom:14px;">📢 Classroom Announcements</h3>
  <?php if (empty($announcements)): ?>
    <p style="color:var(--text-muted);">No announcements yet.</p>
  <?php else: ?>
    <div style="display:grid;gap:12px;">
      <?php foreach ($announcements as $ann): ?>
        <div style="padding:14px;border:1px solid var(--border);border-radius:10px;">
          <div style="font-size:0.8rem;color:var(--sky);font-weight:700;"><?= e($ann['class_name']) ?> · <?= e($ann['created_at']) ?></div>
          <strong style="font-size:1.02rem;"><?= e($ann['title']) ?></strong>
          <p style="margin-top:4px;color:var(--text-muted);"><?= nl2br(e($ann['content'])) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
