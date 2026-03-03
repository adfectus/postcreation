<?php
// Inject an emergency anti-freeze script into public/consult_edit.php
// and disable legacy runaway setInterval KPI scripts by adding a kill script.

$root = dirname(__DIR__);
$target = $root . '/public/consult_edit.php';
if (!file_exists($target)) {
  header('Content-Type: text/plain; charset=utf-8');
  echo "ERROR: consult_edit.php not found at $target\n";
  exit;
}

$src = file_get_contents($target);

// Add kill script tag if missing
$killTag = '<script src="assets/kill_intervals.js?v=1"></script>';
if (strpos($src, 'kill_intervals.js') === false) {
  if (stripos($src, '</head>') !== false) {
    $src = preg_replace('~</head>~i', $killTag . "\n</head>", $src, 1);
  } else {
    // Fallback: prepend at top
    $src = $killTag . "\n" . $src;
  }
}

// Optional: remove previously injected heavy KPI scripts if present
$src = preg_replace('~<script[^>]+consult4_kpi_fast\.js[^>]*></script>\s*~i', '', $src);

file_put_contents($target, $src);

header('Content-Type: text/plain; charset=utf-8');
echo "OK: Performance patch applied. Reload consult_edit.php with &v=999\n";
