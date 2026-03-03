<?php
require_once __DIR__ . '/../app/repo.php';
$config = require __DIR__ . '/../app/config.php';

session_start();

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8'); }

function require_login(): void {
  if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
  }
}

function current_user(): ?array {
  if (empty($_SESSION['user_id'])) return null;
  return user_get((int)$_SESSION['user_id']);
}

function url(string $path): string {
  // $path relative to public/
  $config = require __DIR__ . '/../app/config.php';
  return rtrim($config['base_url_path'], '/') . '/' . ltrim($path, '/');
}

