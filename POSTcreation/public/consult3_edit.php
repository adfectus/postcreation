<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_ui.php';
require_login();

$case_id = (int)($_GET['case_id'] ?? 0);
$case = case_get($case_id);
if (!$case) { http_response_code(404); echo 'Dossier introuvable'; exit; }

// Load existing (latest)
$row = consult_decode(consult_latest(3, $case_id));
$data = $row['data'] ?? [];

/**
 * Consulting 3 — Refonte complète
 * Logique : extraction structurée + QCM (0–4) pondéré, avec listes priorisées.
 * Données stockées dans consult_save(3,...).
 */

function c3_arr($v): array {
  if (is_array($v)) return array_values(array_filter(array_map('trim', $v), fn($x)=>$x!==''));
  $s = trim((string)$v);
  if ($s === '') return [];
  // Accept legacy separators: | ; , newline
  $parts = preg_split('/[|;,\\n]+/u', $s);
  $out = [];
  foreach ($parts as $p) {
    $p = trim((string)$p);
    if ($p !== '') $out[] = $p;
  }
  return array_values(array_unique($out));
}

function c3_field_select(string $key, string $label, array $options, array $data, string $help=''): void {
  $val = (string)($data[$key] ?? '');
  echo '<div class="mb-3">';
  echo '<label class="form-label fw-semibold">' . h($label) . '</label>';
  echo '<select class="form-select" name="' . h($key) . '">';
  foreach ($options as $opt) {
    $sel = ($opt !== '' && $opt === $val) ? 'selected' : (($opt === '' && $val === '') ? 'selected' : '');
    echo '<option ' . $sel . ' value="' . h($opt) . '">' . h($opt) . '</option>';
  }
  echo '</select>';
  if ($help !== '') echo '<div class="form-text">' . h($help) . '</div>';
  echo '</div>';
}

function c3_field_text(string $key, string $label, array $data, string $placeholder='', string $help=''): void {
  $val = (string)($data[$key] ?? '');
  echo '<div class="mb-3">';
  echo '<label class="form-label fw-semibold">' . h($label) . '</label>';
  echo '<input class="form-control" name="' . h($key) . '" value="' . h($val) . '" placeholder="' . h($placeholder) . '">';
  if ($help !== '') echo '<div class="form-text">' . h($help) . '</div>';
  echo '</div>';
}

function c3_field_number(string $key, string $label, array $data, string $placeholder='', string $help=''): void {
  $val = (string)($data[$key] ?? '');
  echo '<div class="mb-3">';
  echo '<label class="form-label fw-semibold">' . h($label) . '</label>';
  echo '<input class="form-control" type="number" name="' . h($key) . '" value="' . h($val) . '" placeholder="' . h($placeholder) . '">';
  if ($help !== '') echo '<div class="form-text">' . h($help) . '</div>';
  echo '</div>';
}

function c3_field_date(string $key, string $label, array $data, string $help=''): void {
  $val = (string)($data[$key] ?? '');
  echo '<div class="mb-3">';
  echo '<label class="form-label fw-semibold">' . h($label) . '</label>';
  echo '<input class="form-control" type="date" name="' . h($key) . '" value="' . h($val) . '">';
  if ($help !== '') echo '<div class="form-text">' . h($help) . '</div>';
  echo '</div>';
}

function c3_field_textarea(string $key, string $label, array $data, int $rows=4, string $placeholder='', string $help=''): void {
  $val = (string)($data[$key] ?? '');
  echo '<div class="mb-3">';
  echo '<label class="form-label fw-semibold">' . h($label) . '</label>';
  echo '<textarea class="form-control" name="' . h($key) . '" rows="' . (int)$rows . '" placeholder="' . h($placeholder) . '">' . h($val) . '</textarea>';
  if ($help !== '') echo '<div class="form-text">' . h($help) . '</div>';
  echo '</div>';
}

function c3_field_checkboxes(string $key, string $label, array $choices, array $data, string $help=''): void {
  $vals = c3_arr($data[$key] ?? []);
  $set = array_fill_keys($vals, true);
  echo '<div class="mb-3">';
  echo '<div class="form-label fw-semibold mb-2">' . h($label) . '</div>';
  echo '<div class="row g-2">';
  foreach ($choices as $c) {
    $checked = isset($set[$c]) ? 'checked' : '';
    echo '<div class="col-12 col-md-6">';
    echo '<label class="w-100 border rounded p-2 d-flex gap-2 align-items-start" style="cursor:pointer">';
    echo '<input class="form-check-input mt-1" type="checkbox" name="' . h($key) . '[]" value="' . h($c) . '" ' . $checked . '>';
    echo '<span class="small">' . h($c) . '</span>';
    echo '</label>';
    echo '</div>';
  }
  echo '</div>';
  if ($help !== '') echo '<div class="form-text mt-1">' . h($help) . '</div>';
  echo '</div>';
}

function c3_field_radios_3(string $key, string $label, array $choices, array $data, string $help=''): void {
  $val = (string)($data[$key] ?? '');
  echo '<div class="mb-3">';
  echo '<div class="form-label fw-semibold mb-2">' . h($label) . '</div>';
  echo '<div class="d-flex flex-wrap gap-2">';
  foreach ($choices as $c) {
    $checked = ($c === $val) ? 'checked' : '';
    echo '<label class="border rounded px-3 py-2 d-flex gap-2 align-items-center" style="cursor:pointer">';
    echo '<input class="form-check-input" type="radio" name="' . h($key) . '" value="' . h($c) . '" ' . $checked . '>';
    echo '<span class="small fw-semibold">' . h($c) . '</span>';
    echo '</label>';
  }
  echo '</div>';
  if ($help !== '') echo '<div class="form-text mt-1">' . h($help) . '</div>';
  echo '</div>';
}

function c3_score_block(string $key, string $label, array $data, float $weight, string $hint=''): void {
  $val = isset($data[$key]) ? (int)$data[$key] : 0;
  if ($val < 0) $val = 0;
  if ($val > 4) $val = 4;
  $choices = [
    '0' => '0 — Critique / absent',
    '1' => '1 — Faible',
    '2' => '2 — Partiel',
    '3' => '3 — Bon',
    '4' => '4 — Très bon / maîtrisé',
  ];
  echo '<div class="border rounded p-3 mb-3">';
  echo '<div class="d-flex justify-content-between align-items-start gap-2">';
  echo '<div><div class="fw-semibold">' . h($label) . '</div>';
  if ($hint !== '') echo '<div class="text-muted small">' . h($hint) . '</div>';
  echo '</div>';
  echo '<div class="badge text-bg-light">Poids ' . h(number_format($weight, 1)) . '</div>';
  echo '</div>';
  echo '<div class="row g-2 mt-2">';
  foreach ($choices as $k=>$lab) {
    $checked = ((int)$k === $val) ? 'checked' : '';
    echo '<div class="col-12 col-md-6">';
    echo '<label class="w-100 border rounded p-2 d-flex gap-2 align-items-start" style="cursor:pointer">';
    echo '<input class="form-check-input mt-1" type="radio" name="' . h($key) . '" value="' . (int)$k . '" ' . $checked . '>';
    echo '<span class="small">' . h($lab) . '</span>';
    echo '</label>';
    echo '</div>';
  }
  echo '</div>';
  echo '</div>';
}

function c3_post_list(string $key): array {
  if (!isset($_POST[$key])) return [];
  $v = $_POST[$key];
  if (is_array($v)) return array_values(array_filter(array_map('trim', $v), fn($x)=>$x!==''));
  $s = trim((string)$v);
  if ($s === '') return [];
  return array_values(array_filter(array_map('trim', preg_split('/[|;,\\n]+/u', $s) ?: []), fn($x)=>$x!==''));
}

function c3_compute_score(array $weights, array $post, array &$outData): array {
  require_once __DIR__ . '/../app/scoring.php';
  $sumW = 0.0; $sumWV = 0.0;

  // Store extraction fields (including checkbox arrays)
  $keys_text = [
    'school_level','technical_level','household_status','schedule_mode',
    'bank_status','bank_name','trace_tool','invoicing_habit',
    'followup_contacted','followup_frequency','next_followup_date',
    'wants_credit','credit_status','aid_program','aid_program_name','aid_status',
    'urgency_window','notes',
  ];
  foreach ($keys_text as $k) {
    if (isset($post[$k])) $outData[$k] = is_array($post[$k]) ? $post[$k] : trim((string)$post[$k]);
  }

  $keys_lists = [
    'initial_trainings_lines','training_needs_lines','equipment_needs_lines','support_needs_lines',
    'followup_trace_lines','credit_justification','aid_trace_lines'
  ];
  foreach ($keys_lists as $k) {
    if (isset($post[$k])) $outData[$k] = trim((string)$post[$k]);
  }

  // Checkbox fields
  $cb = [
    'initial_training_types','constraints','payment_tools','followup_by','followup_channels','credit_purposes','aid_reasons'
  ];
  foreach ($cb as $k) {
    $outData[$k] = c3_post_list($k);
  }

  // Scoring keys (0-4)
  foreach ($weights as $k=>$w) {
    $v = isset($post[$k]) ? (int)$post[$k] : 0;
    if ($v < 0) $v = 0;
    if ($v > 4) $v = 4;
    $outData[$k] = $v;
    $sumW += (float)$w;
    $sumWV += (float)$w * (float)$v;
  }

  $pct = ($sumW > 0) ? round(($sumWV / ($sumW * 4.0)) * 100.0, 1) : 0.0;
  $risk = risk_from_score($pct);
  return [$pct, $risk];
}

// --- Definition: weights (ponderation logique)
$weights = [
  'c3_profile_skills' => 1.2,
  'c3_continuity' => 1.4,
  'c3_support' => 1.0,
  'c3_banking_trace' => 1.2,
  'c3_followup' => 1.0,
  'c3_financing_readiness' => 1.3,
  'c3_needs_clarity' => 1.1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $d = $data; // merge
  [$pct, $risk] = c3_compute_score($weights, $_POST, $d);
  consult_save(3, $case_id, $d, $pct, $risk);
  header('Location: case_view.php?id=' . $case_id);
  exit;
}

include __DIR__ . '/_layout_top.php';
?>
<style>
  .pc-card { border:1px solid rgba(0,0,0,.08); border-radius:16px; }
  .pc-section-title { font-weight:700; letter-spacing:.2px; }
  .pc-muted { color: rgba(0,0,0,.55); }
  .pc-chip { border:1px solid rgba(0,0,0,.1); border-radius:999px; padding:.25rem .6rem; background:#fff; }
</style>

<div class="row g-3">
  <div class="col-12">
    <div class="pc-card p-3 p-lg-4 bg-white">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <div class="text-muted">Dossier #<?= h($case_id) ?> — <?= h($case['project_name'] ?? '') ?></div>
          <h1 class="h4 mb-0">Consulting 3 — Conditions de continuité & besoins (refonte)</h1>
          <div class="pc-muted small mt-1">
            Objectif : documenter les conditions de continuité, les besoins prioritaires, la bancarisation, le suivi institutionnel et la préparation au financement.
          </div>
        </div>
        <div class="d-flex gap-2">
          <a class="btn btn-outline-secondary" href="case_view.php?id=<?= h($case_id) ?>">Retour dossier</a>
          <a class="btn btn-outline-primary" href="consult3_pdf.php?case_id=<?= h($case_id) ?>" target="_blank">PDF</a>
        </div>
      </div>

      <hr class="my-3">

      <form method="post">
        <div class="row g-3">
          <div class="col-12 col-lg-7">
            <div class="pc-card p-3 mb-3">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="pc-section-title">1) Profil, formation et compétences</div>
                <span class="pc-chip small">Extraction</span>
              </div>
              <?php
                c3_field_select('school_level','Niveau scolaire', ['','Non scolarisé','Primaire','Collège','Lycée','Bac','Bac+2','Bac+3','Bac+5 et +'], $data);
                c3_field_select('technical_level','Niveau technique / métier', ['','Débutant','Intermédiaire','Bon','Très bon / Expert'], $data);
                c3_field_checkboxes('initial_training_types','Types de formations initiales (multi-choix)', [
                  'Technique métier','Hygiène & sécurité','Gestion / organisation','Comptabilité / facturation','Marketing / vente','Digital','Soft skills','Autre'
                ], $data);
                c3_field_textarea('initial_trainings_lines','Liste des formations initiales (1 ligne = 1 formation)', $data, 5,
                  "Format conseillé : Intitulé | Organisme | Durée | Année | Attestation(O/N)\nEx: Hygiène | OFPPT | 2j | 2025 | O");
              ?>
            </div>

            <div class="pc-card p-3 mb-3">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="pc-section-title">2) Continuité d’activité & organisation de vie</div>
                <span class="pc-chip small">Extraction</span>
              </div>
              <?php
                c3_field_select('household_status','Situation familiale', ['','Célibataire','Marié(e)','Parent solo','Autre'], $data);
                c3_field_select('schedule_mode','Mode de disponibilité', ['','Temps plein','Temps partiel','Flexible selon saison','Irrégulier'], $data);
                c3_field_checkboxes('constraints','Contraintes identifiées (multi-choix)', [
                  'Garde d’enfants','Mobilité / transport','Santé','Temps foyer élevé','Saisonnalité forte','Sécurité','Autre'
                ], $data);
              ?>
            </div>

            <div class="pc-card p-3 mb-3">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="pc-section-title">3) Bancarisation & traçabilité</div>
                <span class="pc-chip small">Extraction</span>
              </div>
              <?php
                c3_field_select('bank_status','Bancarisation', ['','Oui (compte actif)','En cours (ouverture)','Non'], $data);
                c3_field_text('bank_name','Banque / établissement (si applicable)', $data, 'Nom banque / agence');
                c3_field_checkboxes('payment_tools','Moyens de paiement utilisés (multi-choix)', [
                  'Cash','Virement','TPE (carte)','Chèque','Wallet/Mobile money','Paiement en ligne','Autre'
                ], $data);
                c3_field_select('trace_tool','Outil de suivi (ventes/charges)', ['','Aucun','Cahier','Excel','Application mobile','Comptable / fiduciaire'], $data);
                c3_field_select('invoicing_habit','Habitude facturation / reçus', ['','Jamais','Parfois','Souvent','Toujours'], $data);
              ?>
            </div>

            <div class="pc-card p-3 mb-3">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="pc-section-title">4) Suivi plateforme / province (traçabilité)</div>
                <span class="pc-chip small">Extraction</span>
              </div>
              <?php
                c3_field_radios_3('followup_contacted','A-t-il été contacté pour un suivi post-projet ?', ['Oui','Non','Je ne sais pas'], $data);
                c3_field_checkboxes('followup_by','Qui a contacté ? (multi-choix)', [
                  'Plateforme','Province','INDH','Commune','Association/Partenaire','Autre'
                ], $data);
                c3_field_checkboxes('followup_channels','Canal du contact (multi-choix)', [
                  'Appel','WhatsApp','Visite terrain','Réunion','Email','SMS','Autre'
                ], $data);
                c3_field_select('followup_frequency','Fréquence', ['','Ponctuel','Mensuel','Trimestriel','Semestriel','À la demande'], $data);
                c3_field_textarea('followup_trace_lines','Traçabilité (1 ligne = 1 contact)', $data, 5,
                  "Format : DATE | ORGANISME | CANAL | OBJET | SUITE\nEx: 2026-01-12 | Plateforme | Appel | Suivi | RDV fixé");
                c3_field_date('next_followup_date','Prochain suivi / RDV (si connu)', $data);
              ?>
            </div>

            <div class="pc-card p-3 mb-3">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="pc-section-title">5) Crédit & programmes d’aide</div>
                <span class="pc-chip small">Extraction</span>
              </div>
              <?php
                c3_field_radios_3('wants_credit','Souhaite un crédit ?', ['Oui','Non','Peut-être'], $data);
                c3_field_number('credit_amount','Montant envisagé (MAD)', $data, 'Ex: 50000');
                c3_field_checkboxes('credit_purposes','Pourquoi le crédit ? (multi-choix)', [
                  'Équipement','Aménagement','Stock','Trésorerie','Marketing / communication','Digital / site / pub','Recrutement','Autre'
                ], $data);
                c3_field_select('credit_status','État / étape crédit', ['','Non entamé','Information','Dossier en préparation','Dossier déposé','En étude','Accepté','Refusé','Décaissement reçu'], $data);
                c3_field_textarea('credit_justification','Justification / détails (court)', $data, 3, 'Motif, urgence, contraintes, garanties...');
                c3_field_select('aid_program','Programme d’aide entrepreneuriat', ['','Oui','Non','En cours'], $data);
                c3_field_text('aid_program_name','Nom du programme (si applicable)', $data, 'Ex: INDH, plateforme, etc.');
                c3_field_checkboxes('aid_reasons','Pourquoi ce programme ? (multi-choix)', [
                  'Financement','Accompagnement','Formation','Réseau / accès marché','Formalisation','Digitalisation','Autre'
                ], $data);
                c3_field_number('aid_need_amount','Montant demandé / besoin (MAD)', $data, 'Ex: 30000');
                c3_field_select('aid_status','État / étape de la demande', ['','Information','Dossier en préparation','Dossier déposé','En étude','Accepté','Refusé','Décaissement en cours','Décaissement reçu'], $data);
                c3_field_textarea('aid_trace_lines','Traçabilité demande (1 ligne = 1 étape)', $data, 4,
                  "Format : DATE | ACTION | STATUT | COMMENTAIRE\nEx: 2026-01-20 | Dépôt dossier | En étude | Pièces complètes");
              ?>
            </div>

            <div class="pc-card p-3">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="pc-section-title">6) Besoins priorisés (plan d’appui)</div>
                <span class="pc-chip small">Priorisation</span>
              </div>
              <?php
                c3_field_textarea('training_needs_lines','Besoins formation (prioriser : 1 ligne = 1 besoin)', $data, 4, "1) ...\n2) ...\n3) ...");
                c3_field_textarea('equipment_needs_lines','Besoins matériel / équipement (prioriser)', $data, 4, "1) ...\n2) ...\n3) ...");
                c3_field_textarea('support_needs_lines','Besoins accompagnement / organisation (prioriser)', $data, 4, "1) ...\n2) ...\n3) ...");
                c3_field_select('urgency_window','Fenêtre d’urgence', ['','0–30 jours','1–3 mois','3–6 mois','> 6 mois'], $data);
              ?>
            </div>
          </div>

          <div class="col-12 col-lg-5">
            <div class="pc-card p-3 mb-3">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="pc-section-title">Scoring (0–4) — pondéré</div>
                <span class="pc-chip small">Auto</span>
              </div>
              <div class="pc-muted small mb-2">Choisir une option par ligne. Le score final est calculé automatiquement dans le PDF et dans le dossier.</div>

              <?php
                c3_score_block('c3_profile_skills','Adéquation compétences / formation au projet', $data, $weights['c3_profile_skills'], 'Niveau réel de maîtrise métier + formation initiale.');
                c3_score_block('c3_continuity','Continuité d’activité (disponibilité & organisation)', $data, $weights['c3_continuity'], 'Capacité à maintenir l’activité sans rupture.');
                c3_score_block('c3_support','Réseau de soutien & gestion des contraintes', $data, $weights['c3_support'], 'Capacité à mobiliser garde, mobilité, soutien, solutions.');
                c3_score_block('c3_banking_trace','Bancarisation & traçabilité (paiements + suivi)', $data, $weights['c3_banking_trace'], 'Paiements, factures, suivi des ventes/charges.');
                c3_score_block('c3_followup','Suivi institutionnel & traçabilité', $data, $weights['c3_followup'], 'Contacts plateforme/province + traçabilité et réactivité.');
                c3_score_block('c3_financing_readiness','Préparation au financement (crédit / programmes)', $data, $weights['c3_financing_readiness'], 'Clarté du besoin, statut des démarches, justification.');
                c3_score_block('c3_needs_clarity','Clarté des besoins & priorisation', $data, $weights['c3_needs_clarity'], 'Besoins listés, priorisés, actionnables.');
              ?>

              <div class="mb-3">
                <label class="form-label fw-semibold">Notes / Observations</label>
                <textarea class="form-control" name="notes" rows="5" placeholder="Observations terrain, points sensibles, recommandations rapides..."><?= h($data['notes'] ?? '') ?></textarea>
              </div>

              <div class="d-flex justify-content-end gap-2">
                <button class="btn btn-primary btn-lg">Enregistrer</button>
              </div>
              <div class="pc-muted small mt-2">
                Conseil : utilisez les listes priorisées (formation/matériel/accompagnement) pour alimenter le plan d’action.
              </div>
            </div>

            <div class="pc-card p-3">
              <div class="pc-section-title mb-2">Rappel dossier</div>
              <div class="small">
                <div><span class="text-muted">Porteur :</span> <?= h($case['owner_name'] ?? ($case['beneficiary_name'] ?? '')) ?></div>
                <div><span class="text-muted">Projet :</span> <?= h($case['project_name'] ?? '') ?></div>
                <div><span class="text-muted">Adresse :</span> <?= h($case['address'] ?? '') ?></div>
              </div>
              <hr>
              <div class="small pc-muted">
                Ce consulting vise l’identification des conditions de continuité et des besoins concrets (formation, matériel, accompagnement), avec une lecture financement (crédit / programmes).
              </div>
            </div>
          </div>
        </div>
      </form>

    </div>
  </div>
</div>

<?php include __DIR__ . '/_layout_bottom.php'; ?>
