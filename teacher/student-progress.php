<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_teacher();
$pageTitle = t('student_progress');
$pdo = getDB();

$stmt = $pdo->prepare('
    SELECT u.full_name, u.email, c.name AS class_name, ce.joined_at,
           (SELECT COUNT(*) FROM study_timeline st WHERE st.student_id = u.id AND st.status = \'completed\') AS completed_goals
    FROM classroom_enrollments ce
    JOIN classrooms c ON c.id = ce.classroom_id
    JOIN users u ON u.id = ce.student_id
    WHERE c.teacher_id = ?
    ORDER BY ce.joined_at DESC
');
$stmt->execute([$user['id']]);
$students = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <h3 style="margin-bottom:14px;">📈 Enrolled Students & Progress</h3>
  <?php if (empty($students)): ?>
    <p style="color:var(--text-muted);">No students have joined your classrooms yet.</p>
  <?php else: ?>
    <div style="overflow-x:auto;">
      <table style="width:100%;border-collapse:collapse;text-align:left;">
        <thead>
          <tr style="border-bottom:2px solid var(--border);">
            <th style="padding:10px;">Student Name</th>
            <th style="padding:10px;">Email</th>
            <th style="padding:10px;">Classroom</th>
            <th style="padding:10px;">Completed Goals</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($students as $s): ?>
            <tr style="border-bottom:1px solid var(--border);">
              <td style="padding:10px;font-weight:600;"><?= e($s['full_name']) ?></td>
              <td style="padding:10px;color:var(--text-muted);"><?= e($s['email']) ?></td>
              <td style="padding:10px;"><?= e($s['class_name']) ?></td>
              <td style="padding:10px;color:var(--sky);font-weight:700;"><?= (int)$s['completed_goals'] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
