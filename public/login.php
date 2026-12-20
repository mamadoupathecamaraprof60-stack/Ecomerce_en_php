<?php
require_once __DIR__ . '/../includes/app.php';

if (current_user()) {
    header('Location: /dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $isDemo = isset($_POST['demo']);
    $email = $isDemo ? 'aicha@ecowatshap.com' : strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = $isDemo ? 'password123' : (string) ($_POST['password'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Saisissez une adresse e-mail et un mot de passe valides.';
    } else {
        $statement = db()->prepare('SELECT id, name, email, password_hash FROM users WHERE email = :email');
        $statement->execute(['email' => $email]);
        $account = $statement->fetch();
        if ($account && password_verify($password, $account['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int) $account['id'], 'name' => $account['name'], 'email' => $account['email']];
            header('Location: /dashboard.php');
            exit;
        }
        $error = 'Adresse e-mail ou mot de passe incorrect.';
    }
}

$pageTitle = 'Connexion';
require __DIR__ . '/../includes/header.php';
?>
<section class="container py-4 py-md-5">
  <div class="auth-card card border-0 shadow-sm mx-auto">
    <div class="card-body p-4 p-md-5">
      <div class="text-center mb-4">
        <span class="brand-icon"><i class="bi bi-shop"></i></span>
        <h1 class="h3 mt-3">Bon retour parmi nous</h1>
        <p class="text-secondary">Connectez-vous pour gérer votre boutique.</p>
      </div>
      <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
      <form method="post" action="/login.php">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <div class="mb-3">
          <label class="form-label" for="email">Adresse e-mail</label>
          <input class="form-control form-control-lg" id="email" name="email" type="email" autocomplete="email" required value="<?= h($_POST['email'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label" for="password">Mot de passe</label>
          <input class="form-control form-control-lg" id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <button class="btn btn-success btn-lg w-100" type="submit">Se connecter</button>
      </form>
      <div class="divider my-4"><span>ou</span></div>
      <form method="post" action="/login.php">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <button class="btn btn-outline-success btn-lg w-100" type="submit" name="demo" value="1">
          <i class="bi bi-lightning-charge me-2"></i>Connexion Démo
        </button>
      </form>
      <p class="text-center text-secondary mt-4 mb-0">Pas encore de boutique ? <a href="/register.php">Créer un compte</a></p>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
