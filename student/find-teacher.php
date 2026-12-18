<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_student();
$pageTitle = t('find_teacher');
$pdo = getDB();

$q = trim($_GET['q'] ?? '');
$mode = trim($_GET['mode'] ?? '');

$sql = 'SELECT * FROM tuition_posts WHERE is_active = 1';
$params = [];
if ($q !== '') {
    $sql .= ' AND (teacher_name LIKE ? OR subjects LIKE ? OR class_levels LIKE ? OR location LIKE ?)';
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
}
if ($mode !== '' && in_array($mode, ['Online', 'Offline', 'Both'], true)) {
    $sql .= ' AND teaching_mode = ?';
    $params[] = $mode;
}
$sql .= ' ORDER BY created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$posts = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="card" style="margin-bottom:22px;">
  <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
    <input type="text" name="q" class="form-control" style="flex:1;min-width:220px;" placeholder="Search by teacher, subject, class, or area..." value="<?= e($q) ?>">
    <select name="mode" class="form-control" style="max-width:180px;">
      <option value="">All Modes</option>
      <option value="Online" <?= $mode === 'Online' ? 'selected' : '' ?>>Online</option>
      <option value="Offline" <?= $mode === 'Offline' ? 'selected' : '' ?>>Offline</option>
      <option value="Both" <?= $mode === 'Both' ? 'selected' : '' ?>>Both</option>
    </select>
    <button type="submit" class="btn btn-primary"><?= e(t('search')) ?></button>
    <a href="<?= url('student/find-teacher.php') ?>" class="btn btn-outline">Reset</a>
  </form>
</div>

<?php if (empty($posts)): ?>
  <div class="card" style="text-align:center;padding:36px;">
    <img src="<?= url('assets/images/empty-state.svg') ?>" alt="No tutors" style="width:150px;">
    <h3 style="margin-top:10px;">No Tuition Posts Found</h3>
    <p style="color:var(--text-muted);">Try a different search or check back later.</p>
  </div>
<?php else: ?>
  <div class="grid-3">
    <?php foreach ($posts as $p): ?>
      <div class="card" style="display:flex;flex-direction:column;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
          <strong style="font-size:1.08rem;">👨‍🏫 <?= e($p['teacher_name']) ?></strong>
          <span style="font-size:0.76rem;padding:3px 10px;border-radius:99px;background:rgba(14,165,233,0.15);color:var(--sky);font-weight:700;">
            <?= e($p['teaching_mode']) ?>
          </span>
        </div>
        <div style="font-size:0.84rem;color:var(--text-muted);margin-bottom:8px;"><?= e($p['qualification_summary']) ?></div>
        <div style="font-size:0.88rem;margin-bottom:6px;"><strong>Subjects:</strong> <?= e($p['subjects']) ?></div>
        <div style="font-size:0.88rem;margin-bottom:6px;"><strong>Classes:</strong> <?= e($p['class_levels']) ?></div>
        <?php if ($p['location']): ?><div style="font-size:0.85rem;color:var(--text-muted);">📍 <?= e($p['location']) ?></div><?php endif; ?>
        <?php if ($p['schedule_days']): ?><div style="font-size:0.85rem;color:var(--text-muted);">🗓 <?= e($p['schedule_days']) ?></div><?php endif; ?>
        <div style="font-size:0.85rem;color:var(--purple);font-weight:700;margin:8px 0;">💰 Fee: <?= e($p['monthly_fee']) ?></div>
        <?php if ($p['description']): ?><p style="font-size:0.85rem;color:var(--text-muted);margin-bottom:12px;"><?= e($p['description']) ?></p><?php endif; ?>
        <div style="margin-top:auto;display:flex;gap:8px;flex-wrap:wrap;">
          <a href="tel:<?= e($p['phone']) ?>" class="btn btn-primary btn-sm" style="flex:1;">📞 Call <?= e($p['phone']) ?></a>
          <button type="button" onclick="navigator.clipboard.writeText('<?= e($p['phone']) ?>');alert('Phone copied!');" class="btn btn-outline btn-sm">Copy</button>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
