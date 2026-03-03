<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_ui.php';
require_login();

$lvl = (int)($_GET['lvl'] ?? 0);
$case_id = (int)($_GET['case_id'] ?? 0);

$schemas = consulting_schemas();
if (!isset($schemas[$lvl])) { http_response_code(404); echo "Niveau consulting introuvable"; exit; }
$schema = $schemas[$lvl];


function normalize_sections($sections): array {
  // Supports both formats:
  // A) ['Section title' => [ ['key'=>..], ... ], ...]
  // B) [ ['title'=>'..','questions'=>[...]], ... ]
  $out = [];
  if (!is_array($sections)) return $out;

  $is_assoc = false;
  foreach (array_keys($sections) as $k) { if (!is_int($k)) { $is_assoc = true; break; } }

  if ($is_assoc) {
    foreach ($sections as $title => $questions) {
      if (!is_array($questions)) $questions = [];
      $out[] = ['title' => (string)$title, 'questions' => $questions];
    }
  } else {
    foreach ($norm_sections as $sec) {
      if (!is_array($sec)) continue;
      if (isset($sec['questions'])) {
        $out[] = [
          'title' => (string)($sec['title'] ?? ''),
          'questions' => is_array($sec['questions']) ? $sec['questions'] : []
        ];
      } else {
        // fallback: if it's just a list of questions
        $out[] = ['title' => '', 'questions' => $sec];
      }
    }
  }
  return $out;
}


$case = case_get($case_id);
if (!$case) { http_response_code(404); echo "Dossier introuvable"; exit; }

function legacy_weighted_score(array $norm_sections, array $data): array {
  $sum = 0.0; $w = 0.0;
  foreach ($norm_sections as $sec) {
    foreach (($sec['questions'] ?? []) as $q) {
      $k = (string)($q['key'] ?? '');
      if ($k === '') continue;
      $wv = (float)($q['weight'] ?? 1.0);
      $v = isset($data[$k]) ? (int)$data[$k] : 0;
      if ($v < 0) $v = 0; if ($v > 4) $v = 4;
      $sum += $v * $wv;
      $w += 4.0 * $wv;
    }
  }
  $pct = ($w > 0) ? round(($sum / $w) * 100.0, 1) : 0.0;
  $risk = ($pct >= 70) ? 'VERT' : (($pct >= 45) ? 'ORANGE' : 'ROUGE');
  return [$pct, $risk];
}

$norm_sections = normalize_sections($schema['sections'] ?? []);

$row = consult_decode(consult_latest($lvl, $case_id));
$data = $row['data'] ?? [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $d = [];

  // Meta fields
  foreach (($schema['meta'] ?? []) as $f) {
    $k = (string)($f['key'] ?? '');
    if ($k === '') continue;
    $d[$k] = isset($_POST[$k]) ? trim((string)$_POST[$k]) : '';
  }

  // Scoring questions
  foreach ($norm_sections as $sec) {
    foreach (($sec['questions'] ?? []) as $q) {
      $k = (string)($q['key'] ?? '');
      if ($k === '') continue;
      $v = isset($_POST[$k]) ? (int)$_POST[$k] : 0;
      if ($v < 0) $v = 0; if ($v > 4) $v = 4;
      $d[$k] = $v;
    }
  }

  [$pct, $risk] = legacy_weighted_score($norm_sections, $d);
  consult_save($lvl, $case_id, $d, $pct, $risk);
  header('Location: case_view.php?id=' . $case_id);
  exit;
}

include __DIR__ . '/_layout_top.php';
?>
<div class="card p-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
      <div class="text-muted">Dossier #<?= h($case_id) ?> — <?= h($case['project_name'] ?? '') ?></div>
      <h1 class="h4 mb-0"><?= h($schema['title'] ?? ('Consulting ' . $lvl)) ?></h1>
    </div>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-secondary" href="case_view.php?id=<?= h($case_id) ?>">Retour dossier</a>
      <a class="btn btn-outline-primary" href="consult_pdf.php?lvl=<?= h($lvl) ?>&case_id=<?= h($case_id) ?>" target="_blank">PDF</a>
    </div>
  </div>
  <hr>

  <form method="post" class="mt-2">
    <?php if (!empty($schema['meta'])): ?>
      <h2 class="h6 mb-2">Informations</h2>
      <div class="row g-3">
        <?php foreach ($schema['meta'] as $f): 
          $k = (string)($f['key'] ?? '');
          if ($k==='') continue;
          $label = (string)($f['label'] ?? $k);
          $type = (string)($f['type'] ?? 'text');
          $val = $data[$k] ?? '';
          $opts = $f['options'] ?? [];
        ?>
          <div class="col-md-6">
            <label class="form-label"><?= h($label) ?></label>
            <?php if ($type === 'textarea'): ?>
              <textarea class="form-control" name="<?= h($k) ?>" rows="3"><?= h($val) ?></textarea>
            <?php elseif ($type === 'select'): ?>
              <select class="form-select" name="<?= h($k) ?>">
                <option value="">—</option>
                <?php foreach ($opts as $o): ?>
                  <option value="<?= h($o) ?>" <?= ((string)$val===(string)$o)?'selected':'' ?>><?= h($o) ?></option>
                <?php endforeach; ?>
              </select>
            <?php else: ?>
              <input class="form-control" type="<?= h($type) ?>" name="<?= h($k) ?>" value="<?= h($val) ?>">
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <hr class="my-4">
    <?php endif; ?>

    <h2 class="h6 mb-2">Scoring (0–4)</h2>
    <?php foreach ($norm_sections as $sec): ?>
      <div class="border rounded p-3 mb-3">
        <div class="fw-semibold mb-2"><?= h($sec['title'] ?? '') ?></div>
        <?php foreach (($sec['questions'] ?? []) as $q): 
          $k = (string)($q['key'] ?? '');
          if ($k==='') continue;
          $label = (string)($q['label'] ?? $k);
          $v = (int)($data[$k] ?? 0);
        ?>
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 border-top">
            <div style="max-width: 70%"><?= h($label) ?></div>
            <select class="form-select" style="width: 140px" name="<?= h($k) ?>">
              <?php for ($i=0;$i<=4;$i++): ?>
                <option value="<?= $i ?>" <?= ($v===$i)?'selected':'' ?>><?= $i ?></option>
              <?php endfor; ?>
            </select>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>

    <button class="btn btn-primary">Enregistrer</button>
  </form>
</div>
<?php include __DIR__ . '/_layout_bottom.php'; ?>
