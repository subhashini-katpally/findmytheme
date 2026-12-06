<?php
/* GET: returns the logged-in user's own profile data as JSON (401 if nobody is logged in) */
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');            // private data, never cache it

$me = current_user();
if (!$me) { http_response_code(401); echo json_encode(['ok' => false]); exit; }

try {
  $st = db()->prepare(
    'SELECT u.username, u.public_id, u.email, u.created_at,
            (SELECT COUNT(*) FROM posts    p WHERE p.user_id = u.id AND p.is_deleted = 0) AS posts,
            (SELECT COUNT(*) FROM comments c WHERE c.user_id = u.id AND c.is_deleted = 0) AS comments,
            DATEDIFF(NOW(), u.created_at) AS days
       FROM users u WHERE u.id = ?');
  $st->execute([$me['id']]);
  $u = $st->fetch();
  if (!$u) { session_destroy(); http_response_code(401); echo json_encode(['ok' => false]); exit; }   // account was deleted
  $u['posts'] = (int)$u['posts']; $u['comments'] = (int)$u['comments']; $u['days'] = (int)$u['days'];
  echo json_encode(['ok' => true, 'user' => $u]);
} catch (PDOException $x) {
  error_log($x->getMessage());
  http_response_code(500); echo json_encode(['ok' => false]);
}