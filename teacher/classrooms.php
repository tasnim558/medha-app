<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_teacher();
$pageTitle = t('my_classrooms');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $level = trim($_POST['class_level'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        if ($name && $subject && $level) {
            $code = 'MED' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
            $pdo->prepare('INSERT INTO classrooms (teacher_id, name, subject, class_level, description, join_code) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$user['id'], $name, $subject, $level, $desc, $code]);
            set_flash('success', "Classroom created! Share Join Code: {$code}");
        }
    } elseif ($action === 'remove_student' && !empty($_POST['enroll_id'])) {
        $pdo->prepare('DELETE ce FROM classroom_enrollments ce JOIN classrooms c ON c.id = ce.classroom_id WHERE ce.id = ? AND c.teacher_id = ?')
            ->execute([(int)$_POST['enroll_id'], $user['id']]);
        set_flash('success', 'Student removed from classroom.');
    } elseif ($action === 'create_assignment') {
        $cid = (int)($_POST['classroom_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $inst = trim($_POST['instructions'] ?? '');
        $due = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
        if ($cid && $title) {
            $pdo->prepare('INSERT INTO assignments (classroom_id, teacher_id, title, instructions, due_date, submission_open) VALUES (?, ?, ?, ?, ?, 1)')
                ->execute([$cid, $user['id'], $title, $inst, $due]);
            set_flash('success', 'Assignment created with Submission Access OPEN.');
        }
    } elseif ($action === 'toggle_assignment' && !empty($_POST['assign_id'])) {
        $pdo->prepare('UPDATE assignments SET submission_open = NOT submission_open WHERE id = ? AND teacher_id = ?')
            ->execute([(int)$_POST['assign_id'], $user['id']]);
        set_flash('success', 'Assignment submission access toggled.');
    } elseif ($action === 'delete_assignment' && !empty($_POST['assign_id'])) {
        $pdo->prepare('DELETE FROM assignments WHERE id = ? AND teacher_id = ?')
            ->execute([(int)$_POST['assign_id'], $user['id']]);
        set_flash('success', 'Assignment deleted.');
    }
    header('Location: ' . url('teacher/classrooms.php' . (!empty($_GET['view']) ? '?view=' . (int)$_GET['view'] : '')));
    exit;
}

$stmt = $pdo->prepare('
    SELECT c.*, (SELECT COUNT(*) FROM classroom_enrollments ce WHERE ce.classroom_id = c.id) AS student_count
    FROM classrooms c WHERE c.teacher_id = ? ORDER BY c.created_at DESC
');
$stmt->execute([$user['id']]);
$classrooms = $stmt->fetchAll();

$viewId = (int)($_GET['view'] ?? ($classrooms[0]['id'] ?? 0));
$joinedStudents = [];
$assignments = [];
if ($viewId) {
    $st = $pdo->prepare('
        SELECT ce.id AS enroll_id, ce.joined_at, u.full_name, u.email, sp.education_level, sp.class_semester
        FROM classroom_enrollments ce
        JOIN users u ON u.id = ce.student_id
        LEFT JOIN student_profiles sp ON sp.user_id = u.id
        WHERE ce.classroom_id = ? ORDER BY ce.joined_at DESC
    ');
    $st->execute([$viewId]);
    $joinedStudents = $st->fetchAll();

    $as = $pdo->prepare('SELECT a.*, (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id) AS sub_count FROM assignments a WHERE a.classroom_id = ? AND a.teacher_id = ? ORDER BY a.created_at DESC');
    $as->execute([$viewId, $user['id']]);
    $assignments = $as->fetchAll();
}

include __DIR__ . '/../includes/header.php';
?>
<div class="grid-2" style="margin-bottom:20px;">
  <div class="card">
    <h3 style="margin-bottom:14px;">🏫 Create New Classroom</h3>
    <form method="POST">
      <input type="hidden" name="action" value="create">
      <div class="form-group"><label class="form-label">Classroom Name *</label><input type="text" name="name" class="form-control" required placeholder="e.g. HSC Physics Batch 2026"></div>
      <div class="grid-2">
        <div class="form-group"><label class="form-label">Subject *</label><input type="text" name="subject" class="form-control" required placeholder="Physics"></div>
        <div class="form-group"><label class="form-label">Class / Level *</label><input type="text" name="class_level" class="form-control" required placeholder="HSC / Class 12"></div>
      </div>
      <div class="form-group"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
      <button type="submit" class="btn btn-primary">Create Classroom</button>
    </form>
  </div>

  <div class="card">
    <h3 style="margin-bottom:14px;">📋 Your Classrooms</h3>
    <?php if (empty($classrooms)): ?>
      <p style="color:var(--text-muted);">No classrooms created yet.</p>
    <?php else: ?>
      <div style="display:grid;gap:10px;">
        <?php foreach ($classrooms as $c): ?>
          <div onclick="window.location='?view=<?= $c['id'] ?>'" style="cursor:pointer;padding:12px;border:1px solid <?= $viewId === (int)$c['id'] ? 'var(--sky)' : 'var(--border)' ?>;border-radius:10px;display:flex;justify-content:space-between;align-items:center;gap:10px;">
            <div>
              <strong><?= e($c['name']) ?></strong>
              <div style="font-size:0.82rem;color:var(--text-muted);"><?= e($c['subject']) ?> · <?= (int)$c['student_count'] ?> Students · Code: <strong><?= e($c['join_code']) ?></strong></div>
            </div>
            <div style="display:flex;gap:6px;">
              <button type="button" onclick="event.stopPropagation(); navigator.clipboard.writeText('<?= e($c['join_code']) ?>'); this.textContent='Copied!'; setTimeout(()=>this.textContent='Copy Code', 1500);" class="btn btn-outline btn-sm">Copy Code</button>
              <a href="?view=<?= $c['id'] ?>" onclick="event.stopPropagation();" class="btn btn-outline btn-sm">Open</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php if ($viewId): ?>
<div class="card" style="margin-bottom:20px;">
  <h3 style="margin-bottom:14px;">🎓 Joined Students List</h3>
  <?php if (empty($joinedStudents)): ?>
    <p style="color:var(--text-muted);">No students have joined this classroom yet.</p>
  <?php else: ?>
    <div style="overflow-x:auto;">
      <table style="width:100%;border-collapse:collapse;text-align:left;">
        <thead><tr style="border-bottom:2px solid var(--border);"><th style="padding:8px;">#</th><th style="padding:8px;">Name</th><th style="padding:8px;">Email</th><th style="padding:8px;">Level / Class</th><th style="padding:8px;">Joined</th><th style="padding:8px;">Action</th></tr></thead>
        <tbody>
          <?php foreach ($joinedStudents as $idx => $st): ?>
            <tr style="border-bottom:1px solid var(--border);">
              <td style="padding:8px;">#<?= $idx + 1 ?></td>
              <td style="padding:8px;font-weight:600;"><?= e($st['full_name']) ?></td>
              <td style="padding:8px;color:var(--text-muted);"><?= e($st['email']) ?></td>
              <td style="padding:8px;"><?= e($st['education_level'] . ' / ' . $st['class_semester']) ?></td>
              <td style="padding:8px;font-size:0.82rem;"><?= e($st['joined_at']) ?></td>
              <td style="padding:8px;">
                <form method="POST" onsubmit="return confirm('Remove student?');"><input type="hidden" name="action" value="remove_student"><input type="hidden" name="enroll_id" value="<?= $st['enroll_id'] ?>"><button class="btn btn-danger btn-sm">Remove</button></form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="grid-2">
  <div class="card">
    <h3 style="margin-bottom:14px;">📝 Create Assignment</h3>
    <form method="POST">
      <input type="hidden" name="action" value="create_assignment">
      <input type="hidden" name="classroom_id" value="<?= $viewId ?>">
      <div class="form-group"><label class="form-label">Title *</label><input type="text" name="title" class="form-control" required></div>
      <div class="form-group"><label class="form-label">Instructions</label><textarea name="instructions" class="form-control" rows="2"></textarea></div>
      <div class="form-group"><label class="form-label">Due Date (Optional)</label><input type="date" name="due_date" class="form-control"></div>
      <button type="submit" class="btn btn-primary">Create Assignment</button>
    </form>
  </div>

  <div class="card">
    <h3 style="margin-bottom:14px;">🔒 Assignments & Submission Access Control</h3>
    <?php if (empty($assignments)): ?>
      <p style="color:var(--text-muted);">No assignments yet.</p>
    <?php else: ?>
      <div style="display:grid;gap:10px;">
        <?php foreach ($assignments as $a): ?>
          <div style="padding:12px;border:1px solid var(--border);border-radius:10px;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <strong><?= e($a['title']) ?></strong>
              <span style="font-size:0.78rem;padding:2px 8px;border-radius:99px;background:<?= $a['submission_open'] ? 'rgba(16,185,129,0.15)' : 'rgba(239,68,68,0.15)' ?>;color:<?= $a['submission_open'] ? '#10b981' : '#ef4444' ?>;font-weight:700;">
                <?= $a['submission_open'] ? 'OPEN' : 'CLOSED' ?>
              </span>
            </div>
            <div style="font-size:0.82rem;color:var(--text-muted);margin:4px 0;">Submissions: <?= (int)$a['sub_count'] ?> <?= $a['due_date'] ? '· Due: ' . e($a['due_date']) : '' ?></div>
            <div style="display:flex;gap:8px;margin-top:8px;">
              <form method="POST"><input type="hidden" name="action" value="toggle_assignment"><input type="hidden" name="assign_id" value="<?= $a['id'] ?>"><button class="btn btn-outline btn-sm"><?= $a['submission_open'] ? 'Close Access' : 'Open Access' ?></button></form>
              <form method="POST" onsubmit="return confirm('Delete assignment?');"><input type="hidden" name="action" value="delete_assignment"><input type="hidden" name="assign_id" value="<?= $a['id'] ?>"><button class="btn btn-danger btn-sm">Delete</button></form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
