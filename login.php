<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) { header('Location: index.html'); exit; }

$errors = [];
$old = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $errors[] = 'session expired, reload the page and try again';
  } else {
    $old = str($_POST['identifier'] ?? '');
    $r = login_user($old, str($_POST['password'] ?? ''));
    if ($r['ok']) { header('Location: index.html'); exit; }   // EDIT: where to go after sign in
    $errors = $r['errors'];
  }
}
page_top('Sign in', 'sign in');
?>
<div class="panel mint auth">
  <h2>sign in</h2>
  <?php foreach ($errors as $m): ?><p class="err"><?= e($m) ?></p><?php endforeach; ?>
  <form method="post" novalidate>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label for="id">email or username</label>
    <input id="id" name="identifier" value="<?= e($old) ?>" autocomplete="username" required>
    <label for="pw">password</label>
    <input id="pw" name="password" type="password" autocomplete="current-password" required>
    <button class="btn dark" type="submit">sign in</button>
  </form>
  <p class="hint">new here? <a href="signup.php">create an account</a></p>
</div>
<?php page_bottom();