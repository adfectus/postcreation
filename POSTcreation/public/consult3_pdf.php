<?php
require_once __DIR__ . '/_init.php';
require_login();
require_once __DIR__ . '/../app/pdf_helpers.php';
require_once __DIR__ . '/../app/scoring.php';

$case_id = (int)($_GET['case_id'] ?? 0);
$case = case_get($case_id);
if (!$case) { http_response_code(404); echo 'Dossier introuvable'; exit; }

$row = consult_decode(consult_latest(3, $case_id));
$data = $row['data'] ?? [];
$pct  = (float)($row['score_pct'] ?? 0);
$risk = (string)($row['risk'] ?? '');

function v_any(array $data, array $keys, string $default=''): string {
    foreach ($keys as $k) {
        if (isset($data[$k]) && (string)$data[$k] !== '') return (string)$data[$k];
    }
    return $default;
}

$pdf = new SimplePDF();
$pdf->addPage();

pdf_title_block($pdf, 'Consulting 3 – Conditions de continuité & besoins', $case);
$y = 150;

// Badge score
$pdf->setFont(12);
$pdf->text(40, $y, 'Score: ' . number_format($pct, 1) . '%');
$pdf->text(220, $y, 'Risque: ' . ($risk ?: ''));
$y += 22;
$pdf->line(40, $y, 555, $y);
$y += 18;

$section = function(string $title) use ($pdf, &$y) {
    $pdf->setGray(0.92);
    $pdf->rect(40, $y-12, 515, 18, true);
    $pdf->setGray(0);
    $pdf->setFont(11);
    $pdf->text(48, $y, $title);
    $y += 26;
};

$kv = function(string $k, string $v) use ($pdf, &$y) {
    if ($v === '') return;
    $pdf->setFont(10);
    $pdf->text(50, $y, $k . ':');
    $pdf->setFont(10);
    $pdf->textWrap(190, $y, 355, $v, 12);
    $y += max(14, 14 * (substr_count($pdf->wrapText($v, 55), "\n") + 1));
    $y += 6;
};

$listBlock = function(string $k, string $v) use ($pdf, &$y) {
    if (trim($v) === '') return;
    $pdf->setFont(10);
    $pdf->text(50, $y, $k . ':');
    $y += 14;
    $pdf->setFont(10);
    $lines = preg_split("/\r\n|\n|\r/", trim($v));
    foreach ($lines as $ln) {
        $ln = trim($ln);
        if ($ln === '') continue;
        $pdf->textWrap(70, $y, 485, '• ' . $ln, 12);
        $y += 14;
        if ($y > 770) { $pdf->addPage(); $y = 60; }
    }
    $y += 8;
};

$section('Profil & compétences');
$kv('Genre', v_any($data, ['gender']));
$kv('Niveau scolaire', v_any($data, ['school_level']));
$kv('Niveau technique', v_any($data, ['tech_level','technical_level']));
$kv('Type formations initiales', v_any($data, ['initial_training_types']));
$listBlock('Formations initiales (détails)', v_any($data, ['initial_trainings_list','initial_trainings']));

$section('Organisation & contraintes');
$kv('Organisation foyer/travail', v_any($data, ['work_life_mode','time_organization','c3_work_life']));
$listBlock('Contraintes majeures', v_any($data, ['constraints_main','constraints','c3_risks']));
$listBlock('Réseau / soutien', v_any($data, ['support_network','needs_support','c3_availability']));

$section('Bancarisation & suivi');
$kv('Bancarisation', v_any($data, ['banked','is_banked','c3_banking']));
$kv('Banque', v_any($data, ['bank_name']));
$listBlock('Moyens de paiement', v_any($data, ['payment_tools','payment_methods']));
$kv('Suivi ventes/charges', v_any($data, ['sales_tracking','c3_records']));
$kv('Contact suivi post-projet', v_any($data, ['followup_contacted','c3_followup']));
$kv('Source contact', v_any($data, ['followup_sources']));
$listBlock('Traçabilité suivi', v_any($data, ['followup_trace']));

$section('Financement');
$kv('Souhaite un crédit', v_any($data, ['wants_credit']));
$kv('Montant crédit', v_any($data, ['credit_amount']));
$kv('Objet du crédit', v_any($data, ['credit_purpose','credit_reason']));
$kv('Étape crédit', v_any($data, ['credit_stage']));
$listBlock('Détails crédit', v_any($data, ['credit_notes']));

$kv('Programme d’appui', v_any($data, ['support_program_enrolled','aid_program']));
$kv('Nom programme', v_any($data, ['support_program_name','aid_program_name']));
$kv('Pourquoi', v_any($data, ['support_program_why']));
$kv('Montant demandé', v_any($data, ['support_program_amount','aid_need_amount']));
$kv('Étape', v_any($data, ['support_program_stage','aid_status']));
$listBlock('Traçabilité programme', v_any($data, ['support_program_trace']));

$section('Besoins priorisés');
$listBlock('Besoins formation', v_any($data, ['needs_training_priority','needs_training']));
$listBlock('Besoins matériel', v_any($data, ['needs_material_priority','needs_equipment','needs_material']));
$listBlock('Besoins accompagnement', v_any($data, ['needs_support_priority','needs_support']));

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="consulting3_case_'.$case_id.'.pdf"');
echo $pdf->output();
