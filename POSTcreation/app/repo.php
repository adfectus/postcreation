<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/schemas.php';
require_once __DIR__ . '/scoring.php';

function now_iso(): string { return date('Y-m-d H:i:s'); }

function ensure_schema(): void {
  $pdo = db();

  // Users
  $pdo->exec("CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'admin',
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
  )");

  // Cases (dossiers)
  $pdo->exec("CREATE TABLE IF NOT EXISTS cases (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    beneficiary_name TEXT NOT NULL,
    project_name TEXT NOT NULL,
    form_type TEXT DEFAULT '',
    phone TEXT DEFAULT '',
    email TEXT DEFAULT '',
    address TEXT DEFAULT '',
    gps_lat TEXT DEFAULT '',
    gps_lng TEXT DEFAULT '',
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
  )");

  // Upgrade legacy DBs (add missing columns)
  $caseCols = [
    'beneficiary_name' => "TEXT DEFAULT ''",
    'project_name'     => "TEXT DEFAULT ''",
    'form_type'        => "TEXT DEFAULT ''",
    'phone'            => "TEXT DEFAULT ''",
    'email'            => "TEXT DEFAULT ''",
    'address'          => "TEXT DEFAULT ''",
    'gps_lat'          => "TEXT DEFAULT ''",
    'gps_lng'          => "TEXT DEFAULT ''",
    'created_at'       => "TEXT DEFAULT ''",
    'updated_at'       => "TEXT DEFAULT ''",
  ];
  foreach ($caseCols as $c => $t) { db_add_column_if_missing('cases', $c, $t); }

  // Consulting data (JSON)
  for ($level=1; $level<=5; $level++) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS consult$level (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      case_id INTEGER NOT NULL,
      data_json TEXT NOT NULL,
      score_pct REAL NOT NULL DEFAULT 0,
      risk TEXT NOT NULL DEFAULT '',
      created_at TEXT NOT NULL,
      updated_at TEXT NOT NULL,
      FOREIGN KEY(case_id) REFERENCES cases(id) ON DELETE CASCADE
    )");
    $consultCols = [
      'case_id' => 'INTEGER',
      'data_json' => "TEXT DEFAULT '{}'",
      'score_pct' => 'REAL DEFAULT 0',
      'risk' => "TEXT DEFAULT ''",
      'created_at' => "TEXT DEFAULT ''",
      'updated_at' => "TEXT DEFAULT ''",
    ];
    foreach ($consultCols as $c => $t) { db_add_column_if_missing("consult$level", $c, $t); }
  }

  // Actions (journal)
  $pdo->exec("CREATE TABLE IF NOT EXISTS actions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    case_id INTEGER NOT NULL,
    type TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'Planifiée',
    planned_date TEXT DEFAULT '',
    done_date TEXT DEFAULT '',
    location TEXT DEFAULT '',
    participants TEXT DEFAULT '',
    subject TEXT DEFAULT '',
    constatation TEXT DEFAULT '',
    observation TEXT DEFAULT '',
    next_step TEXT DEFAULT '',
    attachments_json TEXT DEFAULT '[]',
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL,
    FOREIGN KEY(case_id) REFERENCES cases(id) ON DELETE CASCADE
  )");
  $actionCols = [
    'case_id' => 'INTEGER',
    'type' => "TEXT DEFAULT ''",
    'status' => "TEXT DEFAULT 'Planifiée'",
    'planned_date' => "TEXT DEFAULT ''",
    'done_date' => "TEXT DEFAULT ''",
    'location' => "TEXT DEFAULT ''",
    'participants' => "TEXT DEFAULT ''",
    'subject' => "TEXT DEFAULT ''",
    'constatation' => "TEXT DEFAULT ''",
    'observation' => "TEXT DEFAULT ''",
    'next_step' => "TEXT DEFAULT ''",
    'attachments_json' => "TEXT DEFAULT '[]'",
    'created_at' => "TEXT DEFAULT ''",
    'updated_at' => "TEXT DEFAULT ''",
  ];
  foreach ($actionCols as $c => $t) { db_add_column_if_missing('actions', $c, $t); }

  // Inventory items (Consulting 2)
  $pdo->exec("CREATE TABLE IF NOT EXISTS inventory_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    case_id INTEGER NOT NULL,
    province_code TEXT NOT NULL DEFAULT '000',
    project_code TEXT NOT NULL DEFAULT '',
    serial_no INTEGER NOT NULL DEFAULT 1,
    inventory_code TEXT NOT NULL UNIQUE,
    item_name TEXT NOT NULL DEFAULT '',
    category TEXT DEFAULT '',
    brand TEXT DEFAULT '',
    model TEXT DEFAULT '',
    supplier TEXT DEFAULT '',
    buyer TEXT DEFAULT '',
    purchase_date TEXT DEFAULT '',
    purchase_price REAL DEFAULT 0,
    notes TEXT DEFAULT '',
    photo_path TEXT DEFAULT '',
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL,
    FOREIGN KEY(case_id) REFERENCES cases(id) ON DELETE CASCADE
  )");
  $invCols = [
    'case_id' => 'INTEGER',
    'province_code' => "TEXT DEFAULT '000'",
    'project_code' => "TEXT DEFAULT ''",
    'serial_no' => 'INTEGER DEFAULT 1',
    'inventory_code' => "TEXT DEFAULT ''",
    'item_name' => "TEXT DEFAULT ''",
    'category' => "TEXT DEFAULT ''",
    'brand' => "TEXT DEFAULT ''",
    'model' => "TEXT DEFAULT ''",
    'supplier' => "TEXT DEFAULT ''",
    'buyer' => "TEXT DEFAULT ''",
    'purchase_date' => "TEXT DEFAULT ''",
    'purchase_price' => 'REAL DEFAULT 0',
    'notes' => "TEXT DEFAULT ''",
    'photo_path' => "TEXT DEFAULT ''",
    'created_at' => "TEXT DEFAULT ''",
    'updated_at' => "TEXT DEFAULT ''",
  ];
  foreach ($invCols as $c => $t) { db_add_column_if_missing('inventory_items', $c, $t); }
}

// ===== Inventory (Consulting 2) =====
function inventory_project_code(int $case_id): string {
  // Default: dossier id padded to 4 digits
  return str_pad((string)$case_id, 4, '0', STR_PAD_LEFT);
}

function inventory_next_serial(int $case_id): int {
  ensure_schema();
  $stmt = db()->prepare('SELECT COALESCE(MAX(serial_no),0) AS m FROM inventory_items WHERE case_id=?');
  $stmt->execute([$case_id]);
  $m = (int)($stmt->fetch()['m'] ?? 0);
  return $m + 1;
}

function inventory_build_code(string $province_code, string $project_code, int $serial_no): string {
  $prov = preg_replace('/\D+/', '', $province_code);
  $prov = str_pad(substr($prov, 0, 3), 3, '0', STR_PAD_LEFT);
  $proj = preg_replace('/\D+/', '', $project_code);
  $proj = str_pad(substr($proj, 0, 4), 4, '0', STR_PAD_LEFT);
  $ser  = str_pad((string)$serial_no, 4, '0', STR_PAD_LEFT);
  return $prov . $proj . $ser;
}

function inventory_create(int $case_id, array $p): int {
  ensure_schema();
  $pdo = db();
  $now = now_iso();

  $province = (string)($p['province_code'] ?? '000');
  $project_code = inventory_project_code($case_id);
  $serial = inventory_next_serial($case_id);
  $code = inventory_build_code($province, $project_code, $serial);

  $stmt = $pdo->prepare('INSERT INTO inventory_items (case_id, province_code, project_code, serial_no, inventory_code, item_name, category, brand, model, supplier, buyer, purchase_date, purchase_price, notes, photo_path, created_at, updated_at)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
  $stmt->execute([
    $case_id,
    $province,
    $project_code,
    $serial,
    $code,
    trim((string)($p['item_name'] ?? '')),
    trim((string)($p['category'] ?? '')),
    trim((string)($p['brand'] ?? '')),
    trim((string)($p['model'] ?? '')),
    trim((string)($p['supplier'] ?? '')),
    trim((string)($p['buyer'] ?? '')),
    trim((string)($p['purchase_date'] ?? '')),
    (float)($p['purchase_price'] ?? 0),
    trim((string)($p['notes'] ?? '')),
    trim((string)($p['photo_path'] ?? '')),
    $now,
    $now,
  ]);
  return (int)$pdo->lastInsertId();
}

function inventory_update(int $id, array $p): void {
  ensure_schema();
  $pdo = db();
  $now = now_iso();
  $stmt = $pdo->prepare('UPDATE inventory_items SET item_name=?, category=?, brand=?, model=?, supplier=?, buyer=?, purchase_date=?, purchase_price=?, notes=?, photo_path=?, updated_at=? WHERE id=?');
  $stmt->execute([
    trim((string)($p['item_name'] ?? '')),
    trim((string)($p['category'] ?? '')),
    trim((string)($p['brand'] ?? '')),
    trim((string)($p['model'] ?? '')),
    trim((string)($p['supplier'] ?? '')),
    trim((string)($p['buyer'] ?? '')),
    trim((string)($p['purchase_date'] ?? '')),
    (float)($p['purchase_price'] ?? 0),
    trim((string)($p['notes'] ?? '')),
    trim((string)($p['photo_path'] ?? '')),
    $now,
    $id,
  ]);
}

function inventory_list_by_case(int $case_id): array {
  ensure_schema();
  $stmt = db()->prepare('SELECT * FROM inventory_items WHERE case_id=? ORDER BY id DESC');
  $stmt->execute([$case_id]);
  return $stmt->fetchAll();
}

function inventory_get(int $id): ?array {
  ensure_schema();
  $stmt = db()->prepare('SELECT * FROM inventory_items WHERE id=?');
  $stmt->execute([$id]);
  $r = $stmt->fetch();
  return $r ?: null;
}

function inventory_delete(int $id): void {
  ensure_schema();
  $stmt = db()->prepare('DELETE FROM inventory_items WHERE id=?');
  $stmt->execute([$id]);
}

function inventory_lookup_by_code(string $code): ?array {
  ensure_schema();
  $code = preg_replace('/\D+/', '', $code);
  $stmt = db()->prepare('SELECT * FROM inventory_items WHERE inventory_code=? LIMIT 1');
  $stmt->execute([$code]);
  $r = $stmt->fetch();
  return $r ?: null;
}

// ===== Users (Auth) =====
function user_seed_admin(): void {
  ensure_schema();
  $pdo = db();
  $exists = $pdo->query("SELECT COUNT(*) AS c FROM users")->fetch();
  if ((int)($exists['c'] ?? 0) > 0) return;
  $now = now_iso();
  $stmt = $pdo->prepare('INSERT INTO users (username,password_hash,role,created_at,updated_at) VALUES (?,?,?,?,?)');
  $stmt->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT), 'admin', $now, $now]);
}

function user_get(int $id): ?array {
  ensure_schema();
  $stmt = db()->prepare('SELECT * FROM users WHERE id=?');
  $stmt->execute([$id]);
  $r = $stmt->fetch();
  return $r ?: null;
}

function user_get_by_username(string $username): ?array {
  ensure_schema();
  $stmt = db()->prepare('SELECT * FROM users WHERE username=?');
  $stmt->execute([$username]);
  $r = $stmt->fetch();
  return $r ?: null;
}

// ===== Cases =====
function case_create(array $p): int {
  ensure_schema();
  $pdo = db();
  $now = now_iso();

  // Backward compatibility: accept owner_name etc.
  $beneficiary = trim((string)($p['beneficiary_name'] ?? ($p['owner_name'] ?? '')));
  $project = trim((string)($p['project_name'] ?? ($p['project'] ?? '')));

  if ($beneficiary === '') $beneficiary = '—';
  if ($project === '') $project = '—';

  $stmt = $pdo->prepare('INSERT INTO cases (beneficiary_name, project_name, form_type, phone, email, address, gps_lat, gps_lng, created_at, updated_at)
    VALUES (:beneficiary_name,:project_name,:form_type,:phone,:email,:address,:gps_lat,:gps_lng,:created_at,:updated_at)');
  $stmt->execute([
    ':beneficiary_name' => $beneficiary,
    ':project_name' => $project,
    ':form_type' => trim((string)($p['form_type'] ?? '')),
    ':phone' => trim((string)($p['phone'] ?? '')),
    ':email' => trim((string)($p['email'] ?? '')),
    ':address' => trim((string)($p['address'] ?? '')),
    ':gps_lat' => trim((string)($p['gps_lat'] ?? '')),
    ':gps_lng' => trim((string)($p['gps_lng'] ?? '')),
    ':created_at' => $now,
    ':updated_at' => $now,
  ]);
  return (int)$pdo->lastInsertId();
}

function case_list(): array {
  ensure_schema();
  return db()->query('SELECT * FROM cases ORDER BY id DESC')->fetchAll();
}

function case_get(int $id): ?array {
  ensure_schema();
  $stmt = db()->prepare('SELECT * FROM cases WHERE id=?');
  $stmt->execute([$id]);
  $r = $stmt->fetch();
  return $r ?: null;
}

function case_update(int $id, array $p): void {
  ensure_schema();
  $pdo = db();
  $now = now_iso();
  $stmt = $pdo->prepare('UPDATE cases SET beneficiary_name=?, project_name=?, form_type=?, phone=?, email=?, address=?, gps_lat=?, gps_lng=?, updated_at=? WHERE id=?');
  $stmt->execute([
    trim((string)($p['beneficiary_name'] ?? '')),
    trim((string)($p['project_name'] ?? '')),
    trim((string)($p['form_type'] ?? '')),
    trim((string)($p['phone'] ?? '')),
    trim((string)($p['email'] ?? '')),
    trim((string)($p['address'] ?? '')),
    trim((string)($p['gps_lat'] ?? '')),
    trim((string)($p['gps_lng'] ?? '')),
    $now,
    $id,
  ]);
}

// ===== Consulting =====
function consult_latest(int $level, int $case_id): ?array {
  ensure_schema();
  $stmt = db()->prepare("SELECT * FROM consult$level WHERE case_id=? ORDER BY id DESC LIMIT 1");
  $stmt->execute([$case_id]);
  $r = $stmt->fetch();
  return $r ?: null;
}

function consult_decode(?array $row): ?array {
  if (!$row) return null;
  $row['data'] = json_decode($row['data_json'] ?? '{}', true) ?: [];
  return $row;
}

function consult_compute_from_post(int $level, array $post): array {
  $data = [];
  [$pct, $risk] = compute_weighted_score($level, $post, $data);
  return [$data, $pct, $risk];
}

function consult_save(int $level, int $case_id, array $data, float $pct, string $risk): int {
  ensure_schema();
  $pdo = db();
  $now = now_iso();
  $existing = consult_latest($level, $case_id);
  if ($existing) {
    $stmt = $pdo->prepare("UPDATE consult$level SET data_json=?, score_pct=?, risk=?, updated_at=? WHERE id=?");
    $stmt->execute([json_encode($data, JSON_UNESCAPED_UNICODE), $pct, $risk, $now, (int)$existing['id']]);
    return (int)$existing['id'];
  }
  $stmt = $pdo->prepare("INSERT INTO consult$level (case_id,data_json,score_pct,risk,created_at,updated_at) VALUES (?,?,?,?,?,?)");
  $stmt->execute([$case_id, json_encode($data, JSON_UNESCAPED_UNICODE), $pct, $risk, $now, $now]);
  return (int)$pdo->lastInsertId();
}

// ===== Actions =====
function action_list_by_case(int $case_id): array {
  ensure_schema();
  $stmt = db()->prepare('SELECT * FROM actions WHERE case_id=? ORDER BY COALESCE(done_date, planned_date) DESC, id DESC');
  $stmt->execute([$case_id]);
  return $stmt->fetchAll();
}

function action_list_all(): array {
  ensure_schema();
  return db()->query('SELECT * FROM actions ORDER BY COALESCE(done_date, planned_date) DESC, id DESC')->fetchAll();
}

function action_get(int $id): ?array {
  ensure_schema();
  $stmt = db()->prepare('SELECT * FROM actions WHERE id=?');
  $stmt->execute([$id]);
  $r = $stmt->fetch();
  return $r ?: null;
}

function action_create(int $case_id, array $p): int {
  ensure_schema();
  $pdo = db();
  $now = now_iso();
  $stmt = $pdo->prepare('INSERT INTO actions (case_id,type,status,planned_date,done_date,location,participants,subject,constatation,observation,next_step,attachments_json,created_at,updated_at)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
  $stmt->execute([
    $case_id,
    trim((string)($p['type'] ?? '')),
    trim((string)($p['status'] ?? 'Planifiée')),
    trim((string)($p['planned_date'] ?? '')),
    trim((string)($p['done_date'] ?? '')),
    trim((string)($p['location'] ?? '')),
    trim((string)($p['participants'] ?? '')),
    trim((string)($p['subject'] ?? '')),
    trim((string)($p['constatation'] ?? '')),
    trim((string)($p['observation'] ?? '')),
    trim((string)($p['next_step'] ?? '')),
    json_encode($p['attachments'] ?? [], JSON_UNESCAPED_UNICODE),
    $now,
    $now,
  ]);
  return (int)$pdo->lastInsertId();
}

function action_update(int $id, array $p): void {
  ensure_schema();
  $pdo = db();
  $now = now_iso();
  $stmt = $pdo->prepare('UPDATE actions SET type=?, status=?, planned_date=?, done_date=?, location=?, participants=?, subject=?, constatation=?, observation=?, next_step=?, attachments_json=?, updated_at=? WHERE id=?');
  $stmt->execute([
    trim((string)($p['type'] ?? '')),
    trim((string)($p['status'] ?? '')),
    trim((string)($p['planned_date'] ?? '')),
    trim((string)($p['done_date'] ?? '')),
    trim((string)($p['location'] ?? '')),
    trim((string)($p['participants'] ?? '')),
    trim((string)($p['subject'] ?? '')),
    trim((string)($p['constatation'] ?? '')),
    trim((string)($p['observation'] ?? '')),
    trim((string)($p['next_step'] ?? '')),
    json_encode($p['attachments'] ?? [], JSON_UNESCAPED_UNICODE),
    $now,
    $id,
  ]);
}
