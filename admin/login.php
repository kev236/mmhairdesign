<?php
/**
 * Admin login.
 *
 * Creating the first account, or resetting a forgotten login, requires a setup code:
 *  - Vercel: the environment variable ADMIN_SETUP_CODE (each code works once; set a new one to reset again)
 *  - classic hosting: the file data/setup-code.txt (deleted automatically after use)
 * Only someone with access to the hosting can set it, so a stranger who finds /admin first
 * can't take over the website. The code is never stored in Git.
 */
require __DIR__ . '/_init.php';

if (admin_user()) redirect('index.php');

const SETUP_FILE = DATA_DIR . '/setup-code.txt';

$hasUser = (bool)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
$envCode = (string)(getenv('ADMIN_SETUP_CODE') ?: '');
$setupCode = strtoupper(trim($envCode !== '' ? $envCode : (is_file(SETUP_FILE) ? (string)file_get_contents(SETUP_FILE) : '')));
$codeHash = hash('sha256', preg_replace('/\s+/', '', $setupCode));
$setupMode = strlen($setupCode) >= 8 && setting('setup_code_used') !== $codeHash;
$where = $envCode !== '' || ON_VERCEL ? 'env' : 'file';
$error = '';

$tooMany = function (): bool {
    db()->prepare('DELETE FROM login_attempts WHERE at < ?')->execute([time() - 900]);
    $st = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ?');
    $st->execute([client_ip()]);
    return (int)$st->fetchColumn() >= 6;
};
$failed = fn() => db()->prepare('INSERT INTO login_attempts(ip, at) VALUES(?, ?)')->execute([client_ip(), time()]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $user = trim((string)($_POST['username'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');

    if ($tooMany()) {
        $error = 'Too many attempts. Wait 15 minutes and try again.';
    } elseif (($_POST['mode'] ?? '') === 'setup') {
        $code = strtoupper(preg_replace('/\s+/', '', (string)($_POST['code'] ?? '')));
        if (!$setupMode || !hash_equals(preg_replace('/\s+/', '', $setupCode), $code)) {
            $failed();
            $error = 'The setup code is not correct.';
        } elseif (mb_strlen($user) < 3 || mb_strlen($pass) < 10) {
            $error = 'Choose a username of at least 3 characters and a password of at least 10 characters.';
        } elseif ($pass !== ($_POST['password2'] ?? '')) {
            $error = 'The two passwords are not the same.';
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            $pdo->exec('DELETE FROM users');
            $pdo->prepare('INSERT INTO users(username, password_hash) VALUES(?, ?)')
                ->execute([$user, password_hash($pass, PASSWORD_DEFAULT)]);
            $id = db_last_id($pdo, 'users');
            $pdo->commit();
            $pdo->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([client_ip()]);

            set_setting('setup_code_used', $codeHash);   // this code can't be used again
            $removed = $where === 'env' || @unlink(SETUP_FILE);
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $id;
            $_SESSION['admin_seen'] = time();
            flash($hasUser ? 'Your login has been reset.' : 'Welcome! Your account is ready. Start with the checklist below.');
            if (!$removed) {
                flash('Please delete the file data/setup-code.txt from your hosting (via FTP) – it could not be removed automatically.', 'warn');
            }
            redirect('index.php');
        }
    } elseif ($hasUser) {
        $st = db()->prepare('SELECT * FROM users WHERE LOWER(username) = LOWER(?)');
        $st->execute([$user]);
        $row = $st->fetch();
        if ($row && password_verify($pass, $row['password_hash'])) {
            if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), $row['id']]);
            }
            db()->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([client_ip()]);
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$row['id'];
            $_SESSION['admin_seen'] = time();
            redirect('index.php');
        }
        $failed();
        $error = 'Username or password is not correct.';
    }
}

$showSetup = !$hasUser || ($setupMode && ($_GET['reset'] ?? '') === '1') || (($_POST['mode'] ?? '') === 'setup');

admin_header($showSetup ? ($hasUser ? 'Reset login' : 'Create account') : 'Log in');
?>
<div class="login">
  <form class="card login-card" method="post">
    <div class="side-brand"><b>MM</b> hair design <small>Admin</small></div>
    <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
    <?= csrf_field() ?>

    <?php if ($showSetup && !$setupMode && $where === 'env'): ?>
      <h1>Setup code needed</h1>
      <p class="muted">For safety, creating the admin account needs a setup code that only the owner of the Vercel project can set.</p>
      <p class="muted">In Vercel: open the project → <b>Settings → Environment Variables</b> → add <code>ADMIN_SETUP_CODE</code> with a code you make up (at least 8 characters). Then <b>redeploy</b> and reload this page.<?= setting('setup_code_used') ? ' (The previous code has already been used – choose a new one.)' : '' ?></p>

    <?php elseif ($showSetup && !$setupMode): ?>
      <h1>Setup code needed</h1>
      <p class="muted">For safety, creating the admin account needs a setup code from the file <code>data/setup-code.txt</code>, but that file is not on the server yet.</p>
      <p class="muted">Make a plain text file named <code>setup-code.txt</code> containing a code you make up (at least 8 characters), upload it into the <code>data</code> folder with FileZilla, then reload this page.</p>

    <?php elseif ($showSetup): ?>
      <input type="hidden" name="mode" value="setup">
      <h1><?= $hasUser ? 'Reset your login' : 'Create your account' ?></h1>
      <p class="muted"><?= $hasUser
          ? 'Choose a new username and password. This replaces the old login.'
          : 'Choose the username and password you will use to manage the website.' ?>
        Enter the setup code <?= $where === 'env' ? '(<code>ADMIN_SETUP_CODE</code> in Vercel)' : 'from <code>data/setup-code.txt</code>' ?> to confirm it is you.</p>
      <label class="f"><span>Setup code</span><input name="code" class="setup-code" required autocomplete="off" autocapitalize="characters" spellcheck="false" value="<?= e($_POST['code'] ?? '') ?>" autofocus></label>
      <label class="f"><span>Username</span><input name="username" required autocomplete="username" value="<?= e($_POST['username'] ?? '') ?>"></label>
      <label class="f"><span>Password (at least 10 characters)</span><input type="password" name="password" required autocomplete="new-password" minlength="10"></label>
      <label class="f"><span>Repeat password</span><input type="password" name="password2" required autocomplete="new-password" minlength="10"></label>
      <button class="b b-primary b-wide"><?= $hasUser ? 'Save new login' : 'Create account' ?></button>
      <?php if ($hasUser): ?><p class="small center-text"><a href="login.php">← Back to log in</a></p><?php endif; ?>

    <?php else: ?>
      <h1>Log in</h1>
      <label class="f"><span>Username</span><input name="username" required autocomplete="username" value="<?= e($_POST['username'] ?? '') ?>" autofocus></label>
      <label class="f"><span>Password</span><input type="password" name="password" required autocomplete="current-password"></label>
      <button class="b b-primary b-wide">Log in</button>
      <?php if ($setupMode): ?>
        <p class="small center-text"><a href="login.php?reset=1">Reset login with setup code</a></p>
      <?php else: ?>
        <details class="forgot small"><summary>Forgot your password?</summary>
          <?php if ($where === 'env'): ?>
          <p class="muted">In Vercel, set the environment variable <code>ADMIN_SETUP_CODE</code> to a new code (at least 8 characters) and redeploy. Then reload this page and choose “Reset login”.</p>
          <?php else: ?>
          <p class="muted">Upload a plain text file named <code>setup-code.txt</code> into the <code>data</code> folder on your hosting (via FTP), containing a code of at least 8 characters that you make up. Then reload this page and choose “Reset login”.</p>
          <?php endif; ?>
        </details>
      <?php endif; ?>
    <?php endif; ?>
  </form>
</div>
<?php admin_footer();
