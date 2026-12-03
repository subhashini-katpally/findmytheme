<?php
/* EDIT: copy these four values from InfinityFree > MySQL Databases.
   Never put them in HTML or JS files. */
const DB_HOST = 'localhost';
const DB_NAME = 'findmytheme';
const DB_USER = 'root';
const DB_PASS = '';

ini_set('display_errors', '0');   // visitors never see error details; check the host's error log instead

session_set_cookie_params([
  'lifetime' => 0, 'path' => '/',
  'secure'   => !empty($_SERVER['HTTPS']),
  'httponly' => true, 'samesite' => 'Lax',
]);
session_start();

function db(): PDO {
  static $pdo = null;
  if (!$pdo) {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
      PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
  }
  return $pdo;
}

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }   // escape for HTML
function str($v): string { return is_string($v) ? $v : ''; }                           // ignore array/odd input

function uuid4(): string {
  $d = random_bytes(16);
  $d[6] = chr(ord($d[6]) & 0x0f | 0x40);
  $d[8] = chr(ord($d[8]) & 0x3f | 0x80);
  return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
}

function csrf_token(): string {
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
  return $_SESSION['csrf'];
}
function csrf_ok($t): bool {
  return is_string($t) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}