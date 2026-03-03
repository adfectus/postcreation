<?php
// expects $page_title
require_login();
$user = current_user();
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($page_title ?? 'POSTcreation') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark app-navbar">
  <div class="container-fluid">
    <a class="navbar-brand fw-semibold" href="dashboard.php">POSTcreation</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="case_new.php">Nouveau dossier</a></li>
        <li class="nav-item"><a class="nav-link" href="actions_list.php">Journal d’actions</a></li>
      </ul>
      <div class="d-flex align-items-center gap-2">
        <span class="text-white-50 small"><?= h($user['username'] ?? '') ?></span>
        <a class="btn btn-sm btn-outline-light" href="logout.php">Déconnexion</a>
      </div>
    </div>
  </div>
</nav>
<main class="container-fluid py-4">
