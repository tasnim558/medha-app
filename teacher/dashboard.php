<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/i18n.php';

$user = require_teacher();
$pageTitle = t('dashboard');
$pdo = getDB();

$justLoggedIn = !empty($_SESSION['just_logged_in']);
unset($_SESSION['just_logged_in']);

$stmt = $pdo->prepare('SELECT COUNT(*) FROM classrooms WHERE teacher_id = ?');
$stmt->execute([$user['id']]);
$classCount = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM books WHERE teacher_id = ?');
$stmt->execute([$user['id']]);
$bookCount = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(DISTINCT ce.student_id) FROM classroom_enrollments ce JOIN classrooms c ON c.id = ce.classroom_id WHERE c.teacher_id = ?');
$stmt->execute([$user['id']]);
$studentCount = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM online_classes WHERE teacher_id = ?');
$stmt->execute([$user['id']]);
$onlineCount = (int)$stmt->fetchColumn();

include __DIR__ . '/../includes/header.php';
?>

<?php if ($justLoggedIn): ?>
<div id="login-welcome-overlay" style="position:fixed;inset:0;z-index:9999;background:linear-gradient(135deg,var(--navy),var(--purple),var(--sky));display:flex;flex-direction:column;align-items:center;justify-content:center;color:#fff;text-align:center;transition:opacity 0.6s ease;">
  <div style="font-size:3rem;margin-bottom:12px;animation:fadeSlideUp 0.5s ease;">👨‍🏫</div>
  <h1 style="font-size:2.1rem;font-weight:900;animation:fadeSlideUp 0.6s ease;">Welcome back, <?= e($user['full_name']) ?>!</h1>
  <p style="opacity:0.9;margin-top:8px;animation:fadeSlideUp 0.7s ease;">Loading your Teacher Dashboard...</p>
</div>
<script>
  document.addEventListener('DOMContentLoaded', () => {
    if (window.MedhaSparkles) {
      MedhaSparkles.burst(window.innerWidth / 2, window.innerHeight / 2, 56);
    }
    setTimeout(() => {
      const ov = document.getElementById('login-welcome-overlay');
      if (ov) { ov.style.opacity = '0'; setTimeout(() => ov.remove(), 600); }
      if (window.MedhaSparkles) {
        MedhaSparkles.burst(window.innerWidth * 0.55, 160, 28);
      }
    }, 1100);
  });
</script>
<?php endif; ?>
<div class="welcome-banner" style="position:relative;overflow:hidden;<?= $justLoggedIn ? 'animation: fadeSlideUp 0.7s ease, medhaGradientShift 8s ease infinite;' : '' ?>">
  <svg viewBox="0 0 1200 120" preserveAspectRatio="none" style="position:absolute;bottom:0;left:0;width:100%;height:42px;opacity:0.18;pointer-events:none;">
    <path d="M0,60 C300,120 900,0 1200,60 L1200,120 L0,120 Z" fill="#ffffff">
      <animate attributeName="d" dur="7s" repeatCount="indefinite" values="M0,60 C300,120 900,0 1200,60 L1200,120 L0,120 Z; M0,40 C350,0 850,120 1200,40 L1200,120 L0,120 Z; M0,60 C300,120 900,0 1200,60 L1200,120 L0,120 Z"/>
    </path>
  </svg>
  <div>
    <div style="font-size:0.78rem;font-weight:700;letter-spacing:1px;text-transform:uppercase;opacity:0.9;margin-bottom:6px;">
      <span class="live-pulse-dot"></span> Live Teaching Workspace
    </div>
    <h1 style="font-size:1.7rem;font-weight:800;margin-bottom:6px;">
      👋 <?= e(t('welcome_back')) ?>, <?= e($user['full_name']) ?>!
    </h1>
    <p style="opacity:0.9;">Manage your classrooms, upload books to the Digital Library, and generate AI lesson plans & question papers.</p>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <a href="<?= url('teacher/library-upload.php') ?>" class="btn" style="background:#fff;color:var(--navy);">📚 Upload Book</a>
    <a href="<?= url('teacher/ai-question-paper.php') ?>" class="btn" style="background:rgba(255,255,255,0.18);color:#fff;">📄 AI Question Paper</a>
  </div>
</div>

<div class="grid-4" style="margin-bottom:24px;">
  <div class="stat-card"><div class="stat-icon">🏫</div><div class="stat-info"><h3><?= $classCount ?></h3><p>My Classrooms</p></div></div>
  <div class="stat-card"><div class="stat-icon">🎓</div><div class="stat-info"><h3><?= $studentCount ?></h3><p>Enrolled Students</p></div></div>
  <div class="stat-card"><div class="stat-icon">📚</div><div class="stat-info"><h3><?= $bookCount ?></h3><p>Uploaded Books</p></div></div>
  <div class="stat-card"><div class="stat-icon">🎥</div><div class="stat-info"><h3><?= $onlineCount ?></h3><p>Online Classes</p></div></div>
</div>

<div class="grid-2">
  <div class="card">
    <h3 style="margin-bottom:14px;">🚀 Teacher Quick Actions</h3>
    <div style="display:grid;gap:10px;">
      <a href="<?= url('teacher/classrooms.php') ?>" class="btn btn-outline" style="justify-content:flex-start;">🏫 Create Classroom & Get Join Code</a>
      <a href="<?= url('teacher/announcements.php') ?>" class="btn btn-outline" style="justify-content:flex-start;">📢 Publish Classroom Announcement</a>
      <a href="<?= url('teacher/online-classes.php') ?>" class="btn btn-outline" style="justify-content:flex-start;">🎥 Schedule Zoom / Google Meet Class</a>
      <a href="<?= url('teacher/ai-lesson-plan.php') ?>" class="btn btn-outline" style="justify-content:flex-start;">📋 Generate AI Lesson Plan</a>
    </div>
  </div>
  <div class="card" style="display:flex;align-items:center;justify-content:center;text-align:center;">
    <div>
      <img src="<?= url('assets/images/hero-education.svg') ?>" alt="Teaching" style="max-width:240px;margin-bottom:10px;">
      <p style="color:var(--text-muted);font-size:0.9rem;">Empowering educators with Google Gemini AI.</p>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
