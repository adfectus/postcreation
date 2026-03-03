<?php
require_once __DIR__ . '/../app/repo.php';
ensure_schema();
header('Content-Type: text/plain; charset=utf-8');
echo "OK: inventory_items ready.\n";
