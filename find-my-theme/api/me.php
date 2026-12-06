<?php
/* GET: who is logged in + a CSRF token for the next POST */
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
echo json_encode(['user' => current_user(), 'csrf' => csrf_token()]);