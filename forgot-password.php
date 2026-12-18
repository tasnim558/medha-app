<?php
require_once __DIR__ . '/includes/auth.php';
$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $newPass = $_POST['new_password'] ?? '';
    if (!$email) {
        $err = 'Please enter your registered email.';
    } else {
        $stmt = getDB()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user) {
            $err = 'No account found with that email.';
        } elseif (!empty($newPass)) {
            if (strlen($newPass) < 6) {
                $err = 'Password must be at least 6 characters.';
            } else {
                $hash = password_hash($newPass, PASSWORD_DEFAULT);
                getDB()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $user['id']]);
                set_flash('success', 'Password updated! You can now log in.');
                header('Location: ' . url('login.php'));
                exit;
            }
        } else {
            $msg = 'Account verified. Enter your new password below to reset.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Forgot Password — MEDHA</title>
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body style="display:grid;place-items:center;min-height:100vh;padding:20px;">
  <div class="card" style="max-width:440px;width:100%;">
    <h2 style="margin-bottom:6px;">Reset Password</h2>
    <p style="color:var(--text-muted);font-size:0.9rem;margin-bottom:18px;">Enter your email to reset your MEDHA password.</p>
    <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
    <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
    <form method="POST">
      <div class="form-group">
        <label class="form-label">Email Address</label>
        <input type="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">New Password (min 6 chars)</label>
        <input type="password" name="new_password" class="form-control" placeholder="Leave blank first to verify email">
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;">Reset Password</button>
    </form>
    <div style="margin-top:16px;text-align:center;"><a href="<?= url('login.php') ?>">← Back to Login</a></div>
  </div>
</body>
</html>
