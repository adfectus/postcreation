<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_ui.php';

$case_id = (int)($_GET['case_id'] ?? 0);
$case = case_get($case_id);
if (!$case) { http_response_code(404); echo 'Dossier introuvable'; exit; }

if (!function_exists('inventory_list_by_case')) {
  http_response_code(500);
  echo 'Module inventaire manquant.';
  exit;
}

$items = inventory_list_by_case($case_id);
$page_title = 'Codes-barres inventaire';
include __DIR__ . '/_layout_top.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
  <div>
    <div class="text-muted">Dossier #<?= h($case_id) ?></div>
    <h1 class="h4 mb-0">Codes-barres inventaire</h1>
    <div class="text-muted small mt-1"><?= h($case['project_name'] ?? '') ?> — <?= h($case['owner_name'] ?? ($case['beneficiary_name'] ?? '')) ?></div>
  </div>
  <div class="d-flex gap-2">
    <button class="btn btn-primary" onclick="window.print()">Imprimer / PDF</button>
    <a class="btn btn-outline-secondary" href="inventory_list.php?case_id=<?= h($case_id) ?>">Retour</a>
  </div>
</div>

<style>
@media print { .no-print{display:none!important;} }
.label-grid{display:grid; grid-template-columns:repeat(2,1fr); gap:16px;}
.label{border:1px solid #e5e7eb; border-radius:12px; padding:12px; background:#fff; break-inside:avoid;}
.label .code{font-weight:700; letter-spacing:0.5px;}
.smallmuted{color:#6b7280; font-size:12px;}
.thumb{width:44px;height:44px;border-radius:10px;object-fit:cover;border:1px solid #e5e7eb;}
@media print {
  .label{page-break-inside:avoid;}
  table{font-size:11px;}
}
</style>

<?php if (!$items): ?>
  <div class="text-muted">Aucun materiel.</div>
<?php else: ?>
  <div class="label-grid">
    <?php foreach ($items as $it): ?>
      <div class="label">
        <div class="d-flex justify-content-between">
          <div>
            <div class="code"><?= h($it['inventory_code']) ?></div>
            <div class="smallmuted"><?= h($it['item_name']) ?></div>
          </div>
          <div class="smallmuted">Dossier <?= h($case_id) ?></div>
        </div>
        <svg class="barcode" jsbarcode-format="CODE128" jsbarcode-value="<?= h($it['inventory_code']) ?>" jsbarcode-textmargin="0" jsbarcode-fontsize="12" jsbarcode-height="50"></svg>
      </div>
    <?php endforeach; ?>
  </div>

  <hr class="my-4">

  <div class="card p-3">
    <div class="fw-semibold mb-2">Listing materiel (extraction automatique)</div>
    <div class="table-responsive">
      <table class="table table-sm align-middle">
        <thead>
          <tr class="text-muted">
            <th style="width:56px;">Photo</th>
            <th>Code</th>
            <th>Materiel</th>
            <th>Marque/Modele</th>
            <th style="width:120px;">Prix</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $it): ?>
            <?php $p = (string)($it['photo_path'] ?? ''); ?>
            <tr>
              <td>
                <?php if ($p): ?>
                  <img class="thumb" src="<?= h($p) ?>" alt="">
                <?php else: ?>
                  <div class="text-muted small">—</div>
                <?php endif; ?>
              </td>
              <td class="fw-semibold"><?= h($it['inventory_code'] ?? '') ?></td>
              <td><?= h($it['item_name'] ?? '') ?></td>
              <td class="text-muted"><?= h(($it['brand'] ?? '') . ' ' . ($it['model'] ?? '')) ?></td>
              <td><?= h($it['purchase_price'] ?? '') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>
  document.querySelectorAll('.barcode').forEach(svg => {
    try { JsBarcode(svg, svg.getAttribute('jsbarcode-value'), {format:'CODE128', displayValue:true, height:50, fontSize:12, margin:0}); }
    catch(e) {}
  });
</script>

<?php include __DIR__ . '/_layout_bottom.php'; ?>
