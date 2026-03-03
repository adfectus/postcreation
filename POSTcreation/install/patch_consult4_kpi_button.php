<?php
// One-time patcher: inject consult4 KPI button script into public/consult_edit.php (idempotent)
$root = realpath(__DIR__ . '/..');
$target = $root . '/public/consult_edit.php';
$needle = 'assets/consult4_kpi_button.js';
$scriptTag = "\n<script src=\"assets/consult4_kpi_button.js?v=1\"></script>\n";

header('Content-Type: text/plain; charset=utf-8');

if (!file_exists($target)) {
  echo "ERROR: consult_edit.php not found at: $target\n";
  exit;
}

$src = file_get_contents($target);
if ($src === false) {
  echo "ERROR: cannot read consult_edit.php\n";
  exit;
}

if (strpos($src, $needle) !== false) {
  echo "OK: already patched (script present)\n";
  exit;
}

if (stripos($src, '</body>') !== false) {
  $src2 = preg_replace('~</body>~i', $scriptTag . '</body>', $src, 1);
} else {
  $src2 = $src . $scriptTag;
}

if ($src2 === null) {
  echo "ERROR: patch failed (regex)\n";
  exit;
}

$ok = file_put_contents($target, $src2);
if ($ok === false) {
  echo "ERROR: cannot write consult_edit.php (permissions?)\n";
} else {
  echo "OK: patched consult_edit.php\n";
  echo "Now open: /public/consult_edit.php?lvl=4&case_id=2&v=1\n";
}
