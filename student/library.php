<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_student();
$pageTitle = t('digital_library');
$pdo = getDB();

$q = trim($_GET['q'] ?? '');
$subject = trim($_GET['subject'] ?? '');
$classLevel = trim($_GET['class_level'] ?? '');

$sql = 'SELECT b.*, u.full_name AS teacher_name FROM books b JOIN users u ON u.id = b.teacher_id WHERE 1=1';
$params = [];
if ($q !== '') {
    $sql .= ' AND (b.title LIKE ? OR b.author LIKE ? OR b.subject LIKE ?)';
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
}
if ($subject !== '') {
    $sql .= ' AND b.subject = ?';
    $params[] = $subject;
}
if ($classLevel !== '') {
    $sql .= ' AND b.class_level = ?';
    $params[] = $classLevel;
}
$sql .= ' ORDER BY b.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$subjects = $pdo->query('SELECT DISTINCT subject FROM books ORDER BY subject')->fetchAll(PDO::FETCH_COLUMN);
$classes = $pdo->query('SELECT DISTINCT class_level FROM books ORDER BY class_level')->fetchAll(PDO::FETCH_COLUMN);

include __DIR__ . '/../includes/header.php';
?>
<div class="card" style="margin-bottom:22px;">
  <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
    <input type="text" name="q" class="form-control" style="flex:1;min-width:200px;" placeholder="Search books by title, author, or subject..." value="<?= e($q) ?>">
    <select name="subject" class="form-control" style="max-width:180px;">
      <option value="">All Subjects</option>
      <?php foreach ($subjects as $s): ?>
        <option value="<?= e($s) ?>" <?= $subject === $s ? 'selected' : '' ?>><?= e($s) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="class_level" class="form-control" style="max-width:180px;">
      <option value="">All Classes</option>
      <?php foreach ($classes as $c): ?>
        <option value="<?= e($c) ?>" <?= $classLevel === $c ? 'selected' : '' ?>><?= e($c) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary"><?= e(t('search')) ?></button>
    <a href="<?= url('student/library.php') ?>" class="btn btn-outline">Reset</a>
  </form>
</div>

<?php if (empty($books)): ?>
  <div class="card" style="text-align:center;padding:40px;">
    <img src="<?= url('assets/images/empty-state.svg') ?>" alt="No books" style="width:160px;">
    <h3 style="margin-top:12px;">No Books Found</h3>
    <p style="color:var(--text-muted);">Try adjusting your search or ask your teacher to upload books.</p>
  </div>
<?php else: ?>
  <div class="grid-4">
    <?php foreach ($books as $b): ?>
      <?php $cover = !empty($b['cover_image_path']) ? url($b['cover_image_path']) : url('assets/images/default-book-cover.svg'); ?>
      <div class="book-card">
        <img src="<?= e($cover) ?>" alt="<?= e($b['title']) ?>" class="book-cover">
        <div class="book-body">
          <div class="book-meta"><?= e($b['subject']) ?> · <?= e($b['class_level']) ?></div>
          <div class="book-title"><?= e($b['title']) ?></div>
          <div class="book-author">By <?= e($b['author']) ?></div>
          <div class="book-actions">
            <a href="<?= url('student/read-book.php?id=' . $b['id']) ?>" class="btn btn-primary btn-sm" style="width:100%;">
              📖 <?= e(t('read_pdf')) ?> & AI Tutor
            </a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
