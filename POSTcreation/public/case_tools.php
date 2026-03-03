<?php
// Simple hub to access all consultings and PDFs for a given case.
$case_id = isset($_GET['case_id']) ? (int)$_GET['case_id'] : 0;
if ($case_id <= 0) { http_response_code(400); echo "Missing case_id"; exit; }

$links = [
  ['label' => 'Consulting 1 (Signalétique)', 'edit' => "consult1_edit.php?case_id=$case_id", 'pdf' => "consult1_pdf.php?case_id=$case_id"],
  ['label' => 'Consulting 2 (Structuration)', 'edit' => "consult2_edit.php?case_id=$case_id", 'pdf' => "consult2_pdf.php?case_id=$case_id"],
  ['label' => 'Consulting 3 (Social)', 'edit' => "consult3_edit.php?case_id=$case_id", 'pdf' => "consult3_pdf.php?case_id=$case_id"],
  ['label' => 'Consulting 4 (Finance & KPI)', 'edit' => "consult4_edit.php?case_id=$case_id", 'pdf' => "consult4_pdf.php?case_id=$case_id"],
  ['label' => 'Consulting 5 (Management)', 'edit' => "consult5_edit.php?case_id=$case_id", 'pdf' => "consult5_pdf.php?case_id=$case_id"],
];

function h($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Outils dossier #<?= h($case_id) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h4 class="mb-0">Outils du dossier #<?= h($case_id) ?></h4>
      <div class="text-muted">Accès rapide aux consultings et aux PDFs.</div>
    </div>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-secondary" href="case_view.php?id=<?= h($case_id) ?>">Retour dossier</a>
      <a class="btn btn-dark" href="global_report_pdf.php?case_id=<?= h($case_id) ?>">PDF Global</a>
      <a class="btn btn-primary" href="actions_list.php?case_id=<?= h($case_id) ?>">Journal d’actions</a>
    </div>
  </div>

  <div class="row g-3">
    <?php foreach ($links as $it): ?>
      <div class="col-md-6">
        <div class="card shadow-sm">
          <div class="card-body">
            <div class="fw-semibold mb-2"><?= h($it['label']) ?></div>
            <div class="d-flex gap-2 flex-wrap">
              <a class="btn btn-outline-primary" href="<?= h($it['edit']) ?>">Ouvrir / éditer</a>
              <a class="btn btn-outline-dark" href="<?= h($it['pdf']) ?>">PDF</a>
            </div>
            <div class="text-muted mt-2" style="font-size:.9rem;">Si une page n’existe pas encore, elle retournera 404 : on l’ajoute ensuite.</div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
</body>
</html>
