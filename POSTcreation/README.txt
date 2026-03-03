POSTcreation – Site consulting post-création (INDH)

INSTALLATION (écraser ancien projet)
1) Uploader tout le dossier POSTcreation/ dans /htdocs/POSTcreation/
2) Si vous voulez repartir sur une base propre (recommandé): supprimer /POSTcreation/data/app.sqlite
3) Lancer: /POSTcreation/install/init_db.php
   - crée la base SQLite + tables
   - crée admin: admin / admin123
4) Se connecter: /POSTcreation/public/login.php

FONCTIONNALITÉS
- Dossiers (cases)
- Consulting 1..5 (scoring pondéré 0..4 + risque VERT/ORANGE/ROUGE)
- Journal d’actions détaillé (visite terrain, réunion, etc. + pièces jointes)
- PDF individuel par consulting + PDF actions + PDF global

NOTES
- Uploads: /POSTcreation/public/uploads/ (doit être accessible en écriture)
- Si vous migrez une base existante très ancienne, supprimez app.sqlite pour éviter les contraintes NOT NULL.
