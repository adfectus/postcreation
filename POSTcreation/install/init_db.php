<?php
require_once __DIR__ . '/../app/repo.php';
ensure_schema();
user_seed_admin();
header('Content-Type: text/plain; charset=utf-8');
echo "OK: DB initialisée.\n";
echo "Admin: admin / admin123 (à changer)\n";
