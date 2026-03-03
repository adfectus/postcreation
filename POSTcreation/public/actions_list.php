<?php
require_once __DIR__ . '/_init.php';
$page_title = 'Journal d’actions';
$case_id = (int)($_GET['case_id'] ?? 0);
$actions = $case_id ? action_list_by_case($case_id) : action_list_all();
$case = $case_id ? case_get($case_id) : null;
include __DIR__ . '/_layout_top.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h4 m-0">Journal d’actions</h1>
    <?php if ($case): ?>
      <div class="text-muted">Dossier #<?= h($case_id) ?> — <?= h($case['project_name']) ?></div>
    <?php endif; ?>
  </div>
  <div class="d-flex gap-2">
    <?php if ($case_id): ?>
      <a class="btn btn-sm btn-outline-secondary" href="case_view.php?id=<?= h($case_id) ?>">Retour dossier</a>
      <a class="btn btn-sm btn-outline-secondary" href="actions_pdf.php?case_id=<?= h($case_id) ?>">PDF actions</a>
      <a class="btn btn-sm btn-primary" href="actions_new.php?case_id=<?= h($case_id) ?>">Nouvelle action</a>
    <?php else: ?>
      <a class="btn btn-sm btn-outline-secondary" href="actions_pdf.php">PDF global actions</a>
    <?php endif; ?>
  </div>
</div>

<div class="card p-0">
  <div class="table-responsive">
    <table class="table table-hover align-middle m-0">
      <thead class="table-light">
        <tr>
          <th>#</th>
          <th>Dossier</th>
          <th>Date</th>
          <th>Type</th>
          <th>Statut</th>
          <th>Sujet</th>
          <th style="width: 140px"></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($actions as $a):
        $date = trim((string)($a['done_date'] ?? '')) !== '' ? $a['done_date'] : ($a['planned_date'] ?? '');
        $cid = (int)($a['case_id'] ?? 0);
        $c = $case_id ? $case : case_get($cid);
      ?>
        <tr>
          <td><?= h($a['id']) ?></td>
          <td>
            <a class="text-decoration-none" href="case_view.php?id=<?= h($cid) ?>">#<?= h($cid) ?> — <?= h($c['project_name'] ?? '') ?></a>
          </td>
          <td><?= h($date) ?></td>
          <td><?= h($a['type'] ?? '') ?></td>
          <td><?= h($a['status'] ?? '') ?></td>
          <td class="text-truncate" style="max-width: 380px"><?= h($a['subject'] ?? '') ?></td>
          <td class="text-end">
            <a class="btn btn-sm btn-outline-secondary" href="actions_edit.php?id=<?= h($a['id']) ?><?= $case_id ? '&case_id=' . h($case_id) : '' ?>">Éditer</a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($actions)): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">Aucune action.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/_layout_bottom.php'; ?>
