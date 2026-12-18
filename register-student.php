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
    $eduLevel = trim($_POST['education_level'] ?? '');
    $classSem = trim($_POST['class_semester'] ?? '');

    if (!$fullName || !$email || !$password || !$eduLevel || !$classSem) {
        $error = 'Please fill in all required fields.';
    } elseif ($phone !== '' && !preg_match('/^\d{11}$/', $phone)) {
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
                $stmt = $pdo->prepare("INSERT INTO users (role, full_name, email, password_hash, phone) VALUES ('student', ?, ?, ?, ?)");
                $stmt->execute([$fullName, $email, password_hash($password, PASSWORD_DEFAULT), $phone ?: null]);
                $uid = (int)$pdo->lastInsertId();

                $stmt2 = $pdo->prepare('INSERT INTO student_profiles (user_id, education_level, class_semester) VALUES (?, ?, ?)');
                $stmt2->execute([$uid, $eduLevel, $classSem]);

                $pdo->commit();

                try {
                    add_notification($uid, 'Welcome to MEDHA!', 'Your Student account is ready. Explore your AI Study Planner & Digital Library.', 'success');
                } catch (Throwable $ignored) {
                    // Notification failure should not block registration
                }

                set_flash('success', 'Registration successful! Please log in.');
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
  <title>Student Registration — MEDHA</title>
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body style="padding:36px 16px;background:var(--bg);">
  <div class="card" style="max-width:560px;margin:0 auto;">
    <div style="margin-bottom:20px;">
      <a href="<?= url('index.php') ?>" style="font-size:0.88rem;">← Back to Home</a>
      <h2 style="font-size:1.6rem;font-weight:800;margin-top:8px;">🎓 Student Registration</h2>
      <p style="color:var(--text-muted);font-size:0.9rem;">Create your free MEDHA student account</p>
    </div>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="POST">
      <div class="form-group">
        <label class="form-label">Full Name *</label>
        <input type="text" name="full_name" class="form-control" required value="<?= e($_POST['full_name'] ?? '') ?>">
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Email *</label>
          <input type="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Phone (Optional)</label>
          <input type="text" name="phone" class="form-control" value="<?= e($_POST['phone'] ?? '') ?>">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Password * (min 6 chars)</label>
        <div style="position:relative;">
          <input type="password" id="reg_s_pass" name="password" class="form-control" required>
          <button type="button" onclick="togglePassword('reg_s_pass', this)" style="position:absolute;right:12px;top:10px;background:none;border:none;cursor:pointer;">👁️</button>
        </div>
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Education Level *</label>
          <select name="education_level" class="form-control" required>
            <option value="">Select Level</option>
            <option value="School (Class 6-10)">School (Class 6-10)</option>
            <option value="SSC">SSC</option>
            <option value="HSC / College">HSC / College</option>
            <option value="University / Undergraduate">University / Undergraduate</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Class / Semester *</label>
          <input type="text" name="class_semester" class="form-control" required placeholder="e.g. Class 10 / 3rd Semester" value="<?= e($_POST['class_semester'] ?? '') ?>">
        </div>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;padding:12px;">Create Student Account</button>
    </form>
    <p style="text-align:center;margin-top:16px;font-size:0.9rem;color:var(--text-muted);">
      Already have an account? <a href="<?= url('login.php') ?>">Login</a> ·
      Are you a teacher? <a href="<?= url('register-teacher.php') ?>">Register as Teacher</a>
    </p>
  </div>
  <script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
