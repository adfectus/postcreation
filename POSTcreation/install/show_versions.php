<?php
header('Content-Type: text/plain; charset=utf-8');

$paths = [
  'app/schemas.php',
  'public/consult_edit.php',
  'public/consult_pdf.php',
  'public/global_report_pdf.php',
  'public/consult4_pdf.php',
];

echo "POSTcreation file fingerprints\n";
echo "Time: " . date('c') . "\n\n";

foreach ($paths as $p) {
  $full = realpath(__DIR__ . '/../' . $p);
  if (!$full || !file_exists($full)) {
    echo str_pad($p, 34) . " MISSING\n";
    continue;
  }
  $size = filesize($full);
  $mtime = date('Y-m-d H:i:s', filemtime($full));
  $md5 = md5_file($full);
  echo str_pad($p, 34) . " size=" . $size . " mtime=" . $mtime . " md5=" . $md5 . "\n";
}
