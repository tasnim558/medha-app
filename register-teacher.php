<?php
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) redirect_to_dashboard();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $phone = preg_replace('/\D+/', '', $_POST['phone'] ?? '');
    if (strpos($phone, '880') === 0 && strlen($phone) === 13) {
        $phone = '0' . substr($phone, 3);
    }
    $qualification = trim($_POST['qualification'] ?? '');
    $institution = trim($_POST['institution'] ?? '');
    $studyStatus = trim($_POST['current_study_status'] ?? '');
    $subjects = trim($_POST['teaching_subjects'] ?? '');
    $classes = trim($_POST['teaching_classes'] ?? '');
    $experience = trim($_POST['teaching_experience'] ?? '');

    if (!$fullName || !$email || !$password || !$phone || !$qualification || !$institution || !$studyStatus || !$subjects || !$classes || !$experience) {
        $error = 'Please fill in all required teacher fields.';
    } elseif (!preg_match('/^\d{11}$/', $phone)) {
        $error = 'Phone number must be exactly 11 digits.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $pdo = getDB();
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("INSERT INTO users (role, full_name, email, password_hash, phone) VALUES ('teacher', ?, ?, ?, ?)");
                $stmt->execute([$fullName, $email, password_hash($password, PASSWORD_DEFAULT), $phone]);
                $uid = (int)$pdo->lastInsertId();

                $stmt2 = $pdo->prepare('INSERT INTO teacher_profiles (user_id, qualification, institution, current_study_status, teaching_subjects, teaching_classes, teaching_experience) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $stmt2->execute([$uid, $qualification, $institution, $studyStatus, $subjects, $classes, $experience]);

                $pdo->commit();

                try {
                    add_notification($uid, 'Welcome to MEDHA!', 'Your Teacher account is ready. Create a classroom or upload books to the Digital Library.', 'success');
                } catch (Throwable $ignored) {
                    // Notification failure should not block registration
                }

                set_flash('success', 'Teacher registration successful! Please log in.');
                header('Location: ' . url('login.php'));
                exit;
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'Registration failed: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Teacher Registration — MEDHA</title>
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body style="padding:36px 16px;background:var(--bg);">
  <div class="card" style="max-width:680px;margin:0 auto;">
    <div style="margin-bottom:20px;">
      <a href="<?= url('index.php') ?>" style="font-size:0.88rem;">← Back to Home</a>
      <h2 style="font-size:1.6rem;font-weight:800;margin-top:8px;">👨‍🏫 Teacher Registration</h2>
      <p style="color:var(--text-muted);font-size:0.9rem;">Join MEDHA as an educator (minimum SSC passed)</p>
    </div>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="POST">
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Full Name *</label>
          <input type="text" name="full_name" class="form-control" required value="<?= e($_POST['full_name'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Email *</label>
          <input type="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>">
        </div>
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Password * (min 6 chars)</label>
          <div style="position:relative;">
            <input type="password" id="reg_t_pass" name="password" class="form-control" required>
            <button type="button" onclick="togglePassword('reg_t_pass', this)" style="position:absolute;right:12px;top:10px;background:none;border:none;cursor:pointer;">👁️</button>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Phone Number *</label>
          <input type="text" name="phone" class="form-control" required value="<?= e($_POST['phone'] ?? '') ?>">
        </div>
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Educational Qualification (min SSC) *</label>
          <select name="qualification" class="form-control" required>
            <option value="">Select Qualification</option>
            <option value="SSC Passed">SSC Passed</option>
            <option value="HSC Passed">HSC Passed</option>
            <option value="Bachelor / Honours">Bachelor / Honours</option>
            <option value="Masters">Masters</option>
            <option value="PhD">PhD</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Institution *</label>
          <input type="text" name="institution" class="form-control" required placeholder="School / College / University" value="<?= e($_POST['institution'] ?? '') ?>">
        </div>
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Current Study Status *</label>
          <input type="text" name="current_study_status" class="form-control" required placeholder="e.g. Completed / BSc 3rd Year" value="<?= e($_POST['current_study_status'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Teaching Experience *</label>
          <input type="text" name="teaching_experience" class="form-control" required placeholder="e.g. 2 Years" value="<?= e($_POST['teaching_experience'] ?? '') ?>">
        </div>
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Teaching Subjects *</label>
          <input type="text" name="teaching_subjects" class="form-control" required placeholder="e.g. Physics, Math, ICT" value="<?= e($_POST['teaching_subjects'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Teaching Classes *</label>
          <input type="text" name="teaching_classes" class="form-control" required placeholder="e.g. Class 9-12" value="<?= e($_POST['teaching_classes'] ?? '') ?>">
        </div>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;padding:12px;">Create Teacher Account</button>
    </form>
    <p style="text-align:center;margin-top:16px;font-size:0.9rem;color:var(--text-muted);">
      Already have an account? <a href="<?= url('login.php') ?>">Login</a> ·
      Are you a student? <a href="<?= url('register-student.php') ?>">Register as Student</a>
    </p>
  </div>
  <script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
