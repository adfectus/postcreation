<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/../app/pdf_helpers.php';

$level = (int)($_GET['lvl'] ?? 0);
$case_id = (int)($_GET['case_id'] ?? 0);
$schemas = consulting_schemas();
if ($level < 1 || $level > 5 || !isset($schemas[$level])) { http_response_code(400); echo 'Niveau invalide'; exit; }
$case = case_get($case_id);
if (!$case) { http_response_code(404); echo 'Dossier introuvable'; exit; }
$row = consult_decode(consult_latest($level, $case_id));
$data = $row['data'] ?? [];
$title = $schemas[$level]['title'];

$meta = [
  'Dossier' => '#' . $case_id,
  'Projet' => $case['project_name'],
  'Bénéficiaire' => $case['beneficiary_name'],
  'Date' => date('Y-m-d'),
];
$pdf = pdf_new_doc($title, $meta);
$y = 770;
$pct = (float)($row['score_pct'] ?? 0);
$risk = (string)($row['risk'] ?? '');
pdf_score_badge($pdf, 420, 810, $pct, $risk);

// Meta section
pdf_section($pdf, $y, 'Informations collectées');
$kv = [];
foreach (($schemas[$level]['meta'] ?? []) as $f) {
  $k = $f['key'];
  $lab = $f['label'];
  $v = trim((string)($data[$k] ?? ''));
  if ($v !== '') $kv[$lab] = $v;
}
if (!empty($kv)) pdf_kv($pdf, $y, $kv);
else { $pdf->setGray(0.25); $pdf->setFont(10); $pdf->text(46, $y, 'Non renseigné.'); $y -= 14; }

// KPI auto (level 4)
if ($level === 4) {
  // Prefer server-stored KPI values when available (most reliable)
  $getNum = function(string $k) use ($data): float {
    $v = trim((string)($data[$k] ?? ''));
    $v = str_replace([' ', "\u{00A0}"], '', $v);
    $v = str_replace(',', '.', $v);
    return is_numeric($v) ? (float)$v : 0.0;
  };

  $ca_m = $getNum('kpi_ca_mensuel_calc');
  if ($ca_m <= 0) $ca_m = $getNum('ca_mensuel');

  $mcv = $getNum('kpi_mcv');
  $taux = $getNum('kpi_taux_mcv');
  $rex = $getNum('kpi_rex');
  $margeNette = $getNum('kpi_marge_nette');
  $pm_ca = $getNum('kpi_point_mort_ca');
  $pm_jours = $getNum('kpi_point_mort_jours');
  $runway = $getNum('kpi_runway_mois');
  $bfr = $getNum('kpi_bfr');

  // Backward compatibility: if stored KPI absent, recompute from new schema keys
  if ($mcv == 0.0 && $taux == 0.0 && $rex == 0.0 && $pm_ca == 0.0) {
    $ca_j = $getNum('ca_journalier');
    $jours = $getNum('jours_ouvres_mois');
    $ca_m2 = $getNum('ca_mensuel');
    if ($ca_m2 <= 0 && $ca_j > 0 && $jours > 0) $ca_m2 = $ca_j * $jours;
    if ($ca_m <= 0) $ca_m = $ca_m2;

    $cv_pct = $getNum('cv_percent');
    $cv_montant = $getNum('cv_montant');
    $cv_detail = $getNum('cv_matieres') + $getNum('cv_emballage') + $getNum('cv_transport') + $getNum('cv_commissions') + $getNum('cv_autres');
    $cv = 0.0;
    if ($cv_pct > 0 && $ca_m > 0) $cv = $ca_m * ($cv_pct/100.0);
    elseif ($cv_montant > 0) $cv = $cv_montant;
    else $cv = $cv_detail;

    $cf = $getNum('cf_loyer') + $getNum('cf_salaires') + $getNum('cf_eau_elec') + $getNum('cf_internet') + $getNum('cf_autres');
    $treso = $getNum('tresorerie_dispo');
    $creances = $getNum('creances_clients');
    $dettes = $getNum('dettes_fournisseurs');
    $stock = $getNum('stock_valeur');

    $mcv = max(0.0, $ca_m - $cv);
    $taux = ($ca_m > 0) ? ($mcv / $ca_m) : 0.0;
    $rex = $mcv - $cf;
    $margeNette = ($ca_m > 0) ? ($rex / $ca_m) : 0.0;
    $pm_ca = ($taux > 0) ? ($cf / $taux) : 0.0;
    $pm_jours = ($ca_j > 0) ? ($pm_ca / $ca_j) : 0.0;
    $runway = ($cf > 0) ? ($treso / $cf) : 0.0;
    $bfr = ($creances + $stock - $dettes);
  }

  $fmtMAD = function(float $n): string { return number_format($n, 0, ',', ' ') . ' MAD'; };
  $fmtPct = function(float $n): string { return number_format($n*100.0, 1, ',', ' ') . ' %'; };
  $fmtNum = function(float $n): string { return number_format($n, 1, ',', ' '); };

  if ($y < 220) { pdf_add_page($pdf); $y = 770; }
  // KPI mini charts
  $items = [];

  // Taux MCV (0..60% scale)
  $ratio = min(1.0, max(0.0, $taux / 0.60));
  $color = ($taux >= 0.35) ? pdf_theme()['green'] : (($taux >= 0.20) ? pdf_theme()['orange'] : pdf_theme()['red']);
  $items[] = ['label'=>'Taux MCV', 'value'=>($ca_m>0 ? $fmtPct($taux) : '—'), 'ratio'=>$ratio, 'color'=>$color];

  // Marge nette (0..25%)
  $ratio = min(1.0, max(0.0, $margeNette / 0.25));
  $color = ($margeNette >= 0.12) ? pdf_theme()['green'] : (($margeNette >= 0.05) ? pdf_theme()['orange'] : pdf_theme()['red']);
  $items[] = ['label'=>'Marge nette', 'value'=>($ca_m>0 ? $fmtPct($margeNette) : '—'), 'ratio'=>$ratio, 'color'=>$color];

  // Runway (0..6 mois)
  $ratio = min(1.0, max(0.0, $runway / 6.0));
  $color = ($runway >= 3.0) ? pdf_theme()['green'] : (($runway >= 1.5) ? pdf_theme()['orange'] : pdf_theme()['red']);
  $items[] = ['label'=>'Runway trésorerie', 'value'=>($runway>0 ? $fmtNum($runway) . ' mois' : '—'), 'ratio'=>$ratio, 'color'=>$color];

  // Point mort jours (inverse: 0..180 j)
  $b = (is_finite($pm_jours) && $pm_jours > 0) ? $pm_jours : 180.0;
  $ratio = 1.0 - min(1.0, max(0.0, $b / 180.0));
  $color = ($b <= 60) ? pdf_theme()['green'] : (($b <= 120) ? pdf_theme()['orange'] : pdf_theme()['red']);
  $items[] = ['label'=>'Point mort (jours)', 'value'=>($pm_jours>0 ? $fmtNum($pm_jours) . ' j' : '—'), 'ratio'=>$ratio, 'color'=>$color];

  pdf_kpi_block($pdf, $y, ['items'=>$items]);

  // KPI details (table)
  pdf_section($pdf, $y, 'KPIs (détail)');
  $kvs = [
    'CA mensuel retenu' => ($ca_m > 0 ? $fmtMAD($ca_m) : '—'),
    'MCV (marge sur CV)' => $fmtMAD($mcv),
    'Résultat d’exploitation (RE)' => $fmtMAD($rex),
    'Point mort (CA)' => ($pm_ca > 0 ? $fmtMAD($pm_ca) : '—'),
    'BFR simplifié' => $fmtMAD($bfr),
  ];
  pdf_kv($pdf, $y, $kvs);
}


// Scoring section
pdf_section($pdf, $y, 'Scoring (0–4)');
$pdf->setFont(10);
$pdf->setGray(0.15);
foreach (($schemas[$level]['sections'] ?? []) as $sec => $qs) {
  if ($y < 90) { $pdf->addPage(); $y = 820; }
  $pdf->setGray(0.10);
  $pdf->setFont(11);
  $pdf->text(46, $y, $sec);
  $y -= 14;
  $pdf->setFont(10);
  foreach ($qs as $q) {
    $lab = $q['label'];
    $val = (int)($data[$q['key']] ?? 0);
    $w = (float)($q['weight'] ?? 1);
    $pdf->setGray(0.25);
    $pdf->text(50, $y, '• ' . $lab);
    $pdf->setGray(0.05);
    $pdf->text(520, $y, (string)$val . '/4');
    $y -= 12;
    if ($y < 90) { $pdf->addPage(); $y = 820; }
  }
  $y -= 4;
}

// Uploads list
if (!empty($schemas[$level]['uploads'] ?? [])) {
  pdf_section($pdf, $y, 'Preuves photos / pièces');
  $list = [];
  foreach ($schemas[$level]['uploads'] as $u) {
    $k = $u['key'];
    if (!empty($data['uploads'][$k])) {
      $list[$u['label']] = implode(', ', (array)$data['uploads'][$k]);
    }
  }
  if (!empty($list)) pdf_kv($pdf, $y, $list);
  else { $pdf->setGray(0.25); $pdf->setFont(10); $pdf->text(46, $y, 'Aucune preuve jointe.'); $y -= 14; }
}

// Notes
$notes = trim((string)($data['notes'] ?? ''));
if ($notes !== '') {
  pdf_section($pdf, $y, 'Notes & recommandations');
  $pdf->setGray(0.05);
  $pdf->setFont(10);
  $y = $pdf->textWrap(46, $y, 505, 12, $notes, 10);
  $y -= 6;
}

$pdf->output('consulting_'.$level.'_case_'.$case_id.'.pdf');
