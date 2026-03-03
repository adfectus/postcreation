<?php
// One-time patcher: appends consult3 schema extension include to app/schemas.php safely.
$schemasPath = __DIR__ . '/../app/schemas.php';
$extIncludeLine = "require_once __DIR__ . '/consult3_schema_ext.php';";
$extApplyLine   = "if (function_exists('postcreation_extend_consult3_schema')) { postcreation_extend_consult3_schema($SCHEMAS); }";

header('Content-Type: text/plain; charset=utf-8');

if (!file_exists($schemasPath)) {
    echo "ERROR: app/schemas.php introuvable. Chemin: $schemasPath\n";
    exit;
}

$code = file_get_contents($schemasPath);
if ($code === false) {
    echo "ERROR: Impossible de lire app/schemas.php\n";
    exit;
}

$already = (strpos($code, 'consult3_schema_ext.php') !== false);
if (!$already) {
    $backup = $schemasPath . '.bak_' . date('Ymd_His');
    @copy($schemasPath, $backup);

    $insertion = "\n\n// --- Consulting 3 extension (added by patch_consult3_schema.php) ---\n$extIncludeLine\n$extApplyLine\n// --- end extension ---\n";
    if (preg_match('/\?>\s*$/', $code)) {
        $code = preg_replace('/\?>\s*$/', $insertion . "\n?>", $code);
    } else {
        $code .= $insertion;
    }

    file_put_contents($schemasPath, $code);
    echo "OK: Extension ajoutée.\nBackup: " . basename($backup) . "\n";
} else {
    echo "OK: Extension déjà présente, aucune modification.\n";
}

echo "Ensuite: recharge consult3_edit.php et vérifie les nouveaux champs.\n";
?>