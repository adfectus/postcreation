<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_ui.php';

$case_id = (int)($_GET['case_id'] ?? 0);
$case = case_get($case_id);
if (!$case) { http_response_code(404); echo 'Dossier introuvable'; exit; }

$level = 2;
$schemas = consulting_schemas();
$def = $schemas[$level];
$page_title = $def['title'];

// Load existing consulting 2
$row = consult_decode(consult_latest($level, $case_id));
$data = $row['data'] ?? [];

// Inventory list (module may or may not be installed)
function c2_inventory_items(int $case_id): array {
  if (function_exists('inventory_list_by_case')) {
    return inventory_list_by_case($case_id);
  }
  // Fallback: direct SQL if table exists
  try {
    $stmt = db()->prepare('SELECT * FROM inventory_items WHERE case_id=? ORDER BY id DESC');
    $stmt->execute([$case_id]);
    return $stmt->fetchAll();
  } catch (Throwable $e) {
    return [];
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  [$d, $pct, $risk] = consult_compute_from_post($level, $_POST);
  consult_save($level, $case_id, $d, $pct, $risk);
  header('Location: case_view.php?id=' . $case_id);
  exit;
}

$items = c2_inventory_items($case_id);

include __DIR__ . '/_layout_top.php';
?>

<div class="row g-3">
  <div class="col-12">
    <div class="card p-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <div class="text-muted">Dossier #<?= h($case_id) ?></div>
          <h1 class="h4 mb-0"><?= h($def['title']) ?></h1>
          <div class="text-muted small mt-1">Mode consulting : questions a choix (0-4) + informations structurees. L'inventaire est gere via le module codes-barres/scan.</div>
        </div>
        <div class="d-flex gap-2">
          <a class="btn btn-outline-secondary" href="case_view.php?id=<?= h($case_id) ?>">Retour dossier</a>
          <a class="btn btn-outline-primary" href="consult2_pdf.php?case_id=<?= h($case_id) ?>" target="_blank">PDF</a>
          <a class="btn btn-primary" href="inventory_scan.php">Scanner inventaire</a>
        </div>
      </div>

      <hr>

      <div class="row g-3">
        <div class="col-12">
          <div class="card p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
              <div class="fw-semibold">Inventaire (liste du dossier)</div>
              <div class="d-flex gap-2">
                <a class="btn btn-sm btn-outline-secondary" href="inventory_list.php?case_id=<?= h($case_id) ?>">Gerer</a>
                <a class="btn btn-sm btn-outline-secondary" href="inventory_barcodes.php?case_id=<?= h($case_id) ?>" target="_blank">Codes-barres PDF</a>
              </div>
            </div>
            <?php if (!$items): ?>
              <div class="text-muted mt-2">Aucun materiel saisi pour ce dossier.</div>
            <?php else: ?>
              <div class="table-responsive mt-3">
                <table class="table table-sm align-middle">
                  <thead>
                    <tr class="text-muted">
                      <th style="width:72px;">Photo</th>
                      <th>Code</th>
                      <th>Materiel</th>
                      <th style="width:140px;">Prix</th>
                      <th style="width:160px;" class="text-end">Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($items as $it): ?>
                      <?php $photo = (string)($it['photo_path'] ?? ''); ?>
                      <tr>
                        <td>
                          <?php if ($photo): ?>
                            <img src="<?= h($photo) ?>" alt="" style="width:56px;height:56px;object-fit:cover;border-radius:10px;border:1px solid #e5e7eb;">
                          <?php else: ?>
                            <div style="width:56px;height:56px;border-radius:10px;border:1px dashed #cbd5e1;" class="d-flex align-items-center justify-content-center text-muted small">N/A</div>
                          <?php endif; ?>
                        </td>
                        <td class="fw-semibold"><?= h($it['inventory_code'] ?? '') ?></td>
                        <td>
                          <div><?= h($it['item_name'] ?? '') ?></div>
                          <div class="text-muted small"><?= h($it['brand'] ?? '') ?> <?= h($it['model'] ?? '') ?></div>
                        </td>
                        <td><?= h($it['purchase_price'] ?? '') ?></td>
                        <td class="text-end">
                          <form class="d-inline" method="post" action="inventory_photo_save.php" enctype="multipart/form-data">
                            <input type="hidden" name="case_id" value="<?= h($case_id) ?>">
                            <input type="hidden" name="item_id" value="<?= h((int)$it['id']) ?>">
                            <input class="form-control form-control-sm d-none" id="ph<?= h((int)$it['id']) ?>" type="file" name="photo" accept="image/*" capture="environment" onchange="this.form.submit()">
                            <label class="btn btn-sm btn-outline-primary" for="ph<?= h((int)$it['id']) ?>">Photo</label>
                          </form>
                          <a class="btn btn-sm btn-outline-secondary" href="inventory_item_view.php?id=<?= h((int)$it['id']) ?>" target="_blank">Details</a>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <hr>

      <form method="post">
        <div class="row g-3">
          <div class="col-12 col-lg-5">
            <h2 class="h6 text-muted">Informations a collecter</h2>
            <?php render_meta_fields($level, $data); ?>
            <div class="alert alert-light border mt-3 mb-0">
              <div class="small text-muted">Astuce : gardez ces champs courts. Les preuves et details operationnels sont plutot dans le journal d'actions, l'inventaire et les pieces jointes.</div>
            </div>
          </div>

          <div class="col-12 col-lg-7">
            <h2 class="h6 text-muted">Questions (choix multiple 0-4)</h2>

            <?php
              // Render QCM as radios (compact)
              $legend = [
                0 => 'Non',
                1 => 'Faible',
                2 => 'Partiel',
                3 => 'Bon',
                4 => 'Maitrise',
              ];
              foreach (($def['sections'] ?? []) as $section => $qs) {
                echo '<div class="card p-3 mb-3">';
                echo '<div class="fw-semibold mb-2">' . h($section) . '</div>';
                foreach ($qs as $q) {
                  $k = $q['key'];
                  $val = isset($data[$k]) ? (int)$data[$k] : 0;
                  echo '<div class="border-top pt-2 mt-2">';
                  echo '<div class="small mb-2">' . h($q['label']) . '</div>';
                  echo '<div class="d-flex flex-wrap gap-2">';
                  for ($i=0; $i<=4; $i++) {
                    $id = 'q_' . $k . '_' . $i;
                    $checked = ($i === $val) ? 'checked' : '';
                    echo '<div class="form-check form-check-inline">';
                    echo '<input class="form-check-input" type="radio" name="' . h($k) . '" id="' . h($id) . '" value="' . $i . '" ' . $checked . '>'; 
                    echo '<label class="form-check-label small" for="' . h($id) . '">' . h($legend[$i]) . '</label>';
                    echo '</div>';
                  }
                  echo '</div>';
                  echo '</div>';
                }
                echo '</div>';
              }
            ?>

            <div class="mb-3">
              <label class="form-label">Notes / Observations (optionnel)</label>
              <textarea class="form-control" name="notes" rows="4"><?= h($data['notes'] ?? '') ?></textarea>
            </div>

            <div class="d-flex justify-content-end gap-2">
              <button class="btn btn-primary">Enregistrer</button>
            </div>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/_layout_bottom.php'; ?>
