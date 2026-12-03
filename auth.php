<?php
require_once __DIR__ . '/config.php';

function current_user(): ?array { return $_SESSION['user'] ?? null; }

function start_session_for(int $uid): void {
  $st = db()->prepare('SELECT id, public_id, username FROM users WHERE id = ?');
  $st->execute([$uid]);
  session_regenerate_id(true);          // new session id after login stops session fixation
  $_SESSION['user'] = $st->fetch();
}

function register_user(string $username, string $email, string $pw, string $pw2): array {
  $username = trim($username);
  $email    = strtolower(trim($email));
  $errors   = [];
  if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username))       $errors[] = 'username: 3 to 30 letters, numbers or underscores';
  if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) $errors[] = 'enter a valid email';
  if (strlen($pw) < 8)                                        $errors[] = 'password needs at least 8 characters';
  if (strlen($pw) > 72)                                       $errors[] = 'password can be at most 72 characters';
  if ($pw !== $pw2)                                           $errors[] = 'passwords do not match';
  if ($errors) return ['ok' => false, 'errors' => $errors];

  try {
    $st = db()->prepare('INSERT INTO users (public_id, username, email, password_hash) VALUES (?, ?, ?, ?)');
    $st->execute([uuid4(), $username, $email, password_hash($pw, PASSWORD_DEFAULT)]);
    $uid = (int)db()->lastInsertId();
  } catch (PDOException $x) {
    if ($x->getCode() === '23000') return ['ok' => false, 'errors' => ['that username or email is already taken']];
    error_log($x->getMessage());
    return ['ok' => false, 'errors' => ['something went wrong, please try again']];
  }
  start_session_for($uid);
  return ['ok' => true, 'user' => current_user()];
}

function login_user(string $ident, string $pw): array {
  $ident = trim($ident);
  $ip    = $_SERVER['REMOTE_ADDR'] ?? '';
  try {
    $pdo = db();
    $n = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND success = 0 AND created_at > (NOW() - INTERVAL 15 MINUTE)');
    $n->execute([$ip]);
    if ((int)$n->fetchColumn() >= 8) return ['ok' => false, 'errors' => ['too many tries, wait 15 minutes']];

    $st = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = ? OR username = ? LIMIT 1');
    $st->execute([strtolower($ident), $ident]);
    $u = $st->fetch();

    if ($u) { $ok = password_verify($pw, $u['password_hash']); }
    else    { password_hash($pw, PASSWORD_DEFAULT); $ok = false; }   // same wait time whether or not the account exists

    if (!$ok) {
      $pdo->prepare('INSERT INTO login_attempts (ip, identifier, success, user_id) VALUES (?, ?, 0, ?)')
         ->execute([$ip, substr($ident, 0, 255), $u['id'] ?? null]);
      return ['ok' => false, 'errors' => ['email/username or password is wrong']];   // never say which one
    }
    $pdo->prepare('INSERT INTO login_attempts (ip, identifier, success, user_id) VALUES (?, ?, 1, ?)')
        ->execute([$ip, substr($ident, 0, 255), $u['id']]);
    if (random_int(1, 50) === 1) $pdo->exec('DELETE FROM login_attempts WHERE created_at < (NOW() - INTERVAL 30 DAY)');   // tidy old rows
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
      $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
    }
    start_session_for((int)$u['id']);
    return ['ok' => true, 'user' => current_user()];
  } catch (PDOException $x) {
    error_log($x->getMessage());
    return ['ok' => false, 'errors' => ['something went wrong, please try again']];
  }
}

/* shared page frame so signup/login look like the rest of the site */
function page_top(string $title, string $logo): void { ?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Raleway:wght@300;400&family=Sanchez&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css"><title><?= e($title) ?> | Find My Theme</title>
<style>
.auth{max-width:440px;margin:0 auto}
.auth label{display:block;margin:.5rem 0 .25rem;font:400 .85rem var(--body)}
.auth .err{color:#c0266a;margin:0 0 .6rem;font:400 .9rem var(--body)}
.auth .hint{font:300 .9rem var(--body);margin:1rem 0 0}
</style></head>
<body class="discuss"><div class="frame">
<div id="site-header" data-logo="<?= e($logo) ?>"></div>
<main><section class="sec">
<?php }

function page_bottom(): void { ?>
</section></main>
<div id="site-footer"></div></div>
<script src="script.js"></script></body></html>
<?php }