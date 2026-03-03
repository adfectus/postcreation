<?php

/**
 * Schema format:
 *  - meta: fields to capture detailed information (stored in data_json)
 *  - sections: scoring questions grouped by section
 * Each question: key, label, weight (float)
 */
function consulting_schemas(): array {
  return [
    1 => [
      'title' => 'Consulting 1 – Fiche signalétique & état des lieux',
      'meta' => [
        ['key'=>'form_type','label'=>'Statut juridique','type'=>'select','options'=>['Auto-entrepreneur','Coopérative','Société','Association','Autre']],
        ['key'=>'address','label'=>'Adresse','type'=>'textarea'],
        ['key'=>'gps_lat','label'=>'Latitude','type'=>'text'],
        ['key'=>'gps_lng','label'=>'Longitude','type'=>'text'],
        ['key'=>'google_maps','label'=>'Lien Google Maps','type'=>'url'],
        ['key'=>'authorization_status','label'=>'Autorisations (statut)','type'=>'select','options'=>['Obtenues','En cours','Manquantes','Non applicable']],
        ['key'=>'authorization_notes','label'=>'Détails autorisations','type'=>'textarea'],
        ['key'=>'digital_presence','label'=>'Présence digitale (liens)','type'=>'textarea','placeholder'=>'Google Business / Site / Instagram / Facebook / WhatsApp...'],
        ['key'=>'photos_note','label'=>'Photos (commentaire)','type'=>'textarea'],
      ],
      'uploads' => [
        ['key'=>'photo_local_interieur','label'=>'Photo intérieur local'],
        ['key'=>'photo_local_exterieur','label'=>'Photo extérieur / façade'],
        ['key'=>'photo_atelier','label'=>'Photo atelier / production'],
        ['key'=>'photo_plaque','label'=>'Photo plaque/enseigne'],
      ],
      'sections' => [
        'Signalétique & localisation' => [
          ['key'=>'coords', 'label'=>'Adresse + coordonnées GPS + Google Maps renseignées', 'weight'=>2.0],
          ['key'=>'plaque', 'label'=>'Plaque/enseigne signalétique présente et visible', 'weight'=>1.5],
          ['key'=>'photos', 'label'=>'Photos intérieur/extérieur/atelier disponibles', 'weight'=>1.0],
        ],
        'Conformité' => [
          ['key'=>'autorisations', 'label'=>'Autorisations tracées (obtenues / en cours / manquantes)', 'weight'=>2.0],
        ],
        'Activité' => [
          ['key'=>'etat_activite', 'label'=>'État de l’activité (régularité, continuité)', 'weight'=>2.0],
          ['key'=>'difficultes', 'label'=>'Difficultés principales identifiées et décrites', 'weight'=>1.5],
        ],
        'Présence digitale' => [
          ['key'=>'digital', 'label'=>'Présence digitale active (Google/Instagram/site) + éléments à jour', 'weight'=>1.5],
        ],
      ],
    ],

    2 => [
      'title' => 'Consulting 2 – Structuration & conformité opérationnelle',
      // Consulting 2 doit être léger en écriture : on collecte des informations structurées
      // et on utilise un scoring QCM (0–4) par rubrique.
      // L'inventaire matériel est géré par le module Inventaire (codes-barres/scan) – pas de question "inventaire" ici.
      'meta' => [
        ['key'=>'nb_employees', 'label'=>'Effectif actuel (nombre)', 'type'=>'number', 'step'=>'1'],
        ['key'=>'pay_type', 'label'=>'Type de paiement (salaires)', 'type'=>'select', 'options'=>['Espèces','Virement','Mixte','N/A']],
        ['key'=>'training_count', 'label'=>'Nombre de formations suivies', 'type'=>'number', 'step'=>'1'],
        ['key'=>'last_training_date', 'label'=>'Date de la dernière formation', 'type'=>'date'],
        ['key'=>'has_contracts', 'label'=>'Contrats & documents RH disponibles', 'type'=>'select', 'options'=>['Oui','Partiel','Non','N/A']],
        ['key'=>'fiscal_regime', 'label'=>'Régime / situation fiscale', 'type'=>'select', 'options'=>['Auto-entrepreneur','Coopérative','Société','Informel/Non déclaré']],
        ['key'=>'tax_regular', 'label'=>'Régularité fiscale', 'type'=>'select', 'options'=>['Régulier','Partiel','Non','NSP']],
        ['key'=>'credit_status', 'label'=>'Situation crédit / dettes', 'type'=>'select', 'options'=>['Aucun','En cours (OK)','En difficulté','NSP']],
        ['key'=>'credit_amount', 'label'=>'Montant crédit/dettes (MAD)', 'type'=>'number', 'step'=>'0.01'],
        ['key'=>'public_procurement_status', 'label'=>'Marchés publics (statut)', 'type'=>'select', 'options'=>['Jamais','En préparation','Soumission en cours','Déjà gagné']],
        ['key'=>'subcontracting_status', 'label'=>'Contrats / sous-traitance', 'type'=>'select', 'options'=>['Aucun','Informel','Contrats signés','En négociation']],
        ['key'=>'contacts_sources', 'label'=>'Principales sources de contacts', 'type'=>'text', 'placeholder'=>'Plateforme, province, recommandations…'],
      ],
      'sections' => [
        'Formations & compétences' => [
          ['key'=>'c2_training_trace', 'label'=>'Traçabilité des formations (attestations, dates, contenus)', 'weight'=>1.5],
          ['key'=>'c2_training_use', 'label'=>'Adéquation formations ↔ besoins réels du projet', 'weight'=>1.2],
        ],
        'RH & organisation' => [
          ['key'=>'c2_hr_contracts', 'label'=>'Contrats/engagements RH clairs (si effectif)', 'weight'=>1.6],
          ['key'=>'c2_hr_payroll', 'label'=>'Salaires/paiements suivis (mode, preuves, fréquence)', 'weight'=>1.3],
        ],
        'Fiscalité & conformité' => [
          ['key'=>'c2_tax_docs', 'label'=>'Documents fiscaux disponibles (IF/ICE, déclarations…)', 'weight'=>2.0],
          ['key'=>'c2_tax_regular', 'label'=>'Régularité déclarative et absence de blocage', 'weight'=>2.0],
        ],
        'Crédit & engagements' => [
          ['key'=>'c2_credit_visibility', 'label'=>'Visibilité des dettes/échéances et plan de paiement', 'weight'=>1.5],
        ],
        'Marchés & contrats' => [
          ['key'=>'c2_public_ready', 'label'=>'Préparation marchés publics (dossier, références, docs)', 'weight'=>1.2],
          ['key'=>'c2_contracts', 'label'=>'Contractualisation/sous-traitance structurée', 'weight'=>1.0],
        ],
        'Réseau & communication' => [
          ['key'=>'c2_contacts_trace', 'label'=>'Traçabilité des contacts (source, objet, suite donnée)', 'weight'=>1.0],
        ],
      ],
    ],

    3 => [
      'title' => 'Consulting 3 – Conditions de continuité & besoins',
      'meta' => [
        ['key'=>'gender','label'=>'Genre du porteur','type'=>'select','options'=>['Homme','Femme','Autre/NSP']],
        ['key'=>'work_life','label'=>'Organisation foyer / travail (description)','type'=>'textarea'],
        ['key'=>'constraints','label'=>'Contraintes majeures (mobilité, garde, santé, etc.)','type'=>'textarea'],
        ['key'=>'needs_training','label'=>'Besoins formation (priorisés)','type'=>'textarea'],
        ['key'=>'needs_material','label'=>'Besoins matériel/outils (quantifiés si possible)','type'=>'textarea'],
        ['key'=>'needs_support','label'=>'Besoins accompagnement/mentorat (type, fréquence)','type'=>'textarea'],
      ],
      'sections' => [
        'Organisation de vie' => [
          ['key'=>'equilibre', 'label'=>'Organisation viable foyer/travail (planning, solutions)', 'weight'=>2.0],
          ['key'=>'soutien', 'label'=>'Réseau/dispositif de soutien identifié', 'weight'=>1.5],
        ],
        'Besoins & priorisation' => [
          ['key'=>'besoin_formation', 'label'=>'Besoins formation priorisés et réalistes', 'weight'=>1.0],
          ['key'=>'besoin_materiel', 'label'=>'Besoins matériel définis et justifiés', 'weight'=>1.0],
          ['key'=>'besoin_accomp', 'label'=>'Besoin d’accompagnement structuré', 'weight'=>1.0],
        ],
      ],
    ],

    4 => [
      'title' => 'Consulting 4 – Finances & performance (analytique)',
      'meta' => [
        ['key'=>'ca_journalier','label'=>'Chiffre d’affaires journalier (estimation)','type'=>'number','step'=>'0.01'],
        ['key'=>'ca_mensuel','label'=>'Chiffre d’affaires mensuel (estimation)','type'=>'number','step'=>'0.01'],
        ['key'=>'panier_moyen','label'=>'Panier moyen (estimation)','type'=>'number','step'=>'0.01'],
        ['key'=>'investissement_total','label'=>'Investissement total (MAD)','type'=>'number','step'=>'0.01'],
        ['key'=>'charges_fixes','label'=>'Charges fixes mensuelles (MAD)','type'=>'number','step'=>'0.01'],
        ['key'=>'charges_variables','label'=>'Charges variables (MAD / %)','type'=>'text'],
        ['key'=>'cout_revient','label'=>'Méthode coût de revient (notes + exemple)','type'=>'textarea'],
        ['key'=>'tresorerie_notes','label'=>'Trésorerie (discipline, plan, problèmes)','type'=>'textarea'],
        ['key'=>'kpi_notes','label'=>'KPIs (rentabilité, qualité, productivité, compétitivité)','type'=>'textarea'],
      ],
      'sections' => [
        'Coûts & marges' => [
          ['key'=>'couts_fixes', 'label'=>'Charges fixes/variables identifiées et structurées', 'weight'=>2.0],
          ['key'=>'cout_revient_score', 'label'=>'Coût de revient calculé (au moins pour items clés)', 'weight'=>2.0],
          ['key'=>'marge', 'label'=>'Marge suivie (brute/nette estimée) et décisions prises', 'weight'=>1.5],
        ],
        'Ventes & trésorerie' => [
          ['key'=>'ca', 'label'=>'CA suivi (jour/mois) avec preuves/estimations cohérentes', 'weight'=>1.5],
          ['key'=>'tresorerie', 'label'=>'Trésorerie pilotée (plan, discipline caisse)', 'weight'=>2.0],
        ],
        'KPI' => [
          ['key'=>'kpi', 'label'=>'KPIs calculés et utilisés pour piloter', 'weight'=>1.5],
        ],
      ],
    ],

    5 => [
      'title' => 'Consulting 5 – Management & développement',
      'meta' => [
        // Gouvernance & organisation
        ['key'=>'org_structure','label'=>'Structure (pilotage)','type'=>'select','options'=>['Solo','Associés/Coopérative (décision partagée)','Équipe avec chef gérant','Équipe + responsables (délégation)']],
        ['key'=>'roles_defined','label'=>'Rôles & responsabilités sont clairement définis','type'=>'select','options'=>['Non','Partiellement','Oui (informel)','Oui (écrit + compris)']],
        ['key'=>'meeting_rhythm','label'=>'Rythme de pilotage (réunions/routines)','type'=>'select','options'=>['Aucun','Au besoin (irrégulier)','Hebdomadaire','Quotidien (courte routine)','Mensuel + suivi hebdo']],
        ['key'=>'tools_pilotage','label'=>'Outils de gestion utilisés','type'=>'select','options'=>['Aucun','Carnet / papier','Excel/Sheets','Logiciel (ERP/CRM/Caisse)','Mix (caisse + tableur + suivi)']],
        ['key'=>'docs_system','label'=>'Système de documentation (procédures, modèles, archivage)','type'=>'select','options'=>['Aucun','Basique','Moyen','Bon','Très bon']],

        // RH & compétences
        ['key'=>'hr_headcount','label'=>'Effectif actuel (personnes)','type'=>'number'],
        ['key'=>'hr_contracts','label'=>'Situation RH (contrats / règles internes)','type'=>'select','options'=>['Aucun formalisme','Partiel','Contrats/accords basiques','Contrats + fiches postes','Système complet + suivi']],
        ['key'=>'training_level','label'=>'Niveau technique global de l’équipe','type'=>'select','options'=>['Faible','Moyen','Bon','Très bon','Expert']],
        ['key'=>'training_needs','label'=>'Besoins formation (priorisés – 1 besoin par ligne)','type'=>'textarea'],
        ['key'=>'recruit_need','label'=>'Besoin de recrutement dans 6 mois','type'=>'select','options'=>['Non','Peut-être','Oui (1 poste)','Oui (2–3 postes)','Oui (plus de 3)']],

        // Exécution / process
        ['key'=>'process_standard','label'=>'Standardisation du process (service/production)','type'=>'select','options'=>['Non','Début','Partiel','Oui','Oui + amélioration continue']],
        ['key'=>'quality_control','label'=>'Contrôle qualité / conformité produit-service','type'=>'select','options'=>['Aucun','Occasionnel','Régulier','Structuré','Structuré + preuves']],
        ['key'=>'stock_management','label'=>'Gestion stock / approvisionnement','type'=>'select','options'=>['Aucune','Basique','Moyenne','Bonne','Très bonne']],
        ['key'=>'supplier_risk','label'=>'Risque fournisseur/ruptures','type'=>'select','options'=>['Élevé','Moyen','Faible','Très faible','Maîtrisé (plans B)']],

        // Développement commercial & clients
        ['key'=>'client_segments','label'=>'Segmentation clients & cible prioritaire','type'=>'select','options'=>['Non défini','Partiel','Défini','Défini + validé','Défini + suivi KPI']],
        ['key'=>'sales_channels','label'=>'Canaux de vente principaux','type'=>'select','options'=>['Un seul canal','2 canaux','3 canaux','4+ canaux','Omnicanal structuré']],
        ['key'=>'crm_followup','label'=>'Suivi prospects/clients (CRM, relance, fidélisation)','type'=>'select','options'=>['Aucun','Basique','Régulier','Structuré','Structuré + KPI']],
        ['key'=>'partnerships','label'=>'Partenariats (fournisseurs, distribution, institutions)','type'=>'select','options'=>['Aucun','En discussion','1 partenaire actif','2–3 partenaires','Réseau structuré']],
        ['key'=>'online_presence','label'=>'Présence digitale (Google/IG/FB/site)','type'=>'select','options'=>['Faible','Moyenne','Bonne','Très bonne','Excellente (contenu + conversion)']],

        // Diagnostic difficultés (de l’idée à aujourd’hui)
        ['key'=>'diff_main_3','label'=>'Top 3 difficultés majeures (1 par ligne, très court)','type'=>'textarea'],
        ['key'=>'diff_market','label'=>'Difficulté: Marché/clients','type'=>'select','options'=>['Aucune','Faible','Moyenne','Forte','Critique']],
        ['key'=>'diff_sales','label'=>'Difficulté: Vente/prospection','type'=>'select','options'=>['Aucune','Faible','Moyenne','Forte','Critique']],
        ['key'=>'diff_process','label'=>'Difficulté: Process/qualité/technicité','type'=>'select','options'=>['Aucune','Faible','Moyenne','Forte','Critique']],
        ['key'=>'diff_hr','label'=>'Difficulté: RH/organisation','type'=>'select','options'=>['Aucune','Faible','Moyenne','Forte','Critique']],
        ['key'=>'diff_cash','label'=>'Difficulté: Trésorerie/financement','type'=>'select','options'=>['Aucune','Faible','Moyenne','Forte','Critique']],
        ['key'=>'diff_admin','label'=>'Difficulté: Administratif/conformité','type'=>'select','options'=>['Aucune','Faible','Moyenne','Forte','Critique']],
        ['key'=>'diff_location','label'=>'Difficulté: Implantation/localisation/coûts','type'=>'select','options'=>['Aucune','Faible','Moyenne','Forte','Critique']],
        ['key'=>'diff_personal','label'=>'Difficulté: Contraintes personnelles (temps/mobilité/famille)','type'=>'select','options'=>['Aucune','Faible','Moyenne','Forte','Critique']],
        ['key'=>'actions_tried','label'=>'Actions déjà tentées (1 action par ligne, court)','type'=>'textarea'],

        // Besoins & projection (consulting)
        ['key'=>'needs_material','label'=>'Besoins matériel/outils (priorisés – 1 besoin par ligne)','type'=>'textarea'],
        ['key'=>'needs_support','label'=>'Besoins accompagnement (coaching, mise en réseau, admin…) – priorisés','type'=>'textarea'],
        ['key'=>'needs_finance_type','label'=>'Besoin financement (type principal)','type'=>'select','options'=>['Aucun','Crédit','Subvention/Programme','Avance fournisseur','Autre']],
        ['key'=>'needs_finance_amount','label'=>'Montant besoin financement (MAD)','type'=>'number'],
        ['key'=>'vision_12m','label'=>'Objectif à 12 mois (projection)','type'=>'select','options'=>['Stabiliser','Croissance légère (≤10%)','Croissance 10–30%','Croissance >30%','Changement modèle/expansion']],
        ['key'=>'plan_90d','label'=>'Plan 90 jours prêt et priorisé','type'=>'select','options'=>['Non','Partiellement','Oui (liste d’actions)','Oui (actions + budget)','Oui (actions + KPI + responsabilités)']],
        ['key'=>'priority_90d','label'=>'Priorités 90 jours (max 6 lignes, 1 priorité par ligne)','type'=>'textarea'],
      ],
      'sections' => [
        'Gouvernance & pilotage' => [
          ['key'=>'c5_roles', 'label'=>'Rôles clairs + délégation (qui fait quoi, décisions)', 'weight'=>2.0],
          ['key'=>'c5_routines', 'label'=>'Routines de gestion (réunions, suivi actions)', 'weight'=>1.5],
          ['key'=>'c5_tools', 'label'=>'Outils de suivi (planning, documents, indicateurs)', 'weight'=>1.3],
          ['key'=>'c5_docs', 'label'=>'Documentation/archivage (process, preuves, modèles)', 'weight'=>1.0],
        ],
        'Organisation & RH' => [
          ['key'=>'c5_hr_formal', 'label'=>'RH structurée (contrats, fiches postes, règles)', 'weight'=>1.5],
          ['key'=>'c5_skills', 'label'=>'Compétences suffisantes / plan de montée en compétence', 'weight'=>2.0],
          ['key'=>'c5_recruit', 'label'=>'Capacité à recruter/intégrer (si besoin)', 'weight'=>1.0],
        ],
        'Exécution & qualité' => [
          ['key'=>'c5_process', 'label'=>'Process maîtrisé (standard, qualité, délais)', 'weight'=>2.0],
          ['key'=>'c5_stock', 'label'=>'Approvisionnement/stock maîtrisés (ruptures, pertes)', 'weight'=>1.2],
          ['key'=>'c5_customer', 'label'=>'Expérience client (écoute, SAV, fidélisation)', 'weight'=>1.2],
        ],
        'Développement commercial' => [
          ['key'=>'c5_market', 'label'=>'Marché & client cible clairs (segmentation, valeur)', 'weight'=>1.8],
          ['key'=>'c5_sales', 'label'=>'Vente/prospection active (canaux, pipeline, relance)', 'weight'=>2.0],
          ['key'=>'c5_partners', 'label'=>'Partenariats utiles (distribution, institutions)', 'weight'=>1.0],
          ['key'=>'c5_digital', 'label'=>'Présence digitale orientée conversion', 'weight'=>1.0],
        ],
        'Résilience & difficultés' => [
          ['key'=>'c5_difficulty_handling', 'label'=>'Capacité à diagnostiquer et traiter les difficultés (méthode, priorités)', 'weight'=>2.0],
          ['key'=>'c5_risk', 'label'=>'Gestion des risques (fournisseurs, qualité, cash, imprévus)', 'weight'=>1.5],
          ['key'=>'c5_support_request', 'label'=>'Besoins exprimés de manière claire et priorisée', 'weight'=>1.5],
        ],
        'Projection & développement' => [
          ['key'=>'c5_plan90', 'label'=>'Plan 90 jours concret (actions, responsables, KPI)', 'weight'=>2.0],
          ['key'=>'c5_growth', 'label'=>'Vision 12 mois réaliste et structurée', 'weight'=>1.5],
        ],
      ],
    ],
  ];
}

function consulting_question_keys(int $level): array {
  $s = consulting_schemas();
  $keys = [];
  foreach (($s[$level]['sections'] ?? []) as $section => $qs) {
    foreach ($qs as $q) $keys[] = $q['key'];
  }
  return $keys;
}

function consulting_question_weights(int $level): array {
  $s = consulting_schemas();
  $w = [];
  foreach (($s[$level]['sections'] ?? []) as $section => $qs) {
    foreach ($qs as $q) $w[$q['key']] = (float)($q['weight'] ?? 1.0);
  }
  return $w;
}

function consulting_risk_from_pct(float $pct): string {
  if ($pct >= 70.0) return 'VERT';
  if ($pct >= 50.0) return 'ORANGE';
  return 'ROUGE';
}

function consulting_badge_class(string $risk): string {
  $r = strtoupper(trim($risk));
  if ($r === 'VERT') return 'badge bg-success';
  if ($r === 'ORANGE') return 'badge bg-warning text-dark';
  return 'badge bg-danger';
}


// --- Consulting 3 extension (added by patch_consult3_schema.php) ---
require_once __DIR__ . '/consult3_schema_ext.php';
if (function_exists('postcreation_extend_consult3_schema')) { postcreation_extend_consult3_schema(); }
// --- end extension ---
