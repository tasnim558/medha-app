<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$role = $user['role'] ?? 'student';

$studentMenu = [
    ['dashboard.php', '🏠', t('dashboard')],
    ['study-timeline.php', '📅', t('study_timeline')],
    ['study-routine.php', '⏰', t('study_routine')],
    ['ai-planner.php', '🧠', t('ai_planner')],
    ['learning-evaluation.php', '📊', t('learning_eval')],
    ['classroom.php', '🏫', t('my_classroom')],
    ['find-teacher.php', '👨‍🏫', t('find_teacher')],
    ['library.php', '📚', t('digital_library')],
    ['ai-assistant.php', '✨', t('ai_assistant')],
    ['notes.php', '📝', t('my_notes')],
    ['notifications.php', '🔔', t('notifications')],
    ['settings.php', '⚙️', t('settings')],
];

$teacherMenu = [
    ['dashboard.php', '🏠', t('dashboard')],
    ['profile.php', '👨‍🏫', t('teacher_profile')],
    ['classrooms.php', '🏫', t('my_classrooms')],
    ['tuition-posts.php', '🎓', t('tuition_posts')],
    ['announcements.php', '📢', t('announcements')],
    ['online-classes.php', '🎥', t('online_classes')],
    ['library-upload.php', '📚', t('library_upload')],
    ['ai-assistant.php', '✨', t('ai_assistant')],
    ['ai-question-paper.php', '📄', t('ai_question_paper')],
    ['ai-lesson-plan.php', '📋', t('ai_lesson_plan')],
    ['student-progress.php', '📈', t('student_progress')],
    ['notifications.php', '🔔', t('notifications')],
    ['settings.php', '⚙️', t('settings')],
];

$menu = $role === 'teacher' ? $teacherMenu : $studentMenu;
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-logo">M</div>
    <div class="brand-text">
      <h2>MEDHA</h2>
      <span><?= e(t('tagline')) ?></span>
    </div>
  </div>
  <nav class="sidebar-nav">
    <?php foreach ($menu as [$file, $icon, $label]): ?>
      <a href="<?= url($role . '/' . $file) ?>" class="nav-item <?= $currentPage === $file ? 'active' : '' ?>">
        <span><?= $icon ?></span>
        <span><?= e($label) ?></span>
        <?php if ($file === 'notifications.php' && $unreadCount > 0): ?>
          <span class="badge"><?= $unreadCount ?></span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
    <a href="<?= url('logout.php') ?>" class="nav-item" style="margin-top:16px;color:#fca5a5;">
      <span>🚪</span><span><?= e(t('logout')) ?></span>
    </a>
  </nav>
</aside>
