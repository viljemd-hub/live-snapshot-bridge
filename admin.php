<?php
// Minimal admin UI: generate/list/revoke viewer tokens.
// Protected by its own bearer token, stored in a gitignored file next to
// this script (auto-generated on first visit). No accounts, same
// "capability token" model as the rest of this app.

$secretFile = __DIR__ . '/.admin_secret';
if (!is_file($secretFile)) {
    file_put_contents($secretFile, bin2hex(random_bytes(16)));
    chmod($secretFile, 0660);
}
$adminSecret = trim(file_get_contents($secretFile));

$key = $_POST['key'] ?? $_GET['key'] ?? '';
if (!hash_equals($adminSecret, $key)) {
    http_response_code(403);
    ?><!doctype html>
    <html lang="sl"><head><meta charset="utf-8">
    <title>Admin</title>
    <style>body{font-family:sans-serif;max-width:480px;margin:60px auto;color:#222}
    input{width:100%;padding:8px;font-size:14px;box-sizing:border-box}
    button{margin-top:10px;padding:8px 16px}</style></head>
    <body>
    <h3>Admin ključ</h3>
    <p>Ključ je shranjen v <code>.admin_secret</code> na strežniku.</p>
    <form method="get">
      <input type="password" name="key" placeholder="admin ključ" autofocus>
      <button type="submit">Vstopi</button>
    </form>
    </body></html><?php
    exit;
}

$dir = __DIR__ . '/store';
if (!is_dir($dir)) {
    mkdir($dir, 0770, true);
}

// POST only ever performs an action, then redirects to a plain GET URL
// (the post/redirect/get pattern) — otherwise reloading the page (or the
// browser's own "resend form?" prompt) would repeat the action, which is
// how refreshing after "Generiraj nov žeton" used to mint duplicate tokens.
$action = $_POST['action'] ?? '';

if ($action === 'revoke') {
    $token = $_POST['token'] ?? '';
    if (preg_match('/^[A-Za-z0-9_-]{16,64}$/', $token)) {
        @unlink($dir . '/' . $token . '.jpg');
        @unlink($dir . '/' . $token . '.ts');
    }
    header('Location: admin.php?key=' . urlencode($key) . '&msg=revoked');
    exit;
}

if ($action === 'generate') {
    $newToken = bin2hex(random_bytes(16));
    header('Location: admin.php?key=' . urlencode($key) . '&new=' . $newToken);
    exit;
}

$msg = ($_GET['msg'] ?? '') === 'revoked' ? 'Žeton preklican.' : '';

$newToken = $_GET['new'] ?? '';
if (!preg_match('/^[A-Za-z0-9_-]{16,64}$/', $newToken)) {
    $newToken = '';
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'relay.cmrelay.eu';
$base = $scheme . '://' . $host . dirname($_SERVER['SCRIPT_NAME']);

$tokens = [];
foreach (glob($dir . '/*.ts') as $tsFile) {
    $token = basename($tsFile, '.ts');
    $tokens[] = [
        'token' => $token,
        'ts' => (int) file_get_contents($tsFile),
        'hasImage' => is_file($dir . '/' . $token . '.jpg'),
    ];
}
usort($tokens, fn($a, $b) => $b['ts'] <=> $a['ts']);

function human_ago(int $ts): string {
    $s = time() - $ts;
    if ($s < 60) return "{$s}s nazaj";
    if ($s < 3600) return floor($s / 60) . "min nazaj";
    if ($s < 86400) return floor($s / 3600) . "h nazaj";
    return floor($s / 86400) . "d nazaj";
}
?><!doctype html>
<html lang="sl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>live-snapshot-bridge — admin</title>
<style>
  body { font-family: -apple-system, Segoe UI, Roboto, sans-serif; max-width: 720px; margin: 40px auto; padding: 0 16px; color: #222; }
  h1 { font-size: 20px; }
  .card { border: 1px solid #ddd; border-radius: 8px; padding: 16px; margin-bottom: 20px; }
  code { background: #f4f4f4; padding: 2px 5px; border-radius: 4px; font-size: 13px; word-break: break-all; }
  pre { background: #f4f4f4; padding: 10px; border-radius: 6px; overflow-x: auto; font-size: 13px; }
  table { width: 100%; border-collapse: collapse; margin-top: 8px; }
  th, td { text-align: left; padding: 6px 8px; border-bottom: 1px solid #eee; font-size: 14px; }
  .muted { color: #888; font-size: 13px; }
  button { padding: 5px 12px; cursor: pointer; }
  .empty { color: #888; font-style: italic; }
  .push-form { display: flex; align-items: center; gap: 6px; }
  .push-form input[type=file] { max-width: 140px; font-size: 12px; }
  .push-status { font-size: 12px; color: #888; }
  .copy-btn { font-size: 12px; padding: 3px 8px; }
</style>
</head>
<body>
<h1>live-snapshot-bridge — admin</h1>
<p class="muted">Ta stran je zaščitena z <code>?key=...</code>. Shrani si povezavo z ključem za naslednjič.</p>

<?php if ($msg): ?>
  <p><strong><?= htmlspecialchars($msg) ?></strong></p>
<?php endif; ?>

<div class="card">
  <h3>Nov žeton</h3>
  <form method="post">
    <input type="hidden" name="key" value="<?= htmlspecialchars($key, ENT_QUOTES) ?>">
    <input type="hidden" name="action" value="generate">
    <button type="submit">Generiraj nov žeton</button>
  </form>

  <?php if ($newToken): ?>
    <p>Viewer URL:<br><code><?= htmlspecialchars($base) ?>/index.php?s=<?= $newToken ?></code>
      <button type="button" class="copy-btn" data-url="<?= htmlspecialchars($base) ?>/index.php?s=<?= $newToken ?>">Kopiraj povezavo</button>
    </p>
    <p>Push ukaz:</p>
    <pre>./push.sh /path/to/screenshot.png <?= $newToken ?></pre>
    <p>Ali kar izberi sliko in jo pošlji neposredno:</p>
    <form class="push-form" data-token="<?= $newToken ?>">
      <input type="file" name="image" accept="image/*" required>
      <button type="submit">Pošlji</button>
      <span class="push-status"></span>
    </form>
    <p>Ali pa zajemaj izbrano okno v živo:</p>
    <div class="capture-widget" data-token="<?= $newToken ?>">
      <button type="button" class="capture-btn">Zajemi okno v živo</button>
      <button type="button" class="switch-btn" style="display:none">Zamenjaj okno</button>
      <span class="capture-status"></span>
    </div>
  <?php endif; ?>
</div>

<div class="card">
  <h3>Aktivni žetoni</h3>
  <?php if (!$tokens): ?>
    <p class="empty">Noben žeton še ni bil uporabljen.</p>
  <?php else: ?>
    <table>
      <tr><th>Žeton</th><th>Zadnji push</th><th></th><th></th><th>Pošlji sliko</th><th>Zajemi v živo</th><th></th></tr>
      <?php foreach ($tokens as $t): ?>
        <tr>
          <td><code><?= htmlspecialchars($t['token']) ?></code></td>
          <td class="ts-cell"><?= $t['hasImage'] ? human_ago($t['ts']) : '<span class="empty">brez slike</span>' ?></td>
          <td><a href="index.php?s=<?= urlencode($t['token']) ?>" target="_blank">odpri</a></td>
          <td>
            <button type="button" class="copy-btn" data-url="<?= htmlspecialchars($base) ?>/index.php?s=<?= urlencode($t['token']) ?>">Kopiraj povezavo</button>
          </td>
          <td>
            <form class="push-form" data-token="<?= htmlspecialchars($t['token']) ?>">
              <input type="file" name="image" accept="image/*" required>
              <button type="submit">Pošlji</button>
              <span class="push-status"></span>
            </form>
          </td>
          <td>
            <div class="capture-widget" data-token="<?= htmlspecialchars($t['token']) ?>">
              <button type="button" class="capture-btn">Zajemi okno</button>
              <button type="button" class="switch-btn" style="display:none">Zamenjaj</button>
              <span class="capture-status"></span>
            </div>
          </td>
          <td>
            <form method="post" class="revoke-form" style="display:inline">
              <input type="hidden" name="key" value="<?= htmlspecialchars($key, ENT_QUOTES) ?>">
              <input type="hidden" name="action" value="revoke">
              <input type="hidden" name="token" value="<?= htmlspecialchars($t['token']) ?>">
              <button type="submit">Prekliči</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
</div>

<script src="admin.js?v=<?= filemtime(__DIR__ . '/admin.js') ?>"></script>
</body>
</html>
