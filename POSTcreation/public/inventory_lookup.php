<?php
// inventory_lookup.php
// Global inventory lookup by inventory/barcode code.
// Returns JSON: {found, query, case:{...}, item:{...}}

header('Content-Type: application/json; charset=utf-8');

function json_out($arr, $status=200){
  http_response_code($status);
  echo json_encode($arr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}

$raw = '';
if (isset($_GET['q'])) $raw = (string)$_GET['q'];
elseif (isset($_GET['code'])) $raw = (string)$_GET['code'];
elseif (isset($_GET['barcode'])) $raw = (string)$_GET['barcode'];
$raw = trim($raw);

$norm = preg_replace('/\s+/', '', $raw);
$digits = preg_replace('/\D+/', '', $norm);

// Locate SQLite DB
$db_candidates = [
  __DIR__ . '/../data/app.sqlite',
  __DIR__ . '/../data/database.sqlite',
  __DIR__ . '/../data/db.sqlite',
  __DIR__ . '/../app.sqlite'
];
$db_path = null;
foreach ($db_candidates as $p) {
  if (is_file($p)) { $db_path = $p; break; }
}
if (!$db_path) {
  json_out(['found'=>false,'error'=>'DB_NOT_FOUND','query'=>$raw], 500);
}

try {
  $pdo = new PDO('sqlite:' . $db_path);
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Throwable $e) {
  json_out(['found'=>false,'error'=>'DB_OPEN_FAILED','message'=>$e->getMessage(),'query'=>$raw], 500);
}

// Helpers
function table_exists($pdo, $name) {
  $st = $pdo->prepare("SELECT name FROM sqlite_master WHERE type='table' AND name=:n");
  $st->execute([':n'=>$name]);
  return (bool)$st->fetchColumn();
}
function table_columns($pdo, $name) {
  $cols = [];
  try {
    foreach ($pdo->query("PRAGMA table_info('" . str_replace("'","''",$name) . "')") as $row) {
      $cols[] = $row['name'];
    }
  } catch (Throwable $e) {}
  return $cols;
}

// Find best inventory table
$tables = [];
try {
  $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable $e) {}

$preferred = ['inventory_items','inventory','materials','materiel','consult2_inventory','inventaire','inventories'];
$inv_table = null;
$inv_cols = [];

foreach ($preferred as $t) {
  if (in_array($t, $tables, true)) {
    $c = table_columns($pdo, $t);
    // must have some code column
    $code_cols = array_intersect($c, ['inv_code','inventory_code','code','barcode','serial','num_inventaire','inventory_no']);
    if (count($code_cols) > 0) { $inv_table = $t; $inv_cols = $c; break; }
  }
}

if (!$inv_table) {
  // heuristic: find any table with a likely code column
  foreach ($tables as $t) {
    $c = table_columns($pdo, $t);
    $code_cols = array_intersect($c, ['inv_code','inventory_code','code','barcode','serial','num_inventaire','inventory_no']);
    if (count($code_cols) > 0) { $inv_table = $t; $inv_cols = $c; break; }
  }
}

if (!$inv_table) {
  json_out(['found'=>false,'error'=>'INVENTORY_TABLE_NOT_FOUND','query'=>$raw]);
}

// Determine column mapping
$code_candidates = ['inv_code','inventory_code','code','barcode','serial','num_inventaire','inventory_no'];
$case_fk_candidates = ['case_id','dossier_id','project_id','case','caseid'];
$name_candidates = ['item_name','name','designation','libelle','title'];
$photo_candidates = ['photo_path','image_path','photo','image','picture','img','photo_url'];

$col_code = null;
foreach ($code_candidates as $c) if (in_array($c, $inv_cols, true)) { $col_code = $c; break; }

$col_case = null;
foreach ($case_fk_candidates as $c) if (in_array($c, $inv_cols, true)) { $col_case = $c; break; }

$col_name = null;
foreach ($name_candidates as $c) if (in_array($c, $inv_cols, true)) { $col_name = $c; break; }

$col_photo = null;
foreach ($photo_candidates as $c) if (in_array($c, $inv_cols, true)) { $col_photo = $c; break; }

if (!$col_code) {
  json_out(['found'=>false,'error'=>'NO_CODE_COLUMN','table'=>$inv_table,'query'=>$raw]);
}

// Build query (try raw and digits)
$where = "$col_code = :raw";
$params = [':raw'=>$norm];
if ($digits !== '' && $digits !== $norm) {
  $where .= " OR $col_code = :dig";
  $params[':dig'] = $digits;
}

$sql = "SELECT * FROM $inv_table WHERE ($where) LIMIT 1";
try {
  $st = $pdo->prepare($sql);
  $st->execute($params);
  $item = $st->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
  json_out(['found'=>false,'error'=>'QUERY_FAILED','message'=>$e->getMessage(),'table'=>$inv_table,'query'=>$raw], 500);
}

if (!$item) {
  json_out(['found'=>false,'query'=>$raw,'normalized'=>$norm,'digits'=>$digits,'table'=>$inv_table]);
}

// Load case/project info if possible
$case = null;
$case_id = null;
if ($col_case && isset($item[$col_case])) {
  $case_id = (int)$item[$col_case];
}

if ($case_id && table_exists($pdo, 'cases')) {
  $case_cols = table_columns($pdo, 'cases');
  $name_benef = in_array('beneficiary_name',$case_cols,true) ? 'beneficiary_name' : (in_array('owner_name',$case_cols,true) ? 'owner_name' : null);
  $name_proj  = in_array('project_name',$case_cols,true) ? 'project_name' : (in_array('project',$case_cols,true) ? 'project' : null);
  $addr_col   = in_array('address',$case_cols,true) ? 'address' : (in_array('project_address',$case_cols,true) ? 'project_address' : null);

  $fields = ['id'];
  if ($name_benef) $fields[] = $name_benef . ' AS beneficiary_name';
  if ($name_proj) $fields[] = $name_proj . ' AS project_name';
  if ($addr_col)  $fields[] = $addr_col . ' AS address';

  $stc = $pdo->prepare('SELECT ' . implode(',', $fields) . ' FROM cases WHERE id = :id LIMIT 1');
  $stc->execute([':id'=>$case_id]);
  $case = $stc->fetch(PDO::FETCH_ASSOC);
}

// Prepare response item info
$out_item = [];
$out_item['id'] = isset($item['id']) ? $item['id'] : null;
$out_item['code'] = $item[$col_code];
$out_item['name'] = $col_name && isset($item[$col_name]) ? $item[$col_name] : null;
$out_item['raw'] = $item;

$photo = null;
if ($col_photo && !empty($item[$col_photo])) {
  $photo = (string)$item[$col_photo];
  // normalize relative path
  if (strpos($photo, 'http://') === 0 || strpos($photo, 'https://') === 0) {
    // keep
  } else {
    if ($photo[0] !== '/') $photo = '/POSTcreation/' . ltrim($photo, '/');
  }
}
$out_item['photo'] = $photo;

json_out([
  'found'=>true,
  'query'=>$raw,
  'normalized'=>$norm,
  'digits'=>$digits,
  'table'=>$inv_table,
  'case'=>$case,
  'item'=>$out_item
]);
