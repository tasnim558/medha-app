<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_teacher();
$pageTitle = t('teacher_profile');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->prepare('UPDATE teacher_profiles SET qualification=?, institution=?, current_study_status=?, teaching_subjects=?, teaching_classes=?, teaching_experience=? WHERE user_id=?')
        ->execute([
            trim($_POST['qualification'] ?? ''),
            trim($_POST['institution'] ?? ''),
            trim($_POST['current_study_status'] ?? ''),
            trim($_POST['teaching_subjects'] ?? ''),
            trim($_POST['teaching_classes'] ?? ''),
            trim($_POST['teaching_experience'] ?? ''),
            $user['id']
        ]);
    set_flash('success', 'Teacher profile updated!');
    header('Location: ' . url('teacher/profile.php'));
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM teacher_profiles WHERE user_id = ? LIMIT 1');
$stmt->execute([$user['id']]);
$profile = $stmt->fetch() ?: [];

include __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:700px;">
  <h3 style="margin-bottom:16px;">👨‍🏫 Teacher Profile</h3>
  <form method="POST">
    <div class="grid-2">
      <div class="form-group">
        <label class="form-label">Qualification</label>
        <input type="text" name="qualification" class="form-control" value="<?= e($profile['qualification'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Institution</label>
        <input type="text" name="institution" class="form-control" value="<?= e($profile['institution'] ?? '') ?>" required>
      </div>
    </div>
    <div class="grid-2">
      <div class="form-group">
        <label class="form-label">Current Study Status</label>
        <input type="text" name="current_study_status" class="form-control" value="<?= e($profile['current_study_status'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Teaching Experience</label>
        <input type="text" name="teaching_experience" class="form-control" value="<?= e($profile['teaching_experience'] ?? '') ?>" required>
      </div>
    </div>
    <div class="grid-2">
      <div class="form-group">
        <label class="form-label">Teaching Subjects</label>
        <input type="text" name="teaching_subjects" class="form-control" value="<?= e($profile['teaching_subjects'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Teaching Classes</label>
        <input type="text" name="teaching_classes" class="form-control" value="<?= e($profile['teaching_classes'] ?? '') ?>" required>
      </div>
    </div>
    <button type="submit" class="btn btn-primary">Update Profile</button>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
