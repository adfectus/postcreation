<?php
require_once __DIR__ . '/_init.php';
$page_title = 'Dashboard';
$cases = case_list();
include __DIR__ . '/_layout_top.php';
?>
<div class="row g-3">
  <div class="col-12 col-lg-4">
    <div class="card p-4">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <div class="text-muted">Dossiers</div>
          <div class="h3 m-0"><?= count($cases) ?></div>
        </div>
        <a class="btn btn-primary" href="case_new.php">Nouveau dossier</a>
      </div>
      <hr>
      <div class="small text-muted">Accès rapides</div>
      <div class="d-grid gap-2 mt-2">
        <a class="btn btn-outline-secondary" href="actions_list.php">Journal d’actions (global)</a>
      </div>
    </div>
  </div>
  <div class="col-12 col-lg-8">
    <div class="card p-4">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="h5 m-0">Liste des dossiers</h2>
      </div>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr>
              <th>ID</th>
              <th>Porteur / Bénéficiaire</th>
              <th>Projet</th>
              <th class="text-nowrap">Scores (C1..C5)</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($cases as $c):
            $scores = [];
            for ($lvl=1;$lvl<=5;$lvl++) {
              $row = consult_latest($lvl, (int)$c['id']);
              $pct = $row ? (float)$row['score_pct'] : null;
              $risk = $row ? (string)$row['risk'] : '';
              $scores[$lvl] = [$pct, $risk];
            }
          ?>
            <tr>
              <td class="fw-semibold">#<?= (int)$c['id'] ?></td>
              <td><?= h($c['beneficiary_name']) ?></td>
              <td><?= h($c['project_name']) ?></td>
              <td>
                <div class="d-flex flex-wrap gap-1">
                  <?php for ($lvl=1;$lvl<=5;$lvl++):
                    [$pct,$risk] = $scores[$lvl];
                    $label = $pct===null ? '—' : (string)$pct.'%';
                    $cls = 'bg-secondary-subtle text-secondary';
                    if ($risk==='VERT') $cls='bg-success-subtle text-success';
                    if ($risk==='ORANGE') $cls='bg-warning-subtle text-warning';
                    if ($risk==='ROUGE') $cls='bg-danger-subtle text-danger';
                  ?>
                    <span class="badge <?= $cls ?>">C<?= $lvl ?>: <?= h($label) ?></span>
                  <?php endfor; ?>
                </div>
              </td>
              <td class="text-end">
                <a class="btn btn-sm btn-outline-primary" href="case_view.php?id=<?= (int)$c['id'] ?>">Ouvrir</a>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>
