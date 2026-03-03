<?php
// POSTcreation - cache/opcache reset helper
header('Content-Type: text/plain; charset=utf-8');

$files = [
  realpath(__DIR__ . '/../app/schemas.php'),
  realpath(__DIR__ . '/../public/consult_edit.php'),
  realpath(__DIR__ . '/../public/consult_pdf.php'),
  realpath(__DIR__ . '/../public/global_report_pdf.php'),
];

echo "POSTcreation cache helper\n";
echo "Time: " . date('c') . "\n\n";

if (function_exists('opcache_reset')) {
  $ok = @opcache_reset();
  echo "opcache_reset(): " . ($ok ? "OK" : "FAILED") . "\n";
} else {
  echo "opcache_reset(): not available\n";
}

if (function_exists('opcache_invalidate')) {
  foreach ($files as $f) {
    if ($f && file_exists($f)) {
      $r = @opcache_invalidate($f, true);
      echo "opcache_invalidate(" . basename($f) . "): " . ($r ? "OK" : "FAILED") . "\n";
    }
  }
} else {
  echo "opcache_invalidate(): not available\n";
}

echo "\nNow:\n";
echo "1) Refresh the page with Ctrl+F5\n";
echo "2) Or add a cache buster like &v=" . time() . "\n";
