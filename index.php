<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/i18n.php';

if (is_logged_in()) {
    redirect_to_dashboard();
}
$lang = current_lang();
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MEDHA — <?= e(t('tagline')) ?></title>
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
  <style>
    .landing-nav { display:flex; justify-content:space-between; align-items:center; padding:18px 6%; background:var(--surface); border-bottom:1px solid var(--border); }
    .hero { display:grid; grid-template-columns:1.1fr 0.9fr; gap:40px; align-items:center; padding:60px 6%; background:linear-gradient(135deg, rgba(109,40,217,0.06), rgba(14,165,233,0.08)); }
    .hero h1 { font-size:2.9rem; font-weight:900; line-height:1.15; margin-bottom:16px; color:var(--text); }
    .hero p { font-size:1.1rem; color:var(--text-muted); margin-bottom:28px; max-width:560px; }
    .features { padding:60px 6%; }
    @media (max-width:900px) { .hero { grid-template-columns:1fr; text-align:center; } .hero p { margin:0 auto 24px; } }
  </style>
</head>
<body>
  <nav class="landing-nav">
    <div style="display:flex;align-items:center;gap:12px;">
      <div class="brand-logo">M</div>
      <div>
        <strong style="font-size:1.2rem;">MEDHA</strong>
        <div style="font-size:0.75rem;color:var(--text-muted);"><?= e(t('tagline')) ?></div>
      </div>
    </div>
    <div style="display:flex;gap:10px;align-items:center;">
      <a href="?lang=<?= $lang === 'en' ? 'bn' : 'en' ?>" class="btn btn-outline btn-sm"><?= $lang === 'en' ? 'বাংলা' : 'EN' ?></a>
      <button onclick="toggleTheme()" class="btn btn-outline btn-sm">🌓</button>
      <a href="<?= url('login.php') ?>" class="btn btn-outline"><?= e(t('login')) ?></a>
      <a href="<?= url('register-student.php') ?>" class="btn btn-primary"><?= e(t('register')) ?></a>
    </div>
  </nav>

  <section class="hero">
    <div>
      <span style="display:inline-block;padding:6px 14px;border-radius:99px;background:rgba(109,40,217,0.12);color:var(--purple);font-weight:700;font-size:0.85rem;margin-bottom:14px;">
        ✨ AI-Powered Education Platform
      </span>
      <h1>Learn Smarter.<br><span style="background:linear-gradient(135deg,var(--purple),var(--sky));-webkit-background-clip:text;-webkit-text-fill-color:transparent;">Grow Better.</span></h1>
      <p>
        MEDHA brings together Students and Teachers with an AI Study Planner, Digital Library with interactive PDF Reader + AI Assistant, Classrooms, and Smart Evaluations.
      </p>
      <div style="display:flex;gap:12px;flex-wrap:wrap;">
        <a href="<?= url('register-student.php') ?>" class="btn btn-primary">🎓 Join as Student</a>
        <a href="<?= url('register-teacher.php') ?>" class="btn btn-outline">👨‍🏫 Join as Teacher</a>
        <a href="<?= url('login.php') ?>" class="btn btn-outline">🔑 <?= e(t('login')) ?></a>
      </div>
    </div>
    <div style="text-align:center;">
      <img src="<?= url('assets/images/hero-education.svg') ?>" alt="MEDHA AI Education" style="max-width:100%;height:auto;border-radius:18px;">
    </div>
  </section>

  <section class="features">
    <div class="grid-3">
      <div class="card">
        <h3>✨ Context-Aware Gemini AI</h3>
        <p style="color:var(--text-muted);margin-top:8px;">Global AI Assistant, PDF summarization, AI Study Planner, Routine, Question Paper & Lesson Plan generators.</p>
      </div>
      <div class="card">
        <h3>📚 Visual Digital Library</h3>
        <p style="color:var(--text-muted);margin-top:8px;">Teachers upload PDF books with custom cover images. Students browse, filter, and read with an AI tutor beside the PDF.</p>
      </div>
      <div class="card">
        <h3>🏫 Smart Classrooms</h3>
        <p style="color:var(--text-muted);margin-top:8px;">Join with class codes, receive announcements, attend Zoom/Google Meet online classes, and track learning progress.</p>
      </div>
    </div>
  </section>
  <script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
