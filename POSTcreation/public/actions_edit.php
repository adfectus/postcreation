<?php
require_once __DIR__ . '/_init.php';
$page_title = 'Modifier action';
$id = (int)($_GET['id'] ?? 0);
$a = action_get($id);
if (!$a) { http_response_code(404); echo 'Action introuvable'; exit; }
$case = case_get((int)$a['case_id']);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $p = $_POST;
  // keep existing attachments + add new
  $existing = json_decode($a['attachments_json'] ?? '[]', true) ?: [];
  $attachments = $existing;
  if (!empty($_FILES['attachments']) && !empty($_FILES['attachments']['name'][0])) {
    $dir = __DIR__ . '/uploads/actions/' . (int)$case['id'];
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    foreach ($_FILES['attachments']['name'] as $idx=>$name) {
      if ($_FILES['attachments']['error'][$idx] !== UPLOAD_ERR_OK) continue;
      $tmp = $_FILES['attachments']['tmp_name'][$idx];
      $base = preg_replace('/[^a-zA-Z0-9._-]/','_', basename((string)$name));
      $dest = $dir . '/' . time() . '_' . $base;
      if (move_uploaded_file($tmp, $dest)) {
        $attachments[] = 'uploads/actions/' . (int)$case['id'] . '/' . basename($dest);
      }
    }
  }
  $p['attachments'] = $attachments;
  action_update($id, $p);
  header('Location: actions_list.php?case_id=' . (int)$case['id']);
  exit;
}
include __DIR__ . '/_layout_top.php';
$attachments = json_decode($a['attachments_json'] ?? '[]', true) ?: [];
?>
<div class="card p-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
      <div class="text-muted">Dossier #<?= (int)$case['id'] ?> – <?= h($case['project_name']) ?></div>
      <h1 class="h5 m-0">Modifier une action</h1>
    </div>
    <a class="btn btn-outline-secondary" href="actions_list.php?case_id=<?= (int)$case['id'] ?>">Retour</a>
  </div>
  <hr>
  <form method="post" enctype="multipart/form-data">
    <?php include __DIR__ . '/partials/action_form_fields.php'; ?>
    <div class="mb-3">
      <label class="form-label">Ajouter des pièces jointes</label>
      <input class="form-control" type="file" name="attachments[]" multiple>
      <?php if ($attachments): ?>
        <div class="small text-muted mt-2">Pièces existantes : <?= h(implode(' , ', $attachments)) ?></div>
      <?php endif; ?>
    </div>
    <button class="btn btn-primary">Enregistrer</button>
  </form>
</div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>
