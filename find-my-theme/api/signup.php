<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok($_SERVER['HTTP_X_CSRF'] ?? '')) {
  http_response_code(403); echo json_encode(['ok' => false, 'errors' => ['bad request, reload the page']]); exit;
}
$in = json_decode(file_get_contents('php://input'), true);
$in = is_array($in) ? $in : [];
$r = register_user(str($in['username'] ?? ''), str($in['email'] ?? ''), str($in['password'] ?? ''), str($in['password2'] ?? ''));
if (!$r['ok']) http_response_code(422);
echo json_encode($r);