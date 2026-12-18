<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect_to_dashboard();
}

$error = '';
$selectedRole = $_POST['role_hint'] ?? 'student';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = !empty($_POST['remember']);

    if (!$email || !$password) {
        $error = 'Please enter both email and password.';
    } else {
        $stmt = getDB()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['lang'] = $user['preferred_lang'] ?? 'en';
            $_SESSION['theme'] = $user['preferred_theme'] ?? 'light';
            $_SESSION['just_logged_in'] = true;

            if ($remember) {
                $token = bin2hex(random_bytes(32));
                getDB()->prepare('UPDATE users SET remember_token = ? WHERE id = ?')->execute([$token, $user['id']]);
                setcookie('medha_remember', $token, time() + (86400 * 30), '/', '', false, true);
            }

            redirect_to_dashboard($user['role']);
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>LOGIN — MEDHA</title>
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
  <style>
    body.login-page {
      min-height: 100vh;
      margin: 0;
      background: radial-gradient(circle at 50% 20%, #0f172a 0%, #050814 100%);
      display: grid;
      place-items: center;
      padding: 20px;
      color: #f8fafc;
      overflow: hidden;
    }
    #starfield-canvas {
      position: fixed;
      inset: 0;
      width: 100%;
      height: 100%;
      z-index: 0;
      pointer-events: none;
    }
    .login-card {
      position: relative;
      z-index: 1;
      width: 100%;
      max-width: 410px;
      background: rgba(20, 26, 40, 0.88);
      backdrop-filter: blur(16px);
      border: 1px solid rgba(56, 189, 248, 0.22);
      border-radius: 24px;
      padding: 36px 32px;
      box-shadow: 0 20px 60px rgba(0, 0, 0, 0.65), inset 0 1px 1px rgba(255, 255, 255, 0.08);
      transition: all 0.3s ease;
    }
    .login-card:hover {
      border-color: rgba(56, 189, 248, 0.45);
      box-shadow: 0 24px 70px rgba(14, 165, 233, 0.18), inset 0 1px 1px rgba(255, 255, 255, 0.12);
    }
    .login-title {
      text-align: center;
      font-size: 1.7rem;
      font-weight: 800;
      letter-spacing: 3px;
      color: #fff;
      margin-bottom: 18px;
    }
    .role-switch {
      display: flex;
      background: rgba(15, 23, 42, 0.85);
      border: 1px solid rgba(255, 255, 255, 0.08);
      border-radius: 999px;
      padding: 4px;
      margin-bottom: 22px;
    }
    .role-btn {
      flex: 1;
      border: none;
      background: transparent;
      color: #94a3b8;
      padding: 8px 12px;
      border-radius: 999px;
      font-weight: 600;
      font-size: 0.85rem;
      cursor: pointer;
      transition: all 0.25s ease;
    }
    .role-btn.active {
      background: linear-gradient(135deg, #0ea5e9, #6d28d9);
      color: #fff;
      box-shadow: 0 4px 14px rgba(14, 165, 233, 0.35);
    }
    .pill-input-wrap {
      position: relative;
      margin-bottom: 16px;
    }
    .pill-input {
      width: 100%;
      padding: 13px 20px;
      border-radius: 999px;
      border: 1px solid rgba(148, 163, 184, 0.22);
      background: rgba(15, 23, 42, 0.75);
      color: #f8fafc;
      font-size: 0.95rem;
      outline: none;
      transition: all 0.25s ease;
    }
    .pill-input:focus {
      border-color: #38bdf8;
      box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.2);
    }
    .pill-toggle-btn {
      position: absolute;
      right: 16px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      color: #94a3b8;
      cursor: pointer;
      font-size: 1rem;
    }
    .signin-pill-btn {
      width: 100%;
      padding: 13px;
      border-radius: 999px;
      border: none;
      background: linear-gradient(135deg, #06b6d4, #0ea5e9);
      color: #04121d;
      font-weight: 800;
      font-size: 1rem;
      cursor: pointer;
      box-shadow: 0 8px 24px rgba(6, 182, 212, 0.38);
      transition: all 0.25s ease;
      margin-top: 6px;
    }
    .signin-pill-btn:hover {
      transform: translateY(-1px);
      box-shadow: 0 10px 30px rgba(6, 182, 212, 0.55);
    }
    .signin-pill-btn:active { transform: scale(0.97); }
    .login-footer {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-top: 20px;
      font-size: 0.88rem;
    }
    .login-footer a.forgot { color: #94a3b8; }
    .login-footer a.signup { color: #ec4899; font-weight: 700; }
  </style>
</head>
<body class="login-page">
  <canvas id="starfield-canvas"></canvas>

  <div class="login-card">
    <div style="text-align:center;margin-bottom:8px;">
      <a href="<?= url('index.php') ?>" style="font-size:0.8rem;color:#64748b;">← MEDHA Home</a>
    </div>
    <div class="login-title">LOGIN</div>

    <div class="role-switch">
      <button type="button" class="role-btn <?= $selectedRole === 'student' ? 'active' : '' ?>" onclick="setRole('student', this)">🎓 Student</button>
      <button type="button" class="role-btn <?= $selectedRole === 'teacher' ? 'active' : '' ?>" onclick="setRole('teacher', this)">👨‍🏫 Teacher</button>
    </div>

    <?php if ($flash = get_flash()): ?>
      <div class="alert alert-<?= e($flash['type']) ?>" style="font-size:0.85rem;"><?= e($flash['message']) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-danger" style="font-size:0.85rem;"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" onsubmit="const b=document.getElementById('signin_btn'); b.textContent='Signing in...'; b.disabled=true;">
      <input type="hidden" name="role_hint" id="role_hint" value="<?= e($selectedRole) ?>">
      <div class="pill-input-wrap">
        <input type="email" name="email" class="pill-input" required placeholder="Email Address" value="<?= e($_POST['email'] ?? '') ?>">
      </div>
      <div class="pill-input-wrap">
        <input type="password" id="login_pass" name="password" class="pill-input" required placeholder="Password" style="padding-right:44px;">
        <button type="button" class="pill-toggle-btn" onclick="togglePassword('login_pass', this)">👁️</button>
      </div>
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:14px;font-size:0.84rem;color:#94a3b8;padding-left:6px;">
        <input type="checkbox" name="remember" id="rem_chk">
        <label for="rem_chk" style="cursor:pointer;">Remember me</label>
      </div>
      <button type="submit" id="signin_btn" class="signin-pill-btn">Sign In</button>
    </form>

    <div class="login-footer">
      <a href="<?= url('forgot-password.php') ?>" class="forgot">Forgot Password</a>
      <a href="<?= url('register-student.php') ?>" id="signup_link" class="signup">Sign up</a>
    </div>
  </div>

  <script src="<?= url('assets/js/app.js') ?>"></script>
  <script>
    function setRole(role, btn) {
      document.getElementById('role_hint').value = role;
      document.querySelectorAll('.role-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      document.getElementById('signup_link').href = role === 'teacher' ? '<?= url('register-teacher.php') ?>' : '<?= url('register-student.php') ?>';
    }

    // Starfield & Nebula Canvas
    (function() {
      const c = document.getElementById('starfield-canvas');
      if (!c) return;
      const ctx = c.getContext('2d');
      let stars = [];
      function resize() {
        c.width = window.innerWidth;
        c.height = window.innerHeight;
        stars = Array.from({ length: 90 }, () => ({
          x: Math.random() * c.width,
          y: Math.random() * c.height,
          r: Math.random() * 1.5 + 0.4,
          vx: (Math.random() - 0.5) * 0.18,
          vy: (Math.random() - 0.5) * 0.18,
          a: Math.random()
        }));
      }
      resize();
      window.addEventListener('resize', resize);
      function draw() {
        ctx.clearRect(0, 0, c.width, c.height);
        for (const s of stars) {
          s.x = (s.x + s.vx + c.width) % c.width;
          s.y = (s.y + s.vy + c.height) % c.height;
          s.a += 0.02;
          const alpha = 0.25 + (Math.sin(s.a) + 1) * 0.35;
          ctx.beginPath();
          ctx.arc(s.x, s.y, s.r, 0, Math.PI * 2);
          ctx.fillStyle = `rgba(186, 230, 253, ${alpha.toFixed(2)})`;
          ctx.fill();
        }
        requestAnimationFrame(draw);
      }
      draw();
    })();
  </script>
</body>
</html>
