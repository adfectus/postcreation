<?php
require_once __DIR__ . '/_init.php';
$level = (int)($_GET['lvl'] ?? 0);
$case_id = (int)($_GET['case_id'] ?? 0);
$schemas = consulting_schemas();
if ($level < 1 || $level > 5 || !isset($schemas[$level])) { http_response_code(400); echo 'Niveau invalide'; exit; }
$case = case_get($case_id);
if (!$case) { http_response_code(404); echo 'Dossier introuvable'; exit; }
$row = consult_decode(consult_latest($level, $case_id));
$data = $row['data'] ?? [];
$page_title = 'Consulting ' . $level;
include __DIR__ . '/_layout_top.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="text-muted">Dossier #<?= (int)$case_id ?></div>
    <h1 class="h4 mb-0"><?= h($schemas[$level]['title']) ?></h1>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="case_view.php?id=<?= (int)$case_id ?>">Retour</a>
    <a class="btn btn-primary" href="consult<?= (int)$level ?>_edit.php?case_id=<?= (int)$case_id ?>">Modifier</a>
    <a class="btn btn-dark" href="consult<?= (int)$level ?>_pdf.php?case_id=<?= (int)$case_id ?>" target="_blank">PDF</a>
  </div>
</div>

<div class="row g-3">
  <div class="col-12 col-lg-4">
    <div class="card p-3">
      <div class="text-muted small">Score</div>
      <div class="d-flex align-items-center justify-content-between">
        <div class="display-6 m-0"><?= h($row['score_pct'] ?? '0') ?>%</div>
        <?php $risk = $row['risk'] ?? ''; ?>
        <span class="badge bg-<?= $risk==='VERT'?'success':($risk==='ORANGE'?'warning text-dark':'danger') ?> px-3 py-2"><?= h($risk) ?></span>
      </div>
    </div>
  </div>
  <div class="col-12 col-lg-8">
    <div class="card p-3">
      <div class="fw-semibold mb-2">Informations collectées</div>
      <div class="row g-2">
        <?php foreach (($schemas[$level]['meta'] ?? []) as $f): 
          $k = $f['key'];
          $v = trim((string)($data[$k] ?? ''));
          if ($v==='') continue;
        ?>
          <div class="col-12">
            <div class="small text-muted"><?= h($f['label']) ?></div>
            <div><?= nl2br(h($v)) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-12">
    <div class="card p-3">
      <div class="fw-semibold mb-2">Scoring détaillé (0–4)</div>
      <?php foreach (($schemas[$level]['sections'] ?? []) as $section => $qs): ?>
        <div class="mt-3">
          <div class="small text-muted fw-semibold"><?= h($section) ?></div>
          <div class="table-responsive">
            <table class="table table-sm align-middle">
              <thead><tr><th>Critère</th><th style="width:120px">Note</th><th style="width:120px">Poids</th></tr></thead>
              <tbody>
              <?php foreach ($qs as $q): $k = $q['key']; ?>
                <tr>
                  <td><?= h($q['label']) ?></td>
                  <td><span class="badge bg-light text-dark border"><?= (int)($data[$k] ?? 0) ?>/4</span></td>
                  <td><span class="text-muted"><?= h($q['weight']) ?></span></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endforeach; ?>

      <?php if (!empty($data['notes'])): ?>
        <div class="mt-3">
          <div class="small text-muted fw-semibold">Notes</div>
          <div><?= nl2br(h($data['notes'])) ?></div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>
