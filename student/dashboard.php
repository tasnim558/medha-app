<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_student();
$pageTitle = t('dashboard');
$pdo = getDB();

$justLoggedIn = !empty($_SESSION['just_logged_in']);
unset($_SESSION['just_logged_in']);

// Stats
$stmt = $pdo->prepare('SELECT COUNT(*) FROM classroom_enrollments WHERE student_id = ?');
$stmt->execute([$user['id']]);
$classCount = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM study_timeline WHERE student_id = ? AND status != "completed"');
$stmt->execute([$user['id']]);
$pendingTasks = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM notes WHERE student_id = ?');
$stmt->execute([$user['id']]);
$notesCount = (int)$stmt->fetchColumn();

$booksCount = (int)$pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();

include __DIR__ . '/../includes/header.php';
?>

<?php if ($justLoggedIn): ?>
<div id="login-welcome-overlay" style="position:fixed;inset:0;z-index:9999;background:linear-gradient(135deg,var(--navy),var(--purple),var(--sky));display:flex;flex-direction:column;align-items:center;justify-content:center;color:#fff;text-align:center;transition:opacity 0.6s ease;">
  <div style="font-size:3rem;margin-bottom:12px;animation:fadeSlideUp 0.5s ease;">🎓</div>
  <h1 style="font-size:2.1rem;font-weight:900;animation:fadeSlideUp 0.6s ease;">Welcome back, <?= e($user['full_name']) ?>!</h1>
  <p style="opacity:0.9;margin-top:8px;animation:fadeSlideUp 0.7s ease;">Loading your Student Dashboard...</p>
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
      <span class="live-pulse-dot"></span> Live Learning Workspace
    </div>
    <h1 style="font-size:1.7rem;font-weight:800;margin-bottom:6px;">
      👋 <?= e(t('welcome_back')) ?>, <?= e($user['full_name']) ?>!
    </h1>
    <p style="opacity:0.9;">Ready to learn smarter today? Check your study timeline, classrooms, or ask MEDHA AI.</p>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <a href="<?= url('student/ai-assistant.php') ?>" class="btn" style="background:#fff;color:var(--navy);">✨ Ask AI</a>
    <a href="<?= url('student/library.php') ?>" class="btn" style="background:rgba(255,255,255,0.18);color:#fff;">📚 Library</a>
  </div>
</div>

<div class="grid-4" style="margin-bottom:24px;">
  <div class="stat-card">
    <div class="stat-icon">🏫</div>
    <div class="stat-info"><h3><?= $classCount ?></h3><p>Enrolled Classrooms</p></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon">📅</div>
    <div class="stat-info"><h3><?= $pendingTasks ?></h3><p>Pending Study Goals</p></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon">📚</div>
    <div class="stat-info"><h3><?= $booksCount ?></h3><p>Digital Library Books</p></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon">📝</div>
    <div class="stat-info"><h3><?= $notesCount ?></h3><p>My Notes</p></div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <h3 style="margin-bottom:14px;">📊 Weekly Study Activity</h3>
    <canvas id="studyChart" height="170"></canvas>
  </div>
  <div class="card">
    <h3 style="margin-bottom:14px;">🚀 Quick Actions</h3>
    <div style="display:grid;gap:10px;">
      <a href="<?= url('student/ai-planner.php') ?>" class="btn btn-outline" style="justify-content:flex-start;">🧠 Generate AI Study Plan</a>
      <a href="<?= url('student/study-routine.php') ?>" class="btn btn-outline" style="justify-content:flex-start;">⏰ Build Study Routine</a>
      <a href="<?= url('student/learning-evaluation.php') ?>" class="btn btn-outline" style="justify-content:flex-start;">📊 Take AI Learning Evaluation</a>
      <a href="<?= url('student/classroom.php') ?>" class="btn btn-outline" style="justify-content:flex-start;">🏫 Join a Classroom with Code</a>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const ctx = document.getElementById('studyChart');
  if (ctx && window.Chart) {
    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: ['Sat', 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri'],
        datasets: [{
          label: 'Study Hours',
          data: [2.5, 3, 2, 4, 3.5, 3, 4.5],
          backgroundColor: 'rgba(109, 40, 217, 0.75)',
          borderRadius: 8
        }]
      },
      options: { responsive: true, plugins: { legend: { display: false } } }
    });
  }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
