<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_ui.php';
$case_id = (int)($_GET['case_id'] ?? 0);
$case = case_get($case_id);
if (!$case) { http_response_code(404); echo 'Dossier introuvable'; exit; }
$edit_id = (int)($_GET['edit_id'] ?? 0);
$item = $edit_id ? inventory_get($edit_id) : null;
if ($edit_id && (!$item || (int)$item['case_id'] !== $case_id)) { http_response_code(404); echo 'Matériel introuvable'; exit; }
$page_title = $edit_id ? 'Éditer matériel' : 'Ajouter matériel';
include __DIR__ . '/_layout_top.php';
$defaultProv = $item['province_code'] ?? '000';
$projectCode = inventory_project_code($case_id);
$nextSerial = $item ? (int)$item['serial_no'] : inventory_next_serial($case_id);
$previewCode = inventory_build_code($defaultProv, $projectCode, $nextSerial);
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <div>
    <div class="text-muted">Dossier #<?= h($case_id) ?></div>
    <h1 class="h4 mb-1"><?= h($page_title) ?></h1>
    <div class="small text-muted"><?= h($case['project_name']) ?></div>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="inventory_list.php?case_id=<?= h($case_id) ?>">Retour inventaire</a>
  </div>
</div>

<div class="card p-4">
  <form method="post" enctype="multipart/form-data" action="inventory_save.php">
    <input type="hidden" name="case_id" value="<?= h($case_id) ?>">
    <input type="hidden" name="edit_id" value="<?= h($edit_id) ?>">

    <div class="row g-3">
      <div class="col-12 col-lg-4">
        <label class="form-label">Code province (3 chiffres)</label>
        <input class="form-control" name="province_code" value="<?= h($defaultProv) ?>" maxlength="3" pattern="\d{3}">
        <div class="form-text">Format code inventaire: <strong>PPP</strong><strong><?= h($projectCode) ?></strong><strong><?= h(str_pad((string)$nextSerial,4,'0',STR_PAD_LEFT)) ?></strong></div>
        <div class="mt-2">Aperçu code: <span class="badge bg-light text-dark border"><?= h($previewCode) ?></span></div>
      </div>
      <div class="col-12 col-lg-8">
        <label class="form-label">Nom du matériel</label>
        <input class="form-control" name="item_name" required value="<?= h($item['item_name'] ?? '') ?>">
      </div>

      <div class="col-12 col-lg-4">
        <label class="form-label">Catégorie</label>
        <input class="form-control" name="category" value="<?= h($item['category'] ?? '') ?>">
      </div>
      <div class="col-12 col-lg-4">
        <label class="form-label">Marque</label>
        <input class="form-control" name="brand" value="<?= h($item['brand'] ?? '') ?>">
      </div>
      <div class="col-12 col-lg-4">
        <label class="form-label">Modèle</label>
        <input class="form-control" name="model" value="<?= h($item['model'] ?? '') ?>">
      </div>

      <div class="col-12 col-lg-4">
        <label class="form-label">Fournisseur</label>
        <input class="form-control" name="supplier" value="<?= h($item['supplier'] ?? '') ?>">
      </div>
      <div class="col-12 col-lg-4">
        <label class="form-label">Acheteur</label>
        <input class="form-control" name="buyer" value="<?= h($item['buyer'] ?? '') ?>">
      </div>
      <div class="col-12 col-lg-4">
        <label class="form-label">Date d'achat</label>
        <input class="form-control" name="purchase_date" placeholder="YYYY-MM-DD" value="<?= h($item['purchase_date'] ?? '') ?>">
      </div>

      <div class="col-12 col-lg-4">
        <label class="form-label">Prix d'achat</label>
        <input class="form-control" type="number" step="0.01" name="purchase_price" value="<?= h($item['purchase_price'] ?? 0) ?>">
      </div>
      <div class="col-12 col-lg-8">
        <label class="form-label">Notes</label>
        <textarea class="form-control" rows="3" name="notes"><?= h($item['notes'] ?? '') ?></textarea>
      </div>

      <div class="col-12">
        <label class="form-label">Photo (facture ou matériel)</label>
        <input class="form-control" type="file" name="photo">
        <?php if (!empty($item['photo_path'])): ?>
          <div class="form-text">Actuel: <a href="<?= h($item['photo_path']) ?>" target="_blank">Voir</a></div>
        <?php endif; ?>
      </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-3">
      <button class="btn btn-primary"><?= $edit_id ? 'Enregistrer' : 'Ajouter' ?></button>
    </div>
  </form>
</div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>
