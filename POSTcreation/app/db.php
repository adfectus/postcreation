<?php
$config = require __DIR__ . '/config.php';
date_default_timezone_set($config['timezone']);

function db(): PDO {
  static $pdo = null;
  if ($pdo) return $pdo;
  $config = require __DIR__ . '/config.php';
  $path = $config['db_path'];
  $dir = dirname($path);
  if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
  $pdo = new PDO('sqlite:' . $path);
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
  // Foreign keys
  $pdo->exec('PRAGMA foreign_keys = ON;');
  return $pdo;
}

function db_table_info(string $table): array {
  $stmt = db()->prepare("PRAGMA table_info($table)");
  $stmt->execute();
  return $stmt->fetchAll();
}

function db_has_column(string $table, string $col): bool {
  foreach (db_table_info($table) as $r) {
    if ((string)$r['name'] === $col) return true;
  }
  return false;
}

function db_add_column_if_missing(string $table, string $col, string $sqlTypeDefault): void {
  if (!db_has_column($table, $col)) {
    db()->exec("ALTER TABLE $table ADD COLUMN $col $sqlTypeDefault");
  }
}
