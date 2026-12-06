<?php
/* GET  api/comments.php            -> comments of the general discuss thread
   GET  api/comments.php?post_id=3  -> comments of post 3
   POST {body, parent_id?, post_id?}  -> add a comment (must be logged in)
   POST {action:"delete", id}         -> delete your own comment                */
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
function out(int $code, array $data): void { http_response_code($code); echo json_encode($data); exit; }

$pdo = db();
$me  = current_user();
try {
  if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $pid = (isset($_GET['post_id']) && ctype_digit($_GET['post_id'])) ? (int)$_GET['post_id'] : null;
    $sql = 'SELECT c.id, c.parent_id, c.body, c.created_at, u.username, u.public_id
              FROM comments c JOIN users u ON u.id = c.user_id
             WHERE c.is_deleted = 0 AND ' . ($pid === null ? 'c.post_id IS NULL' : 'c.post_id = ?') . '
             ORDER BY c.created_at ASC, c.id ASC LIMIT 300';
    $st = $pdo->prepare($sql);
    $st->execute($pid === null ? [] : [$pid]);
    $rows = $st->fetchAll();
    foreach ($rows as &$r) {
      $r['id']        = (int)$r['id'];
      $r['parent_id'] = $r['parent_id'] === null ? null : (int)$r['parent_id'];
      $r['mine']      = $me && $me['public_id'] === $r['public_id'];
      unset($r['public_id']);
    }
    out(200, ['ok' => true, 'comments' => $rows]);
  }

  if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok($_SERVER['HTTP_X_CSRF'] ?? ''))
    out(403, ['ok' => false, 'errors' => ['bad request, reload the page']]);
  if (!$me) out(401, ['ok' => false, 'errors' => ['sign in to comment']]);

  $in = json_decode(file_get_contents('php://input'), true);
  $in = is_array($in) ? $in : [];

  if (($in['action'] ?? '') === 'delete') {                       // only the owner can delete (soft delete)
    $st = $pdo->prepare('UPDATE comments SET is_deleted = 1 WHERE id = ? AND user_id = ?');
    $st->execute([(int)($in['id'] ?? 0), $me['id']]);
    out(200, ['ok' => $st->rowCount() > 0]);
  }

  $body = trim(str($in['body'] ?? ''));
  $len  = mb_strlen($body);
  if ($len < 1 || $len > 2000) out(422, ['ok' => false, 'errors' => ['comment must be 1 to 2000 characters']]);

  $pid    = (isset($in['post_id'])   && is_numeric($in['post_id']))   ? (int)$in['post_id']   : null;
  $parent = (isset($in['parent_id']) && is_numeric($in['parent_id'])) ? (int)$in['parent_id'] : null;

  if ($pid !== null) {
    $q = $pdo->prepare('SELECT id FROM posts WHERE id = ? AND is_deleted = 0'); $q->execute([$pid]);
    if (!$q->fetch()) out(422, ['ok' => false, 'errors' => ['that post does not exist']]);
  }
  if ($parent !== null) {                                          // a reply must sit in the same thread as its parent
    $q = $pdo->prepare('SELECT post_id FROM comments WHERE id = ? AND is_deleted = 0'); $q->execute([$parent]);
    $p = $q->fetch();
    if (!$p || ($p['post_id'] === null ? null : (int)$p['post_id']) !== $pid)
      out(422, ['ok' => false, 'errors' => ['you cannot reply to that comment']]);
  }

  $pdo->prepare('INSERT INTO comments (post_id, user_id, parent_id, body) VALUES (?, ?, ?, ?)')
      ->execute([$pid, $me['id'], $parent, $body]);
  out(201, ['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
} catch (PDOException $x) {
  error_log($x->getMessage());
  out(500, ['ok' => false, 'errors' => ['something went wrong, please try again']]);
}