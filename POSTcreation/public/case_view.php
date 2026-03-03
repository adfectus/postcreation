<?php
require_once __DIR__ . '/_init.php';
$case_id = (int)($_GET['id'] ?? 0);
$case = case_get($case_id);
if (!$case) { http_response_code(404); echo 'Dossier introuvable'; exit; }
$page_title = 'Dossier #' . $case_id;

$latest = [];
for ($l=1;$l<=5;$l++) {
  $latest[$l] = consult_decode(consult_latest($l, $case_id));
}
$actions = action_list_by_case($case_id);
include __DIR__ . '/_layout_top.php';

function badge_risk(?string $risk): string {
  $r = (string)($risk ?? '');
  if ($r==='VERT') return 'bg-success';
  if ($r==='ORANGE') return 'bg-warning text-dark';
  if ($r==='ROUGE') return 'bg-danger';
  return 'bg-secondary';
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <div>
    <div class="text-muted">Dossier #<?= h($case['id']) ?></div>
    <h1 class="h4 mb-1"><?= h($case['project_name']) ?></h1>
    <div class="small text-muted">Porteur: <?= h($case['beneficiary_name']) ?> · <?= h($case['form_type']) ?></div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-outline-primary" href="global_report_pdf.php?case_id=<?= $case_id ?>" target="_blank">PDF global</a>
    <a class="btn btn-primary" href="actions_new.php?case_id=<?= $case_id ?>">Ajouter action</a>
  </div>
</div>

<div class="row g-3">
  <div class="col-12 col-lg-8">
    <div class="card p-4">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="h6 mb-0">Consultings</h2>
        <div class="small text-muted">Score pondéré (0–4)</div>
      </div>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead>
            <tr>
              <th>Niveau</th>
              <th>Score</th>
              <th>Risque</th>
              <th>Dernière MAJ</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php for ($l=1;$l<=5;$l++): $c = $latest[$l]; ?>
            <tr>
              <td class="fw-semibold">Consulting <?= $l ?></td>
              <td><?= $c ? h($c['score_pct']) . '%' : '—' ?></td>
              <td>
                <?php if ($c): ?>
                  <span class="badge <?= badge_risk($c['risk']) ?>"><?= h($c['risk']) ?></span>
                <?php else: ?>—<?php endif; ?>
              </td>
              <td class="small text-muted"><?= $c ? h($c['updated_at']) : '—' ?></td>
              <td class="text-end">
                <div class="btn-group btn-group-sm">
                  <a class="btn btn-outline-secondary" href="consult_edit.php?lvl=<?= $l ?>&case_id=<?= $case_id ?>">Éditer</a>
                  <a class="btn btn-outline-secondary" href="consult_view.php?lvl=<?= $l ?>&case_id=<?= $case_id ?>">Voir</a>
                  <a class="btn btn-outline-secondary" href="consult_pdf.php?lvl=<?= $l ?>&case_id=<?= $case_id ?>" target="_blank">PDF</a>
                </div>
                <?php if ($l === 2): ?>
                  <div class="mt-2 d-flex flex-wrap gap-2 justify-content-end">
                    <a class="btn btn-sm btn-outline-primary" href="inventory_list.php?case_id=<?= $case_id ?>">Inventaire</a>
                    <a class="btn btn-sm btn-outline-primary" href="inventory_barcodes.php?case_id=<?= $case_id ?>" target="_blank">Codes-barres</a>
                    <a class="btn btn-sm btn-outline-primary" href="inventory_scan.php?case_id=<?= $case_id ?>">Scanner</a>
                  </div>
                <?php endif; ?>
              </td>
            </tr>
          <?php endfor; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card p-4 mt-3">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="h6 mb-0">Journal d’actions</h2>
        <a class="btn btn-sm btn-outline-primary" href="actions_list.php?case_id=<?= $case_id ?>">Voir tout</a>
      </div>
      <?php if (empty($actions)): ?>
        <div class="text-muted">Aucune action enregistrée.</div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead><tr><th>Date</th><th>Type</th><th>Statut</th><th>Sujet</th><th class="text-end">...</th></tr></thead>
          <tbody>
            <?php foreach (array_slice($actions,0,8) as $a): ?>
              <tr>
                <td class="small text-muted"><?= h($a['done_date'] ?: $a['planned_date']) ?></td>
                <td><?= h($a['type']) ?></td>
                <td><span class="badge bg-light text-dark border"><?= h($a['status']) ?></span></td>
                <td><?= h($a['subject']) ?></td>
                <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="actions_edit.php?id=<?= (int)$a['id'] ?>">Éditer</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="mt-2">
        <a class="btn btn-sm btn-outline-secondary" href="actions_pdf.php?case_id=<?= $case_id ?>" target="_blank">PDF actions</a>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-12 col-lg-4">
    <div class="card p-4">
      <h2 class="h6">Identité dossier</h2>
      <div class="small text-muted mb-2">Signalétique de base</div>
      <div class="mb-2"><span class="text-muted">Téléphone:</span> <?= h($case['phone']) ?></div>
      <div class="mb-2"><span class="text-muted">Email:</span> <?= h($case['email']) ?></div>
      <div class="mb-2"><span class="text-muted">Adresse:</span> <?= h($case['address']) ?></div>
      <div class="mb-2"><span class="text-muted">GPS:</span> <?= h($case['gps_lat']) ?>, <?= h($case['gps_lng']) ?></div>
      <div class="small text-muted">Créé: <?= h($case['created_at']) ?></div>
    </div>

    <div class="card p-4 mt-3">
      <h2 class="h6">Rapports</h2>
      <div class="d-grid gap-2">
        <a class="btn btn-outline-primary" href="global_report_pdf.php?case_id=<?= $case_id ?>" target="_blank">PDF global</a>
        <?php for($l=1;$l<=5;$l++): ?>
          <a class="btn btn-outline-secondary" href="consult_pdf.php?level=<?= $l ?>&case_id=<?= $case_id ?>" target="_blank">PDF Consulting <?= $l ?></a>
        <?php endfor; ?>
        <a class="btn btn-outline-secondary" href="actions_pdf.php?case_id=<?= $case_id ?>" target="_blank">PDF actions</a>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/_layout_bottom.php'; ?>
