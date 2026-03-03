<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_ui.php';
$case_id = (int)($_GET['case_id'] ?? 0);
$case = case_get($case_id);
if (!$case) { http_response_code(404); echo 'Dossier introuvable'; exit; }
$page_title = 'Inventaire – Dossier #' . $case_id;
$items = inventory_list_by_case($case_id);
include __DIR__ . '/_layout_top.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <div>
    <div class="text-muted">Dossier #<?= h($case_id) ?></div>
    <h1 class="h4 mb-1">Inventaire matériel</h1>
    <div class="small text-muted"><?= h($case['project_name']) ?> · <?= h($case['beneficiary_name']) ?></div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-outline-secondary" href="case_view.php?id=<?= h($case_id) ?>">Retour dossier</a>
    <a class="btn btn-outline-primary" href="inventory_barcodes.php?case_id=<?= h($case_id) ?>" target="_blank">PDF codes-barres</a>
    <a class="btn btn-outline-primary" href="inventory_scan.php?case_id=<?= h($case_id) ?>">Scanner</a>
    <a class="btn btn-primary" href="inventory_new.php?case_id=<?= h($case_id) ?>">Ajouter matériel</a>
  </div>
</div>

<div class="card p-4">
  <?php if (!$items): ?>
    <div class="text-muted">Aucun matériel enregistré.</div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th>Code</th>
          <th>Matériel</th>
          <th>Catégorie</th>
          <th>Prix</th>
          <th>Achat</th>
          <th>Photo</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $it): ?>
          <tr>
            <td class="fw-semibold"><span class="badge bg-light text-dark border"><?= h($it['inventory_code']) ?></span></td>
            <td><?= h($it['item_name']) ?></td>
            <td class="small text-muted"><?= h($it['category']) ?></td>
            <td><?= h(number_format((float)$it['purchase_price'], 2, '.', ' ')) ?></td>
            <td class="small text-muted"><?= h($it['purchase_date']) ?></td>
            <td>
              <?php if (!empty($it['photo_path'])): ?>
                <a href="<?= h($it['photo_path']) ?>" target="_blank">Voir</a>
              <?php else: ?>—<?php endif; ?>
            </td>
            <td class="text-end">
              <div class="btn-group btn-group-sm">
                <a class="btn btn-outline-secondary" href="inventory_new.php?case_id=<?= h($case_id) ?>&edit_id=<?= (int)$it['id'] ?>">Éditer</a>
                <a class="btn btn-outline-danger" href="inventory_delete.php?id=<?= (int)$it['id'] ?>&case_id=<?= h($case_id) ?>" onclick="return confirm('Supprimer ce matériel ?')">Supprimer</a>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>
