<?php
/**
 * Consulting 3 schema extension (safe/robust).
 * This function may be called with 0 or 1 argument depending on patch version.
 * - If an array is passed by reference, it will be extended.
 * - If called with no args, it will try to extend a global schema array.
 */

if (!function_exists('postcreation_extend_consult3_schema')) {
  function postcreation_extend_consult3_schema(&$schemas = null) {
    // Resolve schemas reference if not provided
    if ($schemas === null) {
      // Try common global names
      if (isset($GLOBALS['SCHEMAS']) && is_array($GLOBALS['SCHEMAS'])) {
        $schemas =& $GLOBALS['SCHEMAS'];
      } elseif (isset($GLOBALS['POSTCREATION_SCHEMAS']) && is_array($GLOBALS['POSTCREATION_SCHEMAS'])) {
        $schemas =& $GLOBALS['POSTCREATION_SCHEMAS'];
      } else {
        // Nothing to extend; fail silently to avoid breaking the whole site.
        return;
      }
    }

    // Ensure consult3 exists
    if (!isset($schemas['consult3']) || !is_array($schemas['consult3'])) {
      $schemas['consult3'] = [];
    }

    // Merge/extend fields – keep existing keys unless we intentionally override
    $ext = [
      'title' => $schemas['consult3']['title'] ?? 'Consulting 3 – Conditions de continuité & besoins',
      'sections' => $schemas['consult3']['sections'] ?? [],
    ];

    // Append a new section (or merge if already present)
    $newSection = [
      'key' => 'c3_continuite_besoins_plus',
      'title' => 'Détails – Continuité, besoins et traçabilité',
      'questions' => [
        [
          'key' => 'niveau_scolaire',
          'label' => 'Niveau scolaire du porteur',
          'type' => 'select',
          'options' => ['Aucun', 'Primaire', 'Collège', 'Lycée', 'Bac', 'Bac+2', 'Licence', 'Master+', 'Autre'],
          'weight' => 1,
          'score' => true
        ],
        [
          'key' => 'niveau_technique',
          'label' => 'Niveau technique/maîtrise métier',
          'type' => 'radio',
          'options' => ['0 - Non maîtrisé', '1 - Débutant', '2 - Moyen', '3 - Bon', '4 - Très bon'],
          'weight' => 2,
          'score' => true
        ],
        [
          'key' => 'formations_initiales',
          'label' => 'Formations initiales déjà suivies (une par ligne)',
          'type' => 'lines',
          'placeholder' => "Ex: Hygiène alimentaire\nEx: Comptabilité de base\nEx: Vente/Relation client",
          'weight' => 1,
          'score' => false
        ],
        [
          'key' => 'bancarisation',
          'label' => 'Bancarisation',
          'type' => 'radio',
          'options' => ['0 - Non', '1 - En cours', '2 - Oui (compte perso)', '3 - Oui (compte pro)', '4 - Oui + outils paiement'],
          'weight' => 2,
          'score' => true
        ],
        [
          'key' => 'banque_nom',
          'label' => 'Si oui/en cours : Banque (optionnel)',
          'type' => 'text',
          'weight' => 0,
          'score' => false
        ],
        [
          'key' => 'moyens_paiement',
          'label' => 'Moyens de paiement utilisés',
          'type' => 'multiselect',
          'options' => ['Espèces', 'Virement', 'Chèque', 'TPE (carte)', 'Mobile money', 'En ligne', 'Autre'],
          'weight' => 1,
          'score' => true
        ],
        [
          'key' => 'suivi_plateforme_province',
          'label' => 'A-t-il été contacté par la plateforme/province pour suivi post-projet ?',
          'type' => 'radio',
          'options' => ['0 - Non', '2 - Oui, une fois', '3 - Oui, plusieurs fois', '4 - Oui, suivi régulier'],
          'weight' => 2,
          'score' => true
        ],
        [
          'key' => 'tracabilite_contacts',
          'label' => 'Traçabilité des contacts (une ligne par contact : date | entité | canal | objet | suite)',
          'type' => 'lines',
          'placeholder' => "2026-01-10 | Plateforme | Appel | Suivi projet | RDV programmé\n2026-01-20 | Province | Visite | Constat | Plan d'action",
          'weight' => 1,
          'score' => false
        ],
        [
          'key' => 'souhaite_credit',
          'label' => 'Souhaite faire un crédit ?',
          'type' => 'radio',
          'options' => ['0 - Non', '2 - Peut-être', '4 - Oui'],
          'weight' => 2,
          'score' => true
        ],
        [
          'key' => 'credit_montant',
          'label' => 'Si oui : montant souhaité (MAD)',
          'type' => 'number',
          'weight' => 0,
          'score' => false
        ],
        [
          'key' => 'credit_pourquoi',
          'label' => 'Pourquoi ce crédit ? (choix multiple)',
          'type' => 'multiselect',
          'options' => ['Matériel', 'Stock', 'Aménagement local', 'Marketing', 'Trésorerie', 'Transport', 'Autre'],
          'weight' => 1,
          'score' => true
        ],
        [
          'key' => 'programme_aide_inscription',
          'label' => "Inscription dans un programme d'aide entrepreneuriat ?",
          'type' => 'radio',
          'options' => ['0 - Non', '2 - En cours', '4 - Oui'],
          'weight' => 2,
          'score' => true
        ],
        [
          'key' => 'programme_aide_lequel',
          'label' => 'Si oui/en cours : lequel ?',
          'type' => 'text',
          'weight' => 0,
          'score' => false
        ],
        [
          'key' => 'programme_aide_montant',
          'label' => 'Montant demandé/attendu (MAD)',
          'type' => 'number',
          'weight' => 0,
          'score' => false
        ],
        [
          'key' => 'programme_aide_etape',
          'label' => "Étape de la demande",
          'type' => 'select',
          'options' => ['Information', 'Dossier en préparation', 'Dossier déposé', 'Instruction', 'Accepté', 'Refusé', 'En attente', 'Autre'],
          'weight' => 1,
          'score' => true
        ],
        [
          'key' => 'besoins_formation',
          'label' => 'Besoins en formation (priorisés, une ligne par besoin)',
          'type' => 'lines',
          'placeholder' => "1) Comptabilité\n2) Marketing digital\n3) Gestion stock",
          'weight' => 2,
          'score' => true
        ],
        [
          'key' => 'besoins_materiel',
          'label' => 'Besoins matériels (priorisés, une ligne par besoin)',
          'type' => 'lines',
          'placeholder' => "1) Machine X\n2) Outils Y\n3) Mobilier",
          'weight' => 2,
          'score' => true
        ],
        [
          'key' => 'besoins_accompagnement',
          'label' => "Besoins d'accompagnement/organisation (priorisés)",
          'type' => 'lines',
          'placeholder' => "1) Structuration process\n2) Plan commercial\n3) Suivi mensuel",
          'weight' => 2,
          'score' => true
        ],
      ],
    ];

    // Merge section: if same key exists, replace it; else append.
    $sections = $ext['sections'];
    $found = false;
    for ($i=0; $i<count($sections); $i++) {
      if (isset($sections[$i]['key']) && $sections[$i]['key'] === $newSection['key']) {
        $sections[$i] = $newSection;
        $found = true;
        break;
      }
    }
    if (!$found) $sections[] = $newSection;

    $schemas['consult3']['title'] = $ext['title'];
    $schemas['consult3']['sections'] = $sections;
  }
}
