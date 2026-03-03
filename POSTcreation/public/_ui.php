<?php
require_once __DIR__ . '/../app/schemas.php';

function render_meta_fields(int $level, array $data): void {
  $schemas = consulting_schemas();
  $def = $schemas[$level] ?? null;
  foreach (($def['meta'] ?? []) as $f) {
    $k = $f['key'];
    $label = $f['label'];
    $type = $f['type'] ?? 'text';
    $val = $data[$k] ?? '';
    $placeholder = $f['placeholder'] ?? '';
    echo '<div class="mb-3">';
    echo '<label class="form-label">' . h($label) . '</label>';
    if ($type === 'textarea') {
      echo '<textarea class="form-control" name="' . h($k) . '" rows="3" placeholder="' . h($placeholder) . '">' . h($val) . '</textarea>';
    } elseif ($type === 'select') {
      echo '<select class="form-select" name="' . h($k) . '">';
      foreach (($f['options'] ?? []) as $opt) {
        $sel = ((string)$opt === (string)$val) ? 'selected' : '';
        echo '<option ' . $sel . '>' . h($opt) . '</option>';
      }
      echo '</select>';
    } else {
      $inputType = ($type === 'number') ? 'number' : (($type === 'date') ? 'date' : 'text');
      if ($type === 'url') $inputType = 'url';
      echo '<input class="form-control" type="' . h($inputType) . '" name="' . h($k) . '" value="' . h($val) . '" placeholder="' . h($placeholder) . '">';
    }
    echo '</div>';
  }
}

function render_upload_fields(int $level): void {
  $schemas = consulting_schemas();
  $def = $schemas[$level] ?? null;
  if (empty($def['uploads'])) return;
  echo '<div class="row g-3">';
  foreach ($def['uploads'] as $u) {
    echo '<div class="col-12 col-md-6">';
    echo '<label class="form-label">' . h($u['label']) . '</label>';
    echo '<input class="form-control" type="file" name="' . h($u['key']) . '" accept="image/*">';
    echo '<div class="form-text">Photo (JPG/PNG/WebP) depuis mobile ou PC.</div>';
    echo '</div>';
  }
  echo '</div>';
}

function render_score_fields(int $level, array $data): void {
  $schemas = consulting_schemas();
  $def = $schemas[$level] ?? null;
  foreach (($def['sections'] ?? []) as $section => $qs) {
    echo '<div class="card p-3 mb-3">';
    echo '<div class="fw-semibold mb-2">' . h($section) . '</div>';
    foreach ($qs as $q) {
      $k = $q['key'];
      $val = isset($data[$k]) ? (int)$data[$k] : 0;
      echo '<div class="d-flex align-items-center justify-content-between gap-3 border-top pt-2 mt-2">';
      echo '<div class="small">' . h($q['label']) . '</div>';
      echo '<div style="min-width:180px">';
      echo '<select class="form-select form-select-sm" name="' . h($k) . '">';
      for ($i=0; $i<=4; $i++) {
        $sel = ($i === $val) ? 'selected' : '';
        echo '<option value="' . $i . '" ' . $sel . '>' . $i . '</option>';
      }
      echo '</select>';
      echo '<div class="form-text">0 inexistant – 4 maîtrisé</div>';
      echo '</div>';
      echo '</div>';
    }
    echo '</div>';
  }
}

// Backward-compatible alias (some pages call render_scoring_fields)
function render_scoring_fields(int $level, array $data): void {
  render_score_fields($level, $data);
}
