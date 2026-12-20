<?php
require_once __DIR__ . '/app.php';
$pageTitle = $pageTitle ?? 'Ecowatshap';
$user = current_user();
$notice = take_flash();
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0d6b52">
  <title><?= h($pageTitle) ?> | Ecowatshap</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="/assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold text-success" href="/boutiques.php"><i class="bi bi-bag-heart-fill me-2"></i>Ecowatshap</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navigation" aria-controls="navigation" aria-expanded="false" aria-label="Afficher le menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navigation">
      <div class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
        <a class="nav-link" href="/boutiques.php">Boutiques</a>
        <?php if ($user): ?>
          <a class="nav-link" href="/dashboard.php">Mon espace</a>
          <form action="/logout.php" method="post" class="d-inline">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <button class="btn btn-outline-secondary btn-sm ms-lg-2" type="submit">Déconnexion</button>
          </form>
        <?php else: ?>
          <a class="nav-link" href="/login.php">Connexion</a>
          <a class="btn btn-success btn-sm ms-lg-2" href="/register.php">Ouvrir ma boutique</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
<main class="flex-grow-1">
  <div class="container pt-3">
    <?php if ($notice): ?>
      <div class="alert alert-<?= h($notice['type']) ?> alert-dismissible fade show" role="alert">
        <?= h($notice['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
      </div>
    <?php endif; ?>
  </div>
