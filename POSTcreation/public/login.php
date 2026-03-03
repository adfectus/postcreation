<?php
require_once __DIR__ . '/_init.php';
// If already logged
if (!empty($_SESSION['user_id'])) { header('Location: dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $u = trim((string)($_POST['username'] ?? ''));
  $p = (string)($_POST['password'] ?? '');
  $user = user_get_by_username($u);
  if ($user && password_verify($p, $user['password_hash'])) {
    $_SESSION['user_id'] = (int)$user['id'];
    header('Location: dashboard.php');
    exit;
  }
  $error = 'Identifiants incorrects.';
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion – POSTcreation</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/app.css" rel="stylesheet">
</head>
<body>
<main class="container py-5" style="max-width: 520px;">
  <div class="card p-4">
    <div class="mb-2 text-muted">POSTcreation</div>
    <h1 class="h4 mb-3">Connexion administrateur</h1>
    <?php if ($error): ?>
      <div class="alert alert-danger"><?= h($error) ?></div>
    <?php endif; ?>
    <form method="post">
      <div class="mb-3">
        <label class="form-label">Nom d’utilisateur</label>
        <input class="form-control" name="username" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Mot de passe</label>
        <input class="form-control" type="password" name="password" required>
      </div>
      <button class="btn btn-primary w-100">Se connecter</button>
      <div class="small text-muted mt-3">Si c’est la première installation, lancez /install/init_db.php</div>
    </form>
  </div>
</main>
</body>
</html>
