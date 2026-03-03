<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/../app/pdf_helpers.php';

$case_id = (int)($_GET['case_id'] ?? 0);
$case = case_get($case_id);
if (!$case) { http_response_code(404); echo 'Dossier introuvable'; exit; }

$schemas = consulting_schemas();

// Collect scores upfront for a synthèse page
$scores = [];
for ($level=1; $level<=5; $level++) {
  $row = consult_decode(consult_latest($level, $case_id));
  $scores[$level] = [
    'pct' => (float)($row['score_pct'] ?? 0),
    'risk'=> (string)($row['risk'] ?? ''),
    'has' => $row ? true : false,
  ];
}

$meta = [
  'Dossier' => '#' . $case_id,
  'Porteur' => $case['beneficiary_name'],
  'Projet' => $case['project_name'],
  'Date' => date('Y-m-d'),
];

$pdf = pdf_new_doc('Rapport global – Post-création (Consulting 1 à 5)', $meta);
$y = 770;

// Page synthèse (scores)
pdf_section($pdf, $y, 'Synthèse exécutive');
$overall = 0.0; $n = 0;
foreach ($scores as $lvl=>$s) { if ($s['has']) { $overall += $s['pct']; $n++; } }
$overall = ($n>0) ? round($overall/$n, 1) : 0.0;
$globalRisk = ($overall >= 70) ? 'VERT' : (($overall >= 45) ? 'ORANGE' : 'ROUGE');
pdf_score_badge($pdf, 400, 742, $overall, $globalRisk);

$pdf->setFont(10);
$pdf->setRGB(pdf_theme()['muted'][0], pdf_theme()['muted'][1], pdf_theme()['muted'][2]);
$pdf->textWrap(46, $y, 505, 13,
  "Cette synthèse consolide les constats des 5 niveaux de consulting (signalétique, structuration, continuité/besoins, finances & performance, management & développement).",
  10
);
$y -= 30;

// Bar chart of levels
$items = [];
for ($level=1; $level<=5; $level++) {
  $t = $schemas[$level]['title'] ?? ('Consulting ' . $level);
  $pct = $scores[$level]['pct'];
  $risk= strtoupper(trim($scores[$level]['risk']));
  $c = pdf_theme()['accent'];
  if ($risk === 'VERT') $c = pdf_theme()['green'];
  if ($risk === 'ORANGE') $c = pdf_theme()['orange'];
  if ($risk === 'ROUGE') $c = pdf_theme()['red'];
  $items[] = ['label'=>$t, 'value'=>number_format($pct,1,',',' ') . ' %', 'ratio'=>min(1.0, max(0.0, $pct/100.0)), 'color'=>$c];
}
pdf_kpi_block($pdf, $y, ['items'=>$items]);

// Detail sections per consulting
for ($level=1; $level<=5; $level++) {
  $row = consult_decode(consult_latest($level, $case_id));
  $title = $schemas[$level]['title'] ?? ('Consulting ' . $level);
  pdf_section($pdf, $y, $title);

  if (!$row) {
    $pdf->setRGB(pdf_theme()['muted'][0], pdf_theme()['muted'][1], pdf_theme()['muted'][2]);
    $pdf->setFont(10);
    $pdf->text(46, $y, 'Non renseigné.');
    $y -= 16;
    continue;
  }

  pdf_score_badge($pdf, 400, $y+18, (float)$row['score_pct'], (string)$row['risk']);
  $data = $row['data'] ?? [];

  // Meta snapshot
  $metaRows = [];
  foreach (($schemas[$level]['meta'] ?? []) as $f) {
    $k = $f['key'];
    $v = trim((string)($data[$k] ?? ''));
    if ($v !== '') $metaRows[$f['label']] = $v;
    if (count($metaRows) >= 10) break;
  }
  if (!empty($metaRows)) {
    pdf_kv($pdf, $y, $metaRows);
  }

  // Special: level 4 KPI mini-synthèse (if available)
  if ($level === 4) {
    $getNum = function(string $k) use ($data): float {
      $v = trim((string)($data[$k] ?? ''));
      $v = str_replace([' ', "\u{00A0}"], '', $v);
      $v = str_replace(',', '.', $v);
      return is_numeric($v) ? (float)$v : 0.0;
    };
    $taux = $getNum('kpi_taux_mcv');
    $margeNette = $getNum('kpi_marge_nette');
    $runway = $getNum('kpi_runway_mois');
    $pm_jours = $getNum('kpi_point_mort_jours');

    $items2 = [];
    $items2[] = ['label'=>'Taux MCV', 'value'=>number_format($taux*100,1,',',' ') . ' %', 'ratio'=>min(1.0, max(0.0, $taux/0.60)), 'color'=>($taux>=0.35?pdf_theme()['green']:(($taux>=0.20)?pdf_theme()['orange']:pdf_theme()['red']))];
    $items2[] = ['label'=>'Marge nette', 'value'=>number_format($margeNette*100,1,',',' ') . ' %', 'ratio'=>min(1.0, max(0.0, $margeNette/0.25)), 'color'=>($margeNette>=0.12?pdf_theme()['green']:(($margeNette>=0.05)?pdf_theme()['orange']:pdf_theme()['red']))];
    $items2[] = ['label'=>'Runway', 'value'=>number_format($runway,1,',',' ') . ' mois', 'ratio'=>min(1.0, max(0.0, $runway/6.0)), 'color'=>($runway>=3?pdf_theme()['green']:(($runway>=1.5)?pdf_theme()['orange']:pdf_theme()['red']))];
    $b = ($pm_jours>0)?$pm_jours:180.0;
    $items2[] = ['label'=>'Point mort (jours)', 'value'=>number_format($pm_jours,1,',',' ') . ' j', 'ratio'=>1.0-min(1.0, max(0.0, $b/180.0)), 'color'=>($b<=60?pdf_theme()['green']:(($b<=120)?pdf_theme()['orange']:pdf_theme()['red']))];

    if ($y < 220) { pdf_add_page($pdf); $y = 770; }
    pdf_kpi_block($pdf, $y, ['items'=>$items2]);
  }

  // Notes (short)
  $notes = trim((string)($data['notes'] ?? ''));
  if ($notes !== '') {
    pdf_section($pdf, $y, 'Notes & recommandations');
    $pdf->setRGB(pdf_theme()['ink'][0], pdf_theme()['ink'][1], pdf_theme()['ink'][2]);
    $pdf->setFont(10);
    $y = $pdf->textWrap(46, $y, 505, 13, $notes, 10);
    $y -= 8;
  }
}

// PC d’actions
pdf_section($pdf, $y, 'Plan & journal d’actions (PC d’actions)');
$actions = action_list_by_case($case_id);
pdf_actions($pdf, $y, $actions);

$pdf->output('rapport_global_case_' . $case_id . '.pdf');
