<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_teacher();
$pageTitle = t('settings');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lang = in_array($_POST['lang'] ?? 'en', ['en', 'bn'], true) ? $_POST['lang'] : 'en';
    $theme = in_array($_POST['theme'] ?? 'light', ['light', 'dark'], true) ? $_POST['theme'] : 'light';
    $sound = !empty($_POST['sound_enabled']) ? 1 : 0;
    $vol = max(0, min(100, (int)($_POST['sound_volume'] ?? 50)));

    $pdo->prepare('UPDATE users SET preferred_lang = ?, preferred_theme = ?, sound_enabled = ?, sound_volume = ? WHERE id = ?')
        ->execute([$lang, $theme, $sound, $vol, $user['id']]);
    $_SESSION['lang'] = $lang;
    $_SESSION['theme'] = $theme;
    set_flash('success', 'Settings saved!');
    header('Location: ' . url('teacher/settings.php'));
    exit;
}

include __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:600px;">
  <h3 style="margin-bottom:16px;">⚙️ Account & Preferences</h3>
  <form method="POST" onsubmit="localStorage.setItem('medha_sound', document.getElementById('sound_chk').checked ? '1' : '0'); localStorage.setItem('medha_volume', document.getElementById('sound_vol').value); localStorage.setItem('medha_theme', document.getElementById('theme_sel').value);">
    <div class="form-group">
      <label class="form-label">Language</label>
      <select name="lang" class="form-control">
        <option value="en" <?= $user['preferred_lang'] === 'en' ? 'selected' : '' ?>>English</option>
        <option value="bn" <?= $user['preferred_lang'] === 'bn' ? 'selected' : '' ?>>বাংলা (Bengali)</option>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label">Theme</label>
      <select name="theme" id="theme_sel" class="form-control">
        <option value="light" <?= $user['preferred_theme'] === 'light' ? 'selected' : '' ?>>Light Mode</option>
        <option value="dark" <?= $user['preferred_theme'] === 'dark' ? 'selected' : '' ?>>Dark Mode</option>
      </select>
    </div>
    <div class="form-group">
      <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
        <input type="checkbox" id="sound_chk" name="sound_enabled" <?= $user['sound_enabled'] ? 'checked' : '' ?>>
        Enable Subtle UI Sound Effects
      </label>
    </div>
    <div class="form-group">
      <label class="form-label">Sound Volume (0 - 100)</label>
      <input type="range" id="sound_vol" name="sound_volume" min="0" max="100" value="<?= (int)$user['sound_volume'] ?>" class="form-control">
    </div>
    <button type="submit" class="btn btn-primary">Save Settings</button>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
