<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) { header('Location: index.html'); exit; }

$errors = [];
$old = ['username' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $errors[] = 'session expired, reload the page and try again';
  } else {
    $old = ['username' => str($_POST['username'] ?? ''), 'email' => str($_POST['email'] ?? '')];
    $r = register_user($old['username'], $old['email'], str($_POST['password'] ?? ''), str($_POST['password2'] ?? ''));
    if ($r['ok']) { header('Location: index.html'); exit; }   // EDIT: where to go after sign up
    $errors = $r['errors'];
  }
}
page_top('Sign up', 'sign up');
?>
<div class="panel mint auth">
  <h2>create account</h2>
  <?php foreach ($errors as $m): ?><p class="err"><?= e($m) ?></p><?php endforeach; ?>
  <form method="post" novalidate>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label for="u">username</label>
    <input id="u" name="username" value="<?= e($old['username']) ?>" autocomplete="username" required>
    <label for="em">email</label>
    <input id="em" name="email" type="email" value="<?= e($old['email']) ?>" autocomplete="email" required>
    <label for="p1">password</label>
    <input id="p1" name="password" type="password" autocomplete="new-password" placeholder="at least 8 characters" required>
    <label for="p2">repeat password</label>
    <input id="p2" name="password2" type="password" autocomplete="new-password" required>
    <button class="btn dark" type="submit">sign up</button>
  </form>
  <p class="hint">already have an account? <a href="login.php">sign in</a></p>
</div>
<?php page_bottom(); ?>