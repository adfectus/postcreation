<?php
require_once __DIR__ . '/../_init.php';
header('Content-Type: application/json; charset=utf-8');
$code = (string)($_GET['code'] ?? '');
$case_id = (int)($_GET['case_id'] ?? 0);
$item = inventory_lookup_by_code($code);
if ($item && $case_id && (int)$item['case_id'] !== $case_id) {
  // If scanning inside a dossier context, block cross-case lookup
  $item = null;
}
echo json_encode(['ok' => (bool)$item, 'item' => $item], JSON_UNESCAPED_UNICODE);
