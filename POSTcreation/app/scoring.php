<?php
require_once __DIR__ . '/schemas.php';

function risk_from_score(float $pct): string {
  if ($pct >= 70.0) return 'VERT';
  if ($pct >= 50.0) return 'ORANGE';
  return 'ROUGE';
}

function compute_weighted_score(int $level, array $post, array &$outData): array {
  $schemas = consulting_schemas();
  $def = $schemas[$level] ?? null;
  $sumW = 0.0;
  $sumWV = 0.0;

  $outData = $outData ?: [];

  // Meta fields
  foreach (($def['meta'] ?? []) as $f) {
    $k = $f['key'];
    $outData[$k] = isset($post[$k]) ? trim((string)$post[$k]) : '';
  }

  // Score questions
  foreach (($def['sections'] ?? []) as $section => $qs) {
    foreach ($qs as $q) {
      $k = $q['key'];
      $w = (float)($q['weight'] ?? 1.0);
      $v = isset($post[$k]) ? (int)$post[$k] : 0;
      if ($v < 0) $v = 0;
      if ($v > 4) $v = 4;
      $outData[$k] = $v;
      $sumW += $w;
      $sumWV += $w * $v;
    }
  }

  // Notes
  $outData['notes'] = isset($post['notes']) ? trim((string)$post['notes']) : '';

  $pct = ($sumW > 0) ? round(($sumWV / ($sumW * 4.0)) * 100.0, 1) : 0.0;
  $risk = risk_from_score($pct);
  return [$pct, $risk];
}
