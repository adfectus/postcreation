<?php
require_once __DIR__ . '/simple_pdf.php';

/**
 * PDF Theme (cabinet style)
 * Colors are expressed in 0..1 RGB.
 */
function pdf_theme(): array {
  return [
    'accent' => [0.12, 0.38, 0.84],   // blue
    'accent2'=> [0.58, 0.21, 0.86],   // purple
    'green'  => [0.10, 0.62, 0.35],
    'orange' => [0.95, 0.55, 0.10],
    'red'    => [0.86, 0.20, 0.22],
    'ink'    => [0.08, 0.10, 0.14],
    'muted'  => [0.40, 0.45, 0.52],
    'line'   => [0.86, 0.88, 0.91],
    'soft'   => [0.96, 0.97, 0.98],
    'chip'   => [0.93, 0.95, 0.98],
  ];
}

/**
 * Store per-document rendering context so helpers can draw consistent headers on new pages.
 */
function _pdf_ctx_set(SimplePDF $pdf, array $ctx): void {
  static $REG = [];
  $REG[spl_object_id($pdf)] = $ctx;
}
function _pdf_ctx_get(SimplePDF $pdf): array {
  static $REG = [];
  return $REG[spl_object_id($pdf)] ?? [];
}

function pdf_add_page(SimplePDF $pdf): void {
  $ctx = _pdf_ctx_get($pdf);
  $pdf->addPage();
  if (empty($ctx)) return;

  $theme = $ctx['theme'];
  $title = $ctx['title'];
  $meta  = $ctx['meta'];
  $page  = ($ctx['page'] ?? 1) + 1;
  $ctx['page'] = $page;
  _pdf_ctx_set($pdf, $ctx);

  // Top bar
  $pdf->setRGB($theme['soft'][0], $theme['soft'][1], $theme['soft'][2]);
  $pdf->rect(0, 805, 595.28, 36, true);

  $pdf->setRGB($theme['ink'][0], $theme['ink'][1], $theme['ink'][2]);
  $pdf->setFont(11);
  $pdf->text(40, 828, $title);

  // Meta chips (first 3)
  $chips = [];
  foreach ($meta as $k=>$v) {
    if ($v === '' || $v === null) continue;
    $chips[] = $k . ': ' . $v;
    if (count($chips) >= 3) break;
  }
  if (!empty($chips)) {
    $pdf->setRGB($theme['muted'][0], $theme['muted'][1], $theme['muted'][2]);
    $pdf->setFont(9);
    $pdf->textWrap(40, 812, 515, 11, implode('   |   ', $chips), 9);
  }

  // Divider
  $pdf->setRGB($theme['line'][0], $theme['line'][1], $theme['line'][2]);
  $pdf->setLineWidth(1);
  $pdf->line(40, 802, 555, 802);
  $pdf->setLineWidth(1);
}

/**
 * Create a new PDF with a cabinet-style header.
 * Kept function name for backward compatibility.
 */
function pdf_new_doc(string $title, array $meta = []): SimplePDF {
  $theme = pdf_theme();
  $pdf = new SimplePDF('A4');
  $pdf->addPage();
  _pdf_ctx_set($pdf, ['title'=>$title, 'meta'=>$meta, 'theme'=>$theme, 'page'=>1]);

  // Cover header band
  $pdf->setRGB($theme['accent'][0], $theme['accent'][1], $theme['accent'][2]);
  $pdf->rect(0, 760, 595.28, 82, true);

  $pdf->setRGB(1,1,1);
  $pdf->setFont(20);
  $pdf->text(40, 815, $title);

  // Meta chips
  $pdf->setFont(10);
  $pdf->setRGB($theme['chip'][0], $theme['chip'][1], $theme['chip'][2]);
  $pdf->rect(40, 772, 515, 26, true);

  $line = [];
  foreach ($meta as $k=>$v) {
    if ($v === '' || $v === null) continue;
    $line[] = $k . ': ' . $v;
  }
  $pdf->setRGB($theme['ink'][0], $theme['ink'][1], $theme['ink'][2]);
  if (!empty($line)) {
    $pdf->textWrap(50, 790, 495, 12, implode('   |   ', $line), 10);
  }

  // thin divider
  $pdf->setRGB($theme['line'][0], $theme['line'][1], $theme['line'][2]);
  $pdf->line(40, 752, 555, 752);

  return $pdf;
}

/**
 * Ensure space; create new page with consistent header.
 */
function pdf_ensure_y(SimplePDF $pdf, float &$y, float $minY = 90): void {
  if ($y < $minY) {
    pdf_add_page($pdf);
    $y = 770;
  }
}

function pdf_section(SimplePDF $pdf, float &$y, string $title): void {
  $theme = _pdf_ctx_get($pdf)['theme'] ?? pdf_theme();
  $y -= 14;
  pdf_ensure_y($pdf, $y, 120);

  // Card header
  $pdf->setRGB($theme['soft'][0], $theme['soft'][1], $theme['soft'][2]);
  $pdf->rect(40, $y-18, 515, 22, true);

  // Left accent bar
  $pdf->setRGB($theme['accent2'][0], $theme['accent2'][1], $theme['accent2'][2]);
  $pdf->rect(40, $y-18, 6, 22, true);

  $pdf->setRGB($theme['ink'][0], $theme['ink'][1], $theme['ink'][2]);
  $pdf->setFont(12);
  $pdf->text(52, $y-2, $title);
  $y -= 26;
}

function pdf_kv(SimplePDF $pdf, float &$y, array $rows): void {
  $theme = _pdf_ctx_get($pdf)['theme'] ?? pdf_theme();
  $pdf->setFont(10);

  foreach ($rows as $label=>$value) {
    if ($value === '' || $value === null) continue;
    pdf_ensure_y($pdf, $y, 90);

    // Row background
    $pdf->setRGB($theme['chip'][0], $theme['chip'][1], $theme['chip'][2]);
    $pdf->rect(40, $y-14, 515, 18, true);

    $pdf->setRGB($theme['muted'][0], $theme['muted'][1], $theme['muted'][2]);
    $pdf->setFont(9);
    $pdf->text(46, $y-1, (string)$label);

    $pdf->setRGB($theme['ink'][0], $theme['ink'][1], $theme['ink'][2]);
    $pdf->setFont(10);
    $y2 = $pdf->textWrap(200, $y-1, 345, 12, (string)$value, 10);
    $y = min($y2, $y-14) - 10;
  }
}

function pdf_score_badge(SimplePDF $pdf, float $x, float $y, float $pct, string $risk): void {
  $theme = _pdf_ctx_get($pdf)['theme'] ?? pdf_theme();
  $risk = strtoupper(trim($risk));
  $c = $theme['accent'];
  if ($risk === 'VERT') $c = $theme['green'];
  if ($risk === 'ORANGE') $c = $theme['orange'];
  if ($risk === 'ROUGE') $c = $theme['red'];

  $w = 140; $h = 26;
  $pdf->setRGB($c[0], $c[1], $c[2]);
  $pdf->rect($x, $y-18, $w, $h, true);

  $pdf->setRGB(1,1,1);
  $pdf->setFont(11);
  $pdf->text($x+10, $y-2, 'Score ' . number_format($pct, 1, ',', ' ') . '%');
  $pdf->setFont(10);
  $pdf->text($x+96, $y-2, $risk);
}

/**
 * Simple progress bar (0..1)
 */
function pdf_progress(SimplePDF $pdf, float $x, float $y, float $w, float $h, float $ratio, array $color): void {
  $theme = _pdf_ctx_get($pdf)['theme'] ?? pdf_theme();
  $ratio = max(0.0, min(1.0, $ratio));

  $pdf->setRGB($theme['line'][0], $theme['line'][1], $theme['line'][2]);
  $pdf->rect($x, $y, $w, $h, true);

  $pdf->setRGB($color[0], $color[1], $color[2]);
  $pdf->rect($x, $y, $w*$ratio, $h, true);
}

/**
 * KPI block with mini-bars.
 */
function pdf_kpi_block(SimplePDF $pdf, float &$y, array $kpis): void {
  $theme = _pdf_ctx_get($pdf)['theme'] ?? pdf_theme();
  pdf_section($pdf, $y, 'KPIs & performance (synthèse)');

  $x0 = 46;
  $barW = 260;
  $barH = 8;

  $items = $kpis['items'] ?? [];
  foreach ($items as $it) {
    pdf_ensure_y($pdf, $y, 110);
    $label = (string)($it['label'] ?? '');
    $value = (string)($it['value'] ?? '');
    $ratio = (float)($it['ratio'] ?? 0);
    $color = (array)($it['color'] ?? $theme['accent']);

    $pdf->setRGB($theme['ink'][0], $theme['ink'][1], $theme['ink'][2]);
    $pdf->setFont(10);
    $pdf->text($x0, $y, $label);

    $pdf->setRGB($theme['muted'][0], $theme['muted'][1], $theme['muted'][2]);
    $pdf->setFont(10);
    $pdf->text($x0+360, $y, $value);

    pdf_progress($pdf, $x0, $y-14, $barW, $barH, $ratio, $color);
    $y -= 26;
  }
}

/**
 * Actions as "PC d'actions" table.
 */
function pdf_actions(SimplePDF $pdf, float &$y, array $actions): void {
  $theme = _pdf_ctx_get($pdf)['theme'] ?? pdf_theme();

  if (empty($actions)) {
    $pdf->setRGB($theme['muted'][0], $theme['muted'][1], $theme['muted'][2]);
    $pdf->setFont(10);
    $pdf->text(46, $y, 'Aucune action enregistrée.');
    $y -= 14;
    return;
  }

  $cols = [
    ['w'=>70, 't'=>'Date'],
    ['w'=>85, 't'=>'Type'],
    ['w'=>75, 't'=>'Statut'],
    ['w'=>285, 't'=>'PC d’actions (sujet, constatation, observation, prochaine étape)'],
  ];

  pdf_ensure_y($pdf, $y, 140);
  $pdf->setRGB($theme['accent'][0], $theme['accent'][1], $theme['accent'][2]);
  $pdf->rect(40, $y-16, 515, 20, true);

  $pdf->setRGB(1,1,1);
  $pdf->setFont(10);
  $x = 46;
  foreach ($cols as $c) { $pdf->text($x, $y-1, $c['t']); $x += $c['w']; }
  $y -= 26;

  $rowAlt = false;
  $pdf->setFont(9);

  foreach ($actions as $a) {
    pdf_ensure_y($pdf, $y, 110);

    $rowAlt = !$rowAlt;
    if ($rowAlt) {
      $pdf->setRGB($theme['soft'][0], $theme['soft'][1], $theme['soft'][2]);
      $pdf->rect(40, $y-56, 515, 58, true);
    }

    $date = trim((string)($a['done_date'] ?? '')) !== '' ? (string)$a['done_date'] : (string)($a['planned_date'] ?? '');
    $type = (string)($a['type'] ?? '');
    $status = (string)($a['status'] ?? '');

    $detailsParts = [];
    foreach ([
      'subject'=>'Sujet',
      'location'=>'Lieu',
      'participants'=>'Participants',
      'constatation'=>'Constatation',
      'observation'=>'Observation',
      'next_step'=>'Prochaine étape'
    ] as $k=>$lab) {
      $v = trim((string)($a[$k] ?? ''));
      if ($v !== '') $detailsParts[] = $lab . ': ' . $v;
    }
    $details = implode(' | ', $detailsParts);

    $pdf->setRGB($theme['ink'][0], $theme['ink'][1], $theme['ink'][2]);
    $pdf->text(46, $y, $date);

    $pdf->setRGB($theme['muted'][0], $theme['muted'][1], $theme['muted'][2]);
    $pdf->textWrap(116, $y, 80, 11, $type, 9);

    $pill = $theme['chip'];
    $stU = strtoupper($status);
    if (strpos($stU, 'FAIT') !== false || strpos($stU, 'DONE') !== false) $pill = $theme['green'];
    elseif (strpos($stU, 'EN COURS') !== false) $pill = $theme['orange'];
    elseif (strpos($stU, 'RETARD') !== false) $pill = $theme['red'];

    $pdf->setRGB($pill[0], $pill[1], $pill[2]);
    $pdf->rect(205, $y-10, 70, 14, true);
    $pdf->setRGB(1,1,1);
    $pdf->textWrap(210, $y, 65, 11, $status, 9);

    $pdf->setRGB($theme['ink'][0], $theme['ink'][1], $theme['ink'][2]);
    $y2 = $pdf->textWrap(286, $y, 260, 11, $details, 9);

    $y = min($y2, $y-14) - 12;
  }
}
