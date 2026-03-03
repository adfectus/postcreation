<?php
// One-time installer: backup existing public/consult_edit.php to consult_edit_legacy.php,
// then replace consult_edit.php with the wrapper (already shipped in this zip).
$pub = realpath(__DIR__ . '/../public');
if (!$pub) { http_response_code(500); echo "public/ not found"; exit; }

$src = $pub . '/consult_edit.php';
$legacy = $pub . '/consult_edit_legacy.php';
$wrapper = $pub . '/consult_edit.php'; // already in place after upload

// If legacy does not exist, backup current consult_edit.php (before wrapper) if present and not already wrapper.
if (is_file($src) && !is_file($legacy)) {
  // If this is already our wrapper, skip.
  $contents = file_get_contents($src);
  if ($contents !== false && strpos($contents, 'consult_edit_legacy.php') === false) {
    rename($src, $legacy);
    // Restore wrapper from this zip (it exists as consult_edit.php in public). If rename moved it, copy from installer package.
    copy(__DIR__ . '/../public/consult_edit.php', $src);
  }
}
echo "OK. If lvl=4 freezes, consult_edit.php now routes lvl=4 to consult4_edit.php. Legacy saved as consult_edit_legacy.php (if it existed).";
