<?php
require_once __DIR__ . '/_init.php';

$case_id = (int)($_POST['case_id'] ?? 0);
$item_id = (int)($_POST['item_id'] ?? 0);
if ($case_id <= 0 || $item_id <= 0) { http_response_code(400); echo 'Parametres invalides'; exit; }

if (!function_exists('inventory_get')) { http_response_code(500); echo 'Module inventaire manquant'; exit; }

$it = inventory_get($item_id);
if (!$it || (int)($it['case_id'] ?? 0) !== $case_id) { http_response_code(404); echo 'Materiel introuvable'; exit; }

if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
  header('Location: consult2_edit.php?case_id=' . $case_id);
  exit;
}

$tmp = $_FILES['photo']['tmp_name'];
$name = basename((string)$_FILES['photo']['name']);
$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
if (!in_array($ext, ['jpg','jpeg','png','webp'], true)) {
  header('Location: consult2_edit.php?case_id=' . $case_id);
  exit;
}

$config = require __DIR__ . '/../app/config.php';
$baseDir = rtrim((string)($config['uploads_dir'] ?? (__DIR__ . '/../uploads')), '/');
$dir = $baseDir . '/case_' . $case_id . '/inventory';
if (!is_dir($dir)) { @mkdir($dir, 0775, true); }

$safe = 'item_' . $item_id . '_' . date('Ymd_His') . '_' . mt_rand(1000,9999) . '.' . $ext;
$dest = $dir . '/' . $safe;
if (!@move_uploaded_file($tmp, $dest)) {
  header('Location: consult2_edit.php?case_id=' . $case_id);
  exit;
}

$rel = 'uploads/case_' . $case_id . '/inventory/' . $safe;

// Update photo_path for the inventory item
ensure_schema();
$stmt = db()->prepare('UPDATE inventory_items SET photo_path=?, updated_at=? WHERE id=?');
$stmt->execute([$rel, now_iso(), $item_id]);

header('Location: consult2_edit.php?case_id=' . $case_id);
exit;
