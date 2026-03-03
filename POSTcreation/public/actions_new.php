<?php
require_once __DIR__ . '/_init.php';
$page_title = 'Nouvelle action';
$case_id = (int)($_GET['case_id'] ?? 0);
$case = case_get($case_id);
if (!$case) { http_response_code(404); echo 'Dossier introuvable'; exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $p = $_POST;
  // attachments upload (optional)
  $attachments = [];
  if (!empty($_FILES['attachments']) && !empty($_FILES['attachments']['name'])) {
    $dir = __DIR__ . '/uploads/case_' . $case_id . '/actions';
    if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
    for ($i=0; $i<count($_FILES['attachments']['name']); $i++) {
      $name = basename($_FILES['attachments']['name'][$i]);
      if ($name === '') continue;
      $tmp = $_FILES['attachments']['tmp_name'][$i];
      $safe = preg_replace('/[^a-zA-Z0-9._-]/', '_', $name);
      $dest = $dir . '/' . time() . '_' . $safe;
      if (is_uploaded_file($tmp) && @move_uploaded_file($tmp, $dest)) {
        $attachments[] = str_replace(__DIR__, '', $dest);
      }
    }
  }
  $p['attachments'] = $attachments;
  action_create($case_id, $p);
  header('Location: actions_list.php?case_id=' . $case_id);
  exit;
}
include __DIR__ . '/_layout_top.php';
?>
<div class="row g-3">
  <div class="col-12 col-lg-8">
    <div class="card p-4">
      <h1 class="h5 mb-3">Nouvelle action – Dossier #<?= (int)$case_id ?></h1>
      <form method="post" enctype="multipart/form-data">
        <?php include __DIR__ . '/partials/action_fields.php'; ?>
        <div class="d-flex gap-2">
          <button class="btn btn-primary">Enregistrer</button>
          <a class="btn btn-outline-secondary" href="actions_list.php?case_id=<?= (int)$case_id ?>">Annuler</a>
        </div>
      </form>
    </div>
  </div>
</div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>
