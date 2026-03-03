<?php
require_once __DIR__ . '/_init.php';
$id = (int)($_GET['id'] ?? 0);
$case_id = (int)($_GET['case_id'] ?? 0);
$it = inventory_get($id);
if ($it) {
  inventory_delete($id);
}
header('Location: inventory_list.php?case_id=' . $case_id);
exit;
