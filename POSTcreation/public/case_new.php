<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_ui.php';
$page_title = 'Nouveau dossier';

$schemas = consulting_schemas();
$def = $schemas[1];
$data = [];

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $beneficiary = trim((string)($_POST['beneficiary_name'] ?? ''));
  $project = trim((string)($_POST['project_name'] ?? ''));
  if ($beneficiary === '' || $project === '') {
    $error = 'Veuillez renseigner le porteur (bénéficiaire) et le nom du projet.';
  } else {
    $case_id = case_create([
      'beneficiary_name'=>$beneficiary,
      'project_name'=>$project,
      'form_type'=>trim((string)($_POST['form_type'] ?? '')),
      'phone'=>trim((string)($_POST['phone'] ?? '')),
      'email'=>trim((string)($_POST['email'] ?? '')),
      'address'=>trim((string)($_POST['address'] ?? '')),
      'gps_lat'=>trim((string)($_POST['gps_lat'] ?? '')),
      'gps_lng'=>trim((string)($_POST['gps_lng'] ?? '')),
    ]);

    // Save Consulting 1 immediately (with scoring + meta + uploads)
    [$cdata, $pct, $risk] = consult_handle_post_with_uploads(1, $case_id, $_POST, $_FILES);
    consult_save(1, $case_id, $cdata, $pct, $risk);

    header('Location: case_view.php?id=' . $case_id);
    exit;
  }
}

include __DIR__ . '/_layout_top.php';
?>
<div class="row g-3">
  <div class="col-12">
    <div class="card p-4">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
          <div class="text-muted small">Étape 1</div>
          <h1 class="h4 m-0">Création dossier + Consulting 1 (signalétique)</h1>
        </div>
        <a class="btn btn-outline-secondary" href="dashboard.php">Retour</a>
      </div>
      <?php if ($error): ?>
        <div class="alert alert-danger mt-3"><?= h($error) ?></div>
      <?php endif; ?>

      <form method="post" enctype="multipart/form-data" class="mt-3">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Porteur / Bénéficiaire *</label>
            <input class="form-control" name="beneficiary_name" required value="<?= h($_POST['beneficiary_name'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Nom du projet *</label>
            <input class="form-control" name="project_name" required value="<?= h($_POST['project_name'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Téléphone</label>
            <input class="form-control" name="phone" value="<?= h($_POST['phone'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Email</label>
            <input class="form-control" name="email" value="<?= h($_POST['email'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Statut juridique</label>
            <select class="form-select" name="form_type">
              <?php foreach (['Auto-entrepreneur','Coopérative','Société','Association','Autre'] as $opt): ?>
                <option value="<?= h($opt) ?>" <?= (($opt==($_POST['form_type'] ?? ''))?'selected':'') ?>><?= h($opt) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <hr class="my-4">
        <h2 class="h6">Consulting 1 – Données détaillées</h2>
        <?php render_meta_fields(1, $_POST); ?>
        <?php render_upload_fields(1); ?>

        <hr class="my-4">
        <h2 class="h6">Scoring (0 = absent, 4 = excellent)</h2>
        <?php render_scoring_fields(1, $_POST); ?>

        <div class="mb-3">
          <label class="form-label">Notes / Observations générales</label>
          <textarea class="form-control" name="notes" rows="3"><?= h($_POST['notes'] ?? '') ?></textarea>
        </div>

        <div class="d-flex gap-2">
          <button class="btn btn-primary">Créer le dossier</button>
          <a class="btn btn-outline-secondary" href="dashboard.php">Annuler</a>
        </div>
      </form>
    </div>
  </div>
</div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>
