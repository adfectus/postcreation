<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/../app/pdf_helpers.php';

$case_id = (int)($_GET['case_id'] ?? 0);
$case = case_get($case_id);
if (!$case) { http_response_code(404); echo 'Dossier introuvable'; exit; }

$actions = action_list_by_case($case_id);
$meta = [
  'Dossier' => '#' . $case_id,
  'Porteur' => $case['beneficiary_name'],
  'Projet' => $case['project_name'],
  'Date' => date('Y-m-d'),
];

$pdf = pdf_new_doc('PC d’actions – Journal & suivi', $meta);
$y = 770;

pdf_section($pdf, $y, 'Plan d’actions (traçabilité & suivi)');
pdf_actions($pdf, $y, $actions);

$pdf->output('actions_case_' . $case_id . '.pdf');
