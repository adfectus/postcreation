<?php
// Wrapper to preserve existing consult_edit.php behavior but bypass lvl=4 freeze.
// On first install, the original consult_edit.php is renamed to consult_edit_legacy.php.
$lvl = (int)($_GET['lvl'] ?? 0);
if ($lvl === 4) {
  require __DIR__ . '/consult4_edit.php';
  exit;
}
$legacy = __DIR__ . '/consult_edit_legacy.php';
if (is_file($legacy)) {
  require $legacy;
  exit;
}
// Fallback: if legacy missing, show a clear message.
http_response_code(500);
echo "Consulting editor legacy file missing. Expected: public/consult_edit_legacy.php";
