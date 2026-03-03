<?php
// Partial: fields for creating/editing an action.
// Expects optional $action array.
$action = $action ?? [];
$h = function($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
$val = function($k, $d='') use ($action, $h){
  return $h($action[$k] ?? $d);
};

$types = [
  'visite_terrain' => 'Visite terrain',
  'reunion' => 'Réunion',
  'entretien' => 'Entretien',
  'appel_telephone' => 'Appel téléphonique',
  'focus_groupe' => 'Focus group',
  'formation' => 'Formation',
  'accompagnement' => 'Accompagnement',
  'autre' => 'Autre'
];

$statuses = [
  'planifiee' => 'Planifiée',
  'en_cours' => 'En cours',
  'faite' => 'Faite',
  'bloquee' => 'Bloquée',
  'annulee' => 'Annulée'
];

$currType = $action['type'] ?? 'visite_terrain';
$currStatus = $action['status'] ?? 'planifiee';
?>

<div class="row g-3">
  <div class="col-md-4">
    <label class="form-label">Type d’action</label>
    <select name="type" class="form-select" required>
      <?php foreach ($types as $k=>$label): ?>
        <option value="<?= $h($k) ?>" <?= ($k===$currType?'selected':'') ?>><?= $h($label) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="col-md-4">
    <label class="form-label">Statut</label>
    <select name="status" class="form-select" required>
      <?php foreach ($statuses as $k=>$label): ?>
        <option value="<?= $h($k) ?>" <?= ($k===$currStatus?'selected':'') ?>><?= $h($label) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="col-md-4">
    <label class="form-label">Responsable</label>
    <input name="owner" class="form-control" value="<?= $val('owner') ?>" placeholder="Ex : Conseiller INDH" />
  </div>

  <div class="col-md-3">
    <label class="form-label">Date planifiée</label>
    <input type="date" name="planned_date" class="form-control" value="<?= $val('planned_date') ?>" />
  </div>
  <div class="col-md-3">
    <label class="form-label">Date réalisée</label>
    <input type="date" name="done_date" class="form-control" value="<?= $val('done_date') ?>" />
  </div>
  <div class="col-md-6">
    <label class="form-label">Lieu</label>
    <input name="location" class="form-control" value="<?= $val('location') ?>" placeholder="Commune / Adresse / Local" />
  </div>

  <div class="col-md-6">
    <label class="form-label">Participants</label>
    <input name="participants" class="form-control" value="<?= $val('participants') ?>" placeholder="Porteur, accompagnateur, partenaires..." />
  </div>
  <div class="col-md-6">
    <label class="form-label">Objet / Sujet</label>
    <input name="subject" class="form-control" value="<?= $val('subject') ?>" placeholder="Ex : Suivi démarrage / Vérification factures" />
  </div>

  <div class="col-12">
    <label class="form-label">Constatation</label>
    <textarea name="constatation" class="form-control" rows="2" placeholder="Faits observés / situation"><?= $val('constatation') ?></textarea>
  </div>

  <div class="col-12">
    <label class="form-label">Observation</label>
    <textarea name="observation" class="form-control" rows="2" placeholder="Analyse / problèmes / causes"><?= $val('observation') ?></textarea>
  </div>

  <div class="col-12">
    <label class="form-label">Prochaine étape</label>
    <textarea name="next_step" class="form-control" rows="2" placeholder="Actions à programmer"><?= $val('next_step') ?></textarea>
  </div>

  <div class="col-12">
    <label class="form-label">Preuves (photo/PDF)</label>
    <input type="file" name="evidence_files[]" class="form-control" multiple accept="image/*,application/pdf" />
    <div class="form-text">Optionnel. Les fichiers seront enregistrés si votre page/actions_save gère les uploads.</div>
  </div>
</div>
