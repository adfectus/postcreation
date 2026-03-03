<?php
require_once __DIR__ . '/_init.php';
$case_id = (int)($_POST['case_id'] ?? 0);
$edit_id = (int)($_POST['edit_id'] ?? 0);
$case = case_get($case_id);
if (!$case) { http_response_code(404); echo 'Dossier introuvable'; exit; }

// Upload photo
$photo_path = '';
if (!empty($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
  $config = require __DIR__ . '/../app/config.php';
  $baseDir = rtrim($config['uploads_dir'], '/');
  $dir = $baseDir . '/case_' . $case_id . '/inventory';
  if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
  $name = basename($_FILES['photo']['name']);
  $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
  if (in_array($ext, ['jpg','jpeg','png','webp'], true)) {
    $safe = 'inv_' . date('Ymd_His') . '_' . mt_rand(1000,9999) . '.' . $ext;
    $dest = $dir . '/' . $safe;
    if (@move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
      $photo_path = 'uploads/case_' . $case_id . '/inventory/' . $safe;
    }
  }
}

$p = $_POST;
if ($photo_path) { $p['photo_path'] = $photo_path; }

if ($edit_id) {
  // Keep existing photo if not uploaded
  if (!$photo_path) {
    $existing = inventory_get($edit_id);
    if ($existing) $p['photo_path'] = $existing['photo_path'] ?? '';
  }
  inventory_update($edit_id, $p);
} else {
  inventory_create($case_id, $p);
}

header('Location: inventory_list.php?case_id=' . $case_id);
exit;
