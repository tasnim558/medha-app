<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_teacher();
$pageTitle = t('library_upload');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'upload') {
        $title = trim($_POST['title'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $classLevel = trim($_POST['class_level'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $desc = trim($_POST['description'] ?? '');

        if (!$title || !$author || !$classLevel || !$subject || empty($_FILES['pdf_file']['tmp_name'])) {
            set_flash('danger', 'Please fill in all required fields and select a PDF file.');
        } else {
            $pdfMime = mime_content_type($_FILES['pdf_file']['tmp_name']);
            if ($pdfMime !== 'application/pdf') {
                set_flash('danger', 'Invalid file type. Only PDF files are allowed.');
            } else {
                $pdfName = 'book_' . time() . '_' . bin2hex(random_bytes(4)) . '.pdf';
                $pdfDest = PDF_UPLOAD_DIR . '/' . $pdfName;
                move_uploaded_file($_FILES['pdf_file']['tmp_name'], $pdfDest);
                $pdfRelPath = 'uploads/pdfs/' . $pdfName;

                $coverRelPath = null;
                if (!empty($_FILES['cover_image']['tmp_name']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
                    $imgMime = mime_content_type($_FILES['cover_image']['tmp_name']);
                    $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                    if (isset($extMap[$imgMime])) {
                        $covName = 'cover_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extMap[$imgMime];
                        move_uploaded_file($_FILES['cover_image']['tmp_name'], COVER_UPLOAD_DIR . '/' . $covName);
                        $coverRelPath = 'uploads/covers/' . $covName;
                    }
                }

                $pdo->prepare('INSERT INTO books (teacher_id, title, author, class_level, subject, description, cover_image_path, pdf_file_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$user['id'], $title, $author, $classLevel, $subject, $desc, $coverRelPath, $pdfRelPath]);
                set_flash('success', 'Book uploaded to Digital Library!');
            }
        }
    } elseif ($action === 'delete' && !empty($_POST['id'])) {
        $stmt = $pdo->prepare('SELECT cover_image_path, pdf_file_path FROM books WHERE id = ? AND teacher_id = ?');
        $stmt->execute([(int)$_POST['id'], $user['id']]);
        if ($b = $stmt->fetch()) {
            if ($b['cover_image_path'] && file_exists(dirname(__DIR__) . '/' . $b['cover_image_path'])) {
                @unlink(dirname(__DIR__) . '/' . $b['cover_image_path']);
            }
            if ($b['pdf_file_path'] && file_exists(dirname(__DIR__) . '/' . $b['pdf_file_path'])) {
                @unlink(dirname(__DIR__) . '/' . $b['pdf_file_path']);
            }
            $pdo->prepare('DELETE FROM books WHERE id = ? AND teacher_id = ?')->execute([(int)$_POST['id'], $user['id']]);
            set_flash('success', 'Book deleted.');
        }
    }
    header('Location: ' . url('teacher/library-upload.php'));
    exit;
}

$myBooks = $pdo->prepare('SELECT * FROM books WHERE teacher_id = ? ORDER BY created_at DESC');
$myBooks->execute([$user['id']]);
$books = $myBooks->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="card" style="margin-bottom:24px;">
  <h3 style="margin-bottom:14px;">📚 Upload Book to Digital Library</h3>
  <form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="action" value="upload">
    <div class="grid-2">
      <div class="form-group">
        <label class="form-label">Book Title *</label>
        <input type="text" name="title" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label">Author Name *</label>
        <input type="text" name="author" class="form-control" required>
      </div>
    </div>
    <div class="grid-2">
      <div class="form-group">
        <label class="form-label">Class / Education Level *</label>
        <input type="text" name="class_level" class="form-control" required placeholder="e.g. Class 10 / HSC">
      </div>
      <div class="form-group">
        <label class="form-label">Subject *</label>
        <input type="text" name="subject" class="form-control" required placeholder="e.g. Physics">
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Short Description</label>
      <textarea name="description" class="form-control" rows="2"></textarea>
    </div>
    <div class="grid-2">
      <div class="form-group">
        <label class="form-label">Book Cover Image (JPG/PNG/WEBP, Optional)</label>
        <input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp" class="form-control">
      </div>
      <div class="form-group">
        <label class="form-label">PDF File * (Max 20MB)</label>
        <input type="file" name="pdf_file" accept="application/pdf" class="form-control" required>
      </div>
    </div>
    <button type="submit" class="btn btn-primary">Upload Book</button>
  </form>
</div>

<h3 style="margin-bottom:14px;">📖 My Uploaded Books</h3>
<?php if (empty($books)): ?>
  <div class="card" style="text-align:center;padding:30px;">
    <p style="color:var(--text-muted);">You haven't uploaded any books yet.</p>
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
            <a href="<?= url($b['pdf_file_path']) ?>" target="_blank" class="btn btn-outline btn-sm">Open PDF</a>
            <form method="POST" onsubmit="return confirm('Delete this book?');" style="display:inline;">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= $b['id'] ?>">
              <button class="btn btn-danger btn-sm">Delete</button>
            </form>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
