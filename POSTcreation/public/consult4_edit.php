<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_ui.php';
require_login();

$case_id = (int)($_GET['case_id'] ?? 0);
$case = case_get($case_id);
if (!$case) { http_response_code(404); echo 'Dossier introuvable'; exit; }

// Load existing
$row = consult_decode(consult_latest(4, $case_id));
$data = $row['data'] ?? [];

function num($v): float {
  if ($v === null) return 0.0;
  $s = trim((string)$v);
  if ($s === '') return 0.0;
  // normalize french comma decimals
  $s = str_replace([' ', "\u00A0"], '', $s);
  $s = str_replace(',', '.', $s);
  return (float)$s;
}
function fmt_mad($x): string {
  if (!is_finite($x)) return '-';
  return number_format($x, 2, ',', ' ') . ' MAD';
}
function fmt_pct($x): string {
  if (!is_finite($x)) return '-';
  return number_format($x*100, 1, ',', ' ') . ' %';
}
function kpi_note_0_4(array $k): int {
  // Heuristic scoring based on: contribution margin rate, net margin, runway, breakeven days.
  // Designed to be stable and conservative.
  $tcm = $k['taux_mcv'] ?? 0.0;
  $net = $k['marge_nette'] ?? -1.0;
  $run = $k['runway_mois'] ?? 0.0;
  $bepd = $k['point_mort_jours'] ?? 9999.0;

  $score = 0.0;
  // Taux MCV: <15% =0, 15-25=1, 25-35=2, 35-45=3, >=45=4
  if ($tcm >= 0.45) $score += 1.2;
  elseif ($tcm >= 0.35) $score += 0.9;
  elseif ($tcm >= 0.25) $score += 0.6;
  elseif ($tcm >= 0.15) $score += 0.3;

  // Marge nette: <0=0, 0-5=1, 5-12=2, 12-20=3, >=20=4
  if ($net >= 0.20) $score += 1.2;
  elseif ($net >= 0.12) $score += 0.9;
  elseif ($net >= 0.05) $score += 0.6;
  elseif ($net >= 0.0) $score += 0.3;

  // Runway (mois): <1=0, 1-2=1, 2-3=2, 3-6=3, >=6=4
  if ($run >= 6) $score += 0.8;
  elseif ($run >= 3) $score += 0.6;
  elseif ($run >= 2) $score += 0.4;
  elseif ($run >= 1) $score += 0.2;

  // Point mort (jours): >180=0, 120-180=1, 60-120=2, 30-60=3, <=30=4
  if ($bepd <= 30) $score += 0.8;
  elseif ($bepd <= 60) $score += 0.6;
  elseif ($bepd <= 120) $score += 0.4;
  elseif ($bepd <= 180) $score += 0.2;

  $note = (int)round(min(4.0, max(0.0, $score)));
  return $note;
}

function compute_kpis(array $d): array {
  $ca_m = num($d['ca_mensuel'] ?? 0);
  $ca_j = num($d['ca_journalier'] ?? 0);
  $jours = (int)num($d['jours_ouvres_mois'] ?? 0);
  if ($ca_m <= 0 && $ca_j > 0 && $jours > 0) $ca_m = $ca_j * $jours;
  if ($ca_j <= 0 && $ca_m > 0 && $jours > 0) $ca_j = $ca_m / max(1,$jours);

  // Variable costs: priority percent > amount > detail sum
  $cv_pct = num($d['cv_percent'] ?? 0);
  $cv_montant = num($d['cv_montant'] ?? 0);
  $cv_detail = num($d['cv_matieres'] ?? 0) + num($d['cv_emballage'] ?? 0) + num($d['cv_transport'] ?? 0) + num($d['cv_commissions'] ?? 0) + num($d['cv_autres'] ?? 0);

  $cv = 0.0;
  if ($cv_pct > 0 && $ca_m > 0) $cv = $ca_m * ($cv_pct/100.0);
  elseif ($cv_montant > 0) $cv = $cv_montant;
  else $cv = $cv_detail;

  $cf = num($d['cf_loyer'] ?? 0) + num($d['cf_salaires'] ?? 0) + num($d['cf_eau_elec'] ?? 0) + num($d['cf_internet'] ?? 0) + num($d['cf_autres'] ?? 0);

  $mcv = max(0.0, $ca_m - $cv);
  $taux_mcv = ($ca_m > 0) ? ($mcv / $ca_m) : 0.0;
  $rex = $mcv - $cf;
  $marge_nette = ($ca_m > 0) ? ($rex / $ca_m) : 0.0;

  $point_mort_ca = ($taux_mcv > 0) ? ($cf / $taux_mcv) : 0.0;
  $point_mort_jours = ($ca_j > 0) ? ($point_mort_ca / $ca_j) : 0.0;

  $treso = num($d['tresorerie_dispo'] ?? 0);
  $runway_mois = ($cf > 0) ? ($treso / $cf) : 0.0;

  $creances = num($d['creances_clients'] ?? 0);
  $dettes = num($d['dettes_fournisseurs'] ?? 0);
  $stock = num($d['stock_valeur'] ?? 0);
  $bfr = ($creances + $stock - $dettes);

  return [
    'ca_mensuel'=>$ca_m,
    'ca_journalier'=>$ca_j,
    'cv'=>$cv,
    'cf'=>$cf,
    'mcv'=>$mcv,
    'taux_mcv'=>$taux_mcv,
    'rex'=>$rex,
    'marge_nette'=>$marge_nette,
    'point_mort_ca'=>$point_mort_ca,
    'point_mort_jours'=>$point_mort_jours,
    'runway_mois'=>$runway_mois,
    'bfr'=>$bfr,
  ];
}

$meta = [
  // Ventes
  ['key'=>'ca_journalier','label'=>'CA journalier (MAD)','type'=>'number','step'=>'0.01'],
  ['key'=>'ca_mensuel','label'=>'CA mensuel (MAD)','type'=>'number','step'=>'0.01'],
  ['key'=>'jours_ouvres_mois','label'=>'Jours ouvrés / mois','type'=>'number','step'=>'1'],
  ['key'=>'nb_ventes_mois','label'=>'Nombre de ventes / mois','type'=>'number','step'=>'1'],
  ['key'=>'panier_moyen','label'=>'Panier moyen (MAD)','type'=>'number','step'=>'0.01'],
  // Coûts variables
  ['key'=>'cv_percent','label'=>'Coûts variables (% du CA) – si connu','type'=>'number','step'=>'0.01','placeholder'=>'Ex: 35'],
  ['key'=>'cv_montant','label'=>'Coûts variables (MAD/mois) – si montant global','type'=>'number','step'=>'0.01'],
  ['key'=>'cv_matieres','label'=>'Détail CV: matières/achats','type'=>'number','step'=>'0.01'],
  ['key'=>'cv_emballage','label'=>'Détail CV: emballage','type'=>'number','step'=>'0.01'],
  ['key'=>'cv_transport','label'=>'Détail CV: transport/livraison','type'=>'number','step'=>'0.01'],
  ['key'=>'cv_commissions','label'=>'Détail CV: commissions/plateformes','type'=>'number','step'=>'0.01'],
  ['key'=>'cv_autres','label'=>'Détail CV: autres','type'=>'number','step'=>'0.01'],
  // Charges fixes
  ['key'=>'cf_loyer','label'=>'Charges fixes: loyer','type'=>'number','step'=>'0.01'],
  ['key'=>'cf_salaires','label'=>'Charges fixes: salaires','type'=>'number','step'=>'0.01'],
  ['key'=>'cf_eau_elec','label'=>'Charges fixes: eau/électricité','type'=>'number','step'=>'0.01'],
  ['key'=>'cf_internet','label'=>'Charges fixes: internet/télécom','type'=>'number','step'=>'0.01'],
  ['key'=>'cf_autres','label'=>'Charges fixes: autres','type'=>'number','step'=>'0.01'],
  // Trésorerie & BFR
  ['key'=>'tresorerie_dispo','label'=>'Trésorerie disponible (MAD)','type'=>'number','step'=>'0.01'],
  ['key'=>'creances_clients','label'=>'Créances clients (MAD)','type'=>'number','step'=>'0.01'],
  ['key'=>'dettes_fournisseurs','label'=>'Dettes fournisseurs (MAD)','type'=>'number','step'=>'0.01'],
  ['key'=>'stock_valeur','label'=>'Valeur stock (MAD)','type'=>'number','step'=>'0.01'],
  // Investissement
  ['key'=>'investissement_total','label'=>'Investissement total (MAD)','type'=>'number','step'=>'0.01'],
  ['key'=>'amortissement_ans','label'=>'Durée amortissement estimée (années)','type'=>'number','step'=>'1'],
];

$questions = [
  'Pilotage financier' => [
    ['key'=>'c4_suivi_ca','label'=>'Le CA est suivi (caisse, factures, registre) et expliqué', 'weight'=>1.5],
    ['key'=>'c4_suivi_couts','label'=>'Les coûts (fixes/variables) sont identifiés et mis à jour', 'weight'=>2.0],
    ['key'=>'c4_pricing','label'=>'Prix & marge sont calculés (même simple) et revus périodiquement', 'weight'=>1.5],
  ],
  'Trésorerie & conformité' => [
    ['key'=>'c4_treso','label'=>'Trésorerie pilotée (prévision, discipline, priorités paiement)', 'weight'=>2.0],
    ['key'=>'c4_factures','label'=>'Factures/justificatifs conservés et classés', 'weight'=>1.2],
    ['key'=>'c4_banque','label'=>'Bancarisation/utilisation outils (virements, TPE, etc.)', 'weight'=>1.0],
  ],
  'KPIs & performance' => [
    // Auto KPI note will be injected into data['kpi_auto']
    ['key'=>'kpi_auto','label'=>'Note KPI (auto – basée sur résultats)', 'weight'=>2.5],
    ['key'=>'c4_kpi_usage','label'=>'Les KPI sont utilisés pour décider (prix, coûts, cash, stock)', 'weight'=>1.5],
  ],
];

function c4_compute_weighted_score(array $questions, array $values): array {
  $sum = 0.0; $w = 0.0;
  foreach ($questions as $sec=>$qs) {
    foreach ($qs as $q) {
      $k = $q['key'];
      $wv = (float)($q['weight'] ?? 1.0);
      $v = isset($values[$k]) ? (int)$values[$k] : 0;
      $v = max(0, min(4, $v));
      $sum += $v * $wv;
      $w += 4.0 * $wv;
    }
  }
  $pct = ($w > 0) ? round(($sum / $w) * 100.0, 1) : 0.0;
  $risk = ($pct >= 70) ? 'VERT' : (($pct >= 45) ? 'ORANGE' : 'ROUGE');
  return [$pct, $risk];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $d = [];
  foreach ($meta as $f) {
    $k = $f['key'];
    $d[$k] = isset($_POST[$k]) ? trim((string)$_POST[$k]) : '';
  }
  // Scoring (manual)
  foreach ($questions as $sec=>$qs) {
    foreach ($qs as $q) {
      $k = $q['key'];
      if ($k === 'kpi_auto') continue; // set below
      $d[$k] = isset($_POST[$k]) ? max(0, min(4, (int)$_POST[$k])) : 0;
    }
  }
  // Compute KPIs on server for consistency and store them
  $k = compute_kpis($d);
  $d['kpi_ca_mensuel_calc'] = (string)$k['ca_mensuel'];
  $d['kpi_cv_calc'] = (string)$k['cv'];
  $d['kpi_cf_calc'] = (string)$k['cf'];
  $d['kpi_mcv'] = (string)$k['mcv'];
  $d['kpi_taux_mcv'] = (string)$k['taux_mcv'];
  $d['kpi_rex'] = (string)$k['rex'];
  $d['kpi_marge_nette'] = (string)$k['marge_nette'];
  $d['kpi_point_mort_ca'] = (string)$k['point_mort_ca'];
  $d['kpi_point_mort_jours'] = (string)$k['point_mort_jours'];
  $d['kpi_runway_mois'] = (string)$k['runway_mois'];
  $d['kpi_bfr'] = (string)$k['bfr'];

  $auto_note = kpi_note_0_4([
    'taux_mcv'=>$k['taux_mcv'],
    'marge_nette'=>$k['marge_nette'],
    'runway_mois'=>$k['runway_mois'],
    'point_mort_jours'=>$k['point_mort_jours'],
  ]);
  $d['kpi_auto'] = $auto_note;

  [$pct, $risk] = c4_compute_weighted_score($questions, $d);
  consult_save(4, $case_id, $d, $pct, $risk);
  header('Location: case_view.php?id=' . $case_id);
  exit;
}

include __DIR__ . '/_layout_top.php';
$k = compute_kpis($data);
$auto_note = kpi_note_0_4([
  'taux_mcv'=>$k['taux_mcv'],
  'marge_nette'=>$k['marge_nette'],
  'runway_mois'=>$k['runway_mois'],
  'point_mort_jours'=>$k['point_mort_jours'],
]);
?>
<div class="row g-3">
  <div class="col-12">
    <div class="card p-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <div class="text-muted">Dossier #<?= h($case_id) ?> — <?= h($case['project_name'] ?? '') ?></div>
          <h1 class="h4 mb-0">Consulting 4 — Finances & performance (analytique)</h1>
        </div>
        <div class="d-flex gap-2">
          <a class="btn btn-outline-secondary" href="case_view.php?id=<?= h($case_id) ?>">Retour dossier</a>
          <a class="btn btn-outline-primary" href="consult4_pdf.php?case_id=<?= h($case_id) ?>" target="_blank">PDF</a>
        </div>
      </div>
      <hr>
      <form method="post" id="c4form" class="mt-2">
        <div class="row g-3">
          <div class="col-lg-7">
            <div class="row g-3">
              <?php foreach ($meta as $f): ?>
                <div class="col-md-6">
                  <label class="form-label"><?= h($f['label']) ?></label>
                  <?php
                    $k0 = $f['key'];
                    $type = $f['type'] ?? 'text';
                    $val = $data[$k0] ?? '';
                    $ph = $f['placeholder'] ?? '';
                  ?>
                  <input
                    class="form-control"
                    name="<?= h($k0) ?>"
                    id="<?= h($k0) ?>"
                    type="<?= h($type) ?>"
                    step="<?= h($f['step'] ?? '') ?>"
                    value="<?= h($val) ?>"
                    placeholder="<?= h($ph) ?>"
                  >
                </div>
              <?php endforeach; ?>
            </div>

            <div class="mt-4">
              <h2 class="h6 mb-2">Scoring (0–4)</h2>
              <?php foreach ($questions as $sec=>$qs): ?>
                <div class="border rounded p-3 mb-3">
                  <div class="fw-semibold mb-2"><?= h($sec) ?></div>
                  <?php foreach ($qs as $q): $kq = $q['key']; ?>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 border-top">
                      <div style="max-width: 70%"><?= h($q['label']) ?></div>
                      <?php if ($kq === 'kpi_auto'): ?>
                        <select class="form-select" style="width: 140px" name="<?= h($kq) ?>" id="<?= h($kq) ?>" readonly disabled>
                          <?php for ($i=0;$i<=4;$i++): ?>
                            <option value="<?= $i ?>" <?= ((int)($auto_note) === $i) ? 'selected' : '' ?>><?= $i ?></option>
                          <?php endfor; ?>
                        </select>
                        <input type="hidden" name="<?= h($kq) ?>" id="<?= h($kq) ?>_hidden" value="<?= (int)$auto_note ?>">
                      <?php else: ?>
                        <select class="form-select" style="width: 140px" name="<?= h($kq) ?>">
                          <?php for ($i=0;$i<=4;$i++): ?>
                            <option value="<?= $i ?>" <?= ((int)($data[$kq] ?? 0) === $i) ? 'selected' : '' ?>><?= $i ?></option>
                          <?php endfor; ?>
                        </select>
                      <?php endif; ?>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endforeach; ?>
            </div>

            <div class="d-flex gap-2">
              <button type="button" class="btn btn-outline-primary" id="btnCalc">Calculer KPI</button>
              <button class="btn btn-primary">Enregistrer Consulting 4</button>
            </div>
          </div>

          <div class="col-lg-5">
            <div class="sticky-top" style="top: 84px">
              <div class="border rounded p-3">
                <div class="d-flex justify-content-between align-items-center">
                  <div class="fw-semibold">KPIs calculés</div>
                  <div class="badge bg-secondary" id="kpiNote">Note KPI: <?= (int)$auto_note ?>/4</div>
                </div>
                <div class="small text-muted mt-1">Cliquez “Calculer KPI” après saisie des chiffres.</div>
                <hr>
                <div class="d-flex justify-content-between"><span>MCV</span><strong id="kpi_mcv"><?= fmt_mad($k['mcv']) ?></strong></div>
                <div class="d-flex justify-content-between"><span>Taux MCV</span><strong id="kpi_taux_mcv"><?= fmt_pct($k['taux_mcv']) ?></strong></div>
                <div class="d-flex justify-content-between"><span>Résultat d’exploitation</span><strong id="kpi_rex"><?= fmt_mad($k['rex']) ?></strong></div>
                <div class="d-flex justify-content-between"><span>Marge nette</span><strong id="kpi_marge_nette"><?= fmt_pct($k['marge_nette']) ?></strong></div>
                <hr>
                <div class="d-flex justify-content-between"><span>Point mort (CA)</span><strong id="kpi_point_mort_ca"><?= fmt_mad($k['point_mort_ca']) ?></strong></div>
                <div class="d-flex justify-content-between"><span>Point mort (jours)</span><strong id="kpi_point_mort_jours"><?= is_finite($k['point_mort_jours']) ? number_format($k['point_mort_jours'], 1, ',', ' ') : '-' ?></strong></div>
                <div class="d-flex justify-content-between"><span>Runway trésorerie (mois)</span><strong id="kpi_runway_mois"><?= is_finite($k['runway_mois']) ? number_format($k['runway_mois'], 1, ',', ' ') : '-' ?></strong></div>
                <div class="d-flex justify-content-between"><span>BFR simplifié</span><strong id="kpi_bfr"><?= fmt_mad($k['bfr']) ?></strong></div>

                <!-- hidden fields to persist KPIs -->
                <input type="hidden" name="kpi_mcv" id="kpi_mcv_in" value="<?= h((string)($data['kpi_mcv'] ?? '')) ?>">
                <input type="hidden" name="kpi_taux_mcv" id="kpi_taux_mcv_in" value="<?= h((string)($data['kpi_taux_mcv'] ?? '')) ?>">
                <input type="hidden" name="kpi_rex" id="kpi_rex_in" value="<?= h((string)($data['kpi_rex'] ?? '')) ?>">
                <input type="hidden" name="kpi_marge_nette" id="kpi_marge_nette_in" value="<?= h((string)($data['kpi_marge_nette'] ?? '')) ?>">
                <input type="hidden" name="kpi_point_mort_ca" id="kpi_point_mort_ca_in" value="<?= h((string)($data['kpi_point_mort_ca'] ?? '')) ?>">
                <input type="hidden" name="kpi_point_mort_jours" id="kpi_point_mort_jours_in" value="<?= h((string)($data['kpi_point_mort_jours'] ?? '')) ?>">
                <input type="hidden" name="kpi_runway_mois" id="kpi_runway_mois_in" value="<?= h((string)($data['kpi_runway_mois'] ?? '')) ?>">
                <input type="hidden" name="kpi_bfr" id="kpi_bfr_in" value="<?= h((string)($data['kpi_bfr'] ?? '')) ?>">
              </div>
            </div>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
(function(){
  function n(id){
    const el = document.getElementById(id);
    if(!el) return 0;
    const s = (el.value || '').toString().trim().replace(/\s+/g,'').replace(',','.');
    const v = parseFloat(s);
    return isFinite(v) ? v : 0;
  }
  function fmtMAD(x){
    if(!isFinite(x)) return '-';
    return x.toLocaleString('fr-FR', {minimumFractionDigits:2, maximumFractionDigits:2}) + ' MAD';
  }
  function fmtPct(x){
    if(!isFinite(x)) return '-';
    return (x*100).toLocaleString('fr-FR', {minimumFractionDigits:1, maximumFractionDigits:1}) + ' %';
  }
  function kpiNote(tcm, net, run, bepd){
    let sc = 0;
    if (tcm >= 0.45) sc += 1.2;
    else if (tcm >= 0.35) sc += 0.9;
    else if (tcm >= 0.25) sc += 0.6;
    else if (tcm >= 0.15) sc += 0.3;

    if (net >= 0.20) sc += 1.2;
    else if (net >= 0.12) sc += 0.9;
    else if (net >= 0.05) sc += 0.6;
    else if (net >= 0.0) sc += 0.3;

    if (run >= 6) sc += 0.8;
    else if (run >= 3) sc += 0.6;
    else if (run >= 2) sc += 0.4;
    else if (run >= 1) sc += 0.2;

    if (bepd <= 30) sc += 0.8;
    else if (bepd <= 60) sc += 0.6;
    else if (bepd <= 120) sc += 0.4;
    else if (bepd <= 180) sc += 0.2;

    let note = Math.round(Math.min(4, Math.max(0, sc)));
    return note;
  }
  function calc(){
    const jours = n('jours_ouvres_mois') || 0;
    let ca_m = n('ca_mensuel');
    let ca_j = n('ca_journalier');
    if ((!ca_m || ca_m<=0) && ca_j>0 && jours>0) ca_m = ca_j * jours;
    if ((!ca_j || ca_j<=0) && ca_m>0 && jours>0) ca_j = ca_m / Math.max(1, jours);

    const cv_pct = n('cv_percent');
    const cv_montant = n('cv_montant');
    const cv_detail = n('cv_matieres')+n('cv_emballage')+n('cv_transport')+n('cv_commissions')+n('cv_autres');
    let cv = 0;
    if (cv_pct>0 && ca_m>0) cv = ca_m*(cv_pct/100);
    else if (cv_montant>0) cv = cv_montant;
    else cv = cv_detail;

    const cf = n('cf_loyer')+n('cf_salaires')+n('cf_eau_elec')+n('cf_internet')+n('cf_autres');
    const mcv = Math.max(0, ca_m - cv);
    const taux_mcv = ca_m>0 ? (mcv/ca_m) : 0;
    const rex = mcv - cf;
    const marge_nette = ca_m>0 ? (rex/ca_m) : 0;

    const pm_ca = taux_mcv>0 ? (cf/taux_mcv) : 0;
    const pm_j = ca_j>0 ? (pm_ca/ca_j) : 0;

    const treso = n('tresorerie_dispo');
    const runway = cf>0 ? (treso/cf) : 0;

    const bfr = n('creances_clients') + n('stock_valeur') - n('dettes_fournisseurs');

    // render
    document.getElementById('kpi_mcv').textContent = fmtMAD(mcv);
    document.getElementById('kpi_taux_mcv').textContent = fmtPct(taux_mcv);
    document.getElementById('kpi_rex').textContent = fmtMAD(rex);
    document.getElementById('kpi_marge_nette').textContent = fmtPct(marge_nette);
    document.getElementById('kpi_point_mort_ca').textContent = fmtMAD(pm_ca);
    document.getElementById('kpi_point_mort_jours').textContent = isFinite(pm_j) ? pm_j.toLocaleString('fr-FR',{minimumFractionDigits:1,maximumFractionDigits:1}) : '-';
    document.getElementById('kpi_runway_mois').textContent = isFinite(runway) ? runway.toLocaleString('fr-FR',{minimumFractionDigits:1,maximumFractionDigits:1}) : '-';
    document.getElementById('kpi_bfr').textContent = fmtMAD(bfr);

    // persist in hidden fields
    document.getElementById('kpi_mcv_in').value = String(mcv);
    document.getElementById('kpi_taux_mcv_in').value = String(taux_mcv);
    document.getElementById('kpi_rex_in').value = String(rex);
    document.getElementById('kpi_marge_nette_in').value = String(marge_nette);
    document.getElementById('kpi_point_mort_ca_in').value = String(pm_ca);
    document.getElementById('kpi_point_mort_jours_in').value = String(pm_j);
    document.getElementById('kpi_runway_mois_in').value = String(runway);
    document.getElementById('kpi_bfr_in').value = String(bfr);

    const note = kpiNote(taux_mcv, marge_nette, runway, pm_j);
    document.getElementById('kpiNote').textContent = 'Note KPI: '+note+'/4';
    const hid = document.getElementById('kpi_auto_hidden');
    if(hid) hid.value = String(note);
  }

  document.getElementById('btnCalc')?.addEventListener('click', calc);
})();
</script>
<?php include __DIR__ . '/_layout_bottom.php'; ?>
