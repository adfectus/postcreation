<?php
// Inventory item details page (shows item + linked case info)
$root = __DIR__ . '/..';
if (file_exists($root . '/app/bootstrap.php')) {
    require_once $root . '/app/bootstrap.php';
} else {
    if (file_exists($root . '/app/db.php')) { require_once $root . '/app/db.php'; }
    if (file_exists($root . '/app/repo.php')) { require_once $root . '/app/repo.php'; }
}

function pc_db() {
    // Try common helpers first.
    if (function_exists('db')) {
        try { return db(); } catch (Throwable $e) { /* fallthrough */ }
    }
    if (isset($GLOBALS['DB']) && $GLOBALS['DB'] instanceof PDO) return $GLOBALS['DB'];

    $path = __DIR__ . '/../data/app.sqlite';
    $pdo = new PDO('sqlite:' . $path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    return $pdo;
}

function pc_table_exists(PDO $pdo, $table) {
    $st = $pdo->prepare("SELECT name FROM sqlite_master WHERE type='table' AND name=?");
    $st->execute([$table]);
    return (bool)$st->fetchColumn();
}

function pc_table_info(PDO $pdo, $table) {
    $cols = [];
    try {
        $rows = $pdo->query("PRAGMA table_info(\"$table\")")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) { $cols[$r['name']] = $r; }
    } catch (Throwable $e) {
        // ignore
    }
    return $cols;
}

function pc_first_existing(PDO $pdo, $tableCandidates) {
    foreach ($tableCandidates as $t) {
        if (pc_table_exists($pdo, $t)) return $t;
    }
    return null;
}

function pc_pick_col(array $cols, array $candidates) {
    foreach ($candidates as $c) {
        if (isset($cols[$c])) return $c;
    }
    return null;
}

$pdo = pc_db();

$invTable = pc_first_existing($pdo, ['inventory', 'inventory_items', 'consult2_inventory', 'consult2_assets']);
if (!$invTable) {
    http_response_code(500);
    echo 'Inventory table not found.';
    exit;
}

$invCols = pc_table_info($pdo, $invTable);
$idCol = pc_pick_col($invCols, ['id', 'inv_id', 'inventory_id']);
$caseIdCol = pc_pick_col($invCols, ['case_id', 'caseId', 'dossier_id', 'project_id']);
$codeCol = pc_pick_col($invCols, ['inventory_code', 'code', 'barcode', 'serial_code', 'inv_code']);
$nameCol = pc_pick_col($invCols, ['name', 'item_name', 'label', 'designation', 'materiel', 'equipment_name']);
$photoCol = pc_pick_col($invCols, ['photo_path', 'photo', 'image_path', 'image', 'picture', 'photo_url']);

$item = null;
$lookupBy = null;

$id = isset($_GET['id']) ? trim($_GET['id']) : '';
$code = isset($_GET['code']) ? trim($_GET['code']) : '';
if ($id !== '' && $idCol) {
    $lookupBy = 'id';
    $st = $pdo->prepare("SELECT * FROM \"$invTable\" WHERE \"$idCol\" = ? LIMIT 1");
    $st->execute([$id]);
    $item = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}
if (!$item && $code !== '' && $codeCol) {
    $lookupBy = 'code';
    // Try exact first
    $st = $pdo->prepare("SELECT * FROM \"$invTable\" WHERE \"$codeCol\" = ? LIMIT 1");
    $st->execute([$code]);
    $item = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    // Try normalized digits (if code numeric)
    if (!$item) {
        $norm = preg_replace('/\D+/', '', $code);
        if ($norm !== '' && $norm !== $code) {
            $st = $pdo->prepare("SELECT * FROM \"$invTable\" WHERE REPLACE(REPLACE(REPLACE(\"$codeCol\", ' ', ''), '-', ''), '_', '') = ? LIMIT 1");
            $st->execute([$norm]);
            $item = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        }
    }
}

if (!$item) {
    http_response_code(404);
    echo 'Item not found.';
    exit;
}

$case = null;
$caseTable = pc_table_exists($pdo, 'cases') ? 'cases' : null;
if ($caseTable && $caseIdCol && isset($item[$caseIdCol])) {
    $caseId = $item[$caseIdCol];
    $caseCols = pc_table_info($pdo, $caseTable);
    $caseIdPk = pc_pick_col($caseCols, ['id', 'case_id']);
    if ($caseIdPk) {
        $st = $pdo->prepare("SELECT * FROM \"$caseTable\" WHERE \"$caseIdPk\" = ? LIMIT 1");
        $st->execute([$caseId]);
        $case = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}

function pc_asset_url($path) {
    if (!$path) return '';
    $p = trim($path);
    $p = str_replace('\\', '/', $p);
    // remove leading public/
    if (strpos($p, 'public/') === 0) $p = substr($p, 7);
    // ensure no ../
    $p = ltrim($p, '/');
    return $p;
}

$css = file_exists(__DIR__ . '/assets/app.css') ? 'assets/app.css' : null;
$title = 'Inventaire - Details';

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$caseTitle = '';
$caseAddress = '';
$caseOwner = '';
$caseProject = '';
if ($case) {
    $caseOwner = $case['owner_name'] ?? $case['beneficiary_name'] ?? $case['porteur'] ?? $case['beneficiary'] ?? '';
    $caseProject = $case['project_name'] ?? $case['project'] ?? $case['name'] ?? '';
    $caseAddress = $case['address'] ?? $case['project_address'] ?? $case['adresse'] ?? '';
    $caseTitle = trim($caseOwner . ' - ' . $caseProject);
}

$itemCode = ($codeCol && isset($item[$codeCol])) ? $item[$codeCol] : ($code ?: '');
$itemName = ($nameCol && isset($item[$nameCol])) ? $item[$nameCol] : '';
$itemPhoto = ($photoCol && isset($item[$photoCol])) ? $item[$photoCol] : '';
$itemPhotoUrl = pc_asset_url($itemPhoto);

?><!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo h($title); ?></title>
  <?php if ($css): ?><link rel="stylesheet" href="<?php echo h($css); ?>"><?php endif; ?>
  <style>
    body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; background:#f6f8fb; margin:0; }
    .wrap { max-width: 980px; margin: 24px auto; padding: 0 16px; }
    .card { background:#fff; border:1px solid #e7eaf0; border-radius: 14px; box-shadow: 0 6px 18px rgba(15,23,42,.05); }
    .hdr { padding: 16px 18px; border-bottom:1px solid #eef2f7; }
    .hdr h1 { margin:0; font-size: 18px; }
    .sub { color:#667085; font-size: 13px; margin-top: 4px; }
    .body { padding: 16px 18px; display:grid; grid-template-columns: 320px 1fr; gap: 16px; }
    @media (max-width: 860px) { .body { grid-template-columns: 1fr; } }
    .imgbox { width:100%; height:240px; border:1px dashed #d0d5dd; border-radius: 12px; background:#fafafa; display:flex; align-items:center; justify-content:center; overflow:hidden; }
    .imgbox img { width:100%; height:100%; object-fit: cover; }
    .kv { width:100%; border-collapse: collapse; }
    .kv th, .kv td { padding: 10px 10px; border-bottom:1px solid #eef2f7; vertical-align: top; }
    .kv th { width: 220px; color:#475467; font-weight: 600; text-align:left; }
    .btnrow { padding: 0 18px 18px; display:flex; gap:10px; flex-wrap:wrap; }
    .btn { display:inline-block; padding: 10px 12px; border-radius: 10px; border: 1px solid #d0d5dd; background:#fff; color:#101828; text-decoration:none; font-weight:600; font-size: 13px; }
    .btn.primary { background:#2563eb; border-color:#2563eb; color:#fff; }
  </style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <div class="hdr">
      <h1><?php echo h($caseTitle ?: 'Fiche materiel'); ?></h1>
      <div class="sub">
        <?php if ($caseAddress): ?>Adresse: <?php echo h($caseAddress); ?><?php endif; ?>
        <?php if ($case && ($case['province_code'] ?? null)): ?> | Province: <?php echo h($case['province_code']); ?><?php endif; ?>
        <?php if ($lookupBy): ?> | Lookup: <?php echo h($lookupBy); ?><?php endif; ?>
      </div>
    </div>

    <div class="body">
      <div>
        <div class="imgbox">
          <?php if ($itemPhotoUrl): ?>
            <img src="<?php echo h($itemPhotoUrl); ?>" alt="photo">
          <?php else: ?>
            <div style="color:#98a2b3; font-size:13px; padding:12px; text-align:center;">Aucune photo associee</div>
          <?php endif; ?>
        </div>
      </div>
      <div>
        <table class="kv">
          <?php if ($itemCode): ?>
          <tr><th>Code inventaire</th><td><?php echo h($itemCode); ?></td></tr>
          <?php endif; ?>
          <?php if ($itemName): ?>
          <tr><th>Designation</th><td><?php echo h($itemName); ?></td></tr>
          <?php endif; ?>

          <?php
          // Show common fields first
          $skip = array_filter([$idCol, $caseIdCol, $codeCol, $nameCol, $photoCol]);
          $preferred = ['brand','model','serial_number','purchase_date','supplier','cost','notes','status','location','warranty'];
          foreach ($preferred as $p) {
              if (isset($invCols[$p]) && isset($item[$p]) && $item[$p] !== '' && !in_array($p, $skip, true)) {
                  echo '<tr><th>' . h(ucwords(str_replace('_',' ',$p))) . '</th><td>' . h($item[$p]) . '</td></tr>';
              }
          }

          // Then all remaining fields
          foreach ($item as $k => $v) {
              if (in_array($k, $skip, true)) continue;
              if ($v === null || $v === '') continue;
              if (in_array($k, $preferred, true)) continue;
              echo '<tr><th>' . h(ucwords(str_replace('_',' ',$k))) . '</th><td>' . h($v) . '</td></tr>';
          }
          ?>
        </table>
      </div>
    </div>

    <div class="btnrow">
      <?php if ($case && isset($case['id'])): ?>
        <a class="btn primary" href="case_view.php?id=<?php echo h($case['id']); ?>">Ouvrir le dossier</a>
      <?php endif; ?>
      <a class="btn" href="inventory_scan.php">Retour au scan</a>
    </div>
  </div>
</div>
</body>
</html>
