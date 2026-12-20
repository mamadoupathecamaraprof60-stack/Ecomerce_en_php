<?php
require_once __DIR__ . '/../includes/app.php';

if (current_user()) {
    header('Location: /dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (($_POST['privacy_consent'] ?? '') !== '1') {
        $error = 'Vous devez lire et accepter la politique de confidentialité pour créer votre compte.';
    } else {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $shopName = trim((string) ($_POST['shop_name'] ?? ''));
        $phone = preg_replace('/\D+/', '', (string) ($_POST['whatsapp_number'] ?? ''));

        if ($name === '' || mb_strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            $error = 'Vérifiez votre nom et votre adresse e-mail.';
        } elseif (strlen($password) < 8) {
            $error = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif ($shopName === '' || mb_strlen($shopName) > 160 || strlen($phone) < 8 || strlen($phone) > 15) {
            $error = 'Saisissez un nom de boutique et un numéro WhatsApp valides.';
        } else {
            $pdo = db();
            try {
                $pdo->beginTransaction();
                $statement = $pdo->prepare(
                    'INSERT INTO users (name, email, password_hash, privacy_consent_at, privacy_policy_version)
                     VALUES (:name, :email, :password_hash, CURRENT_TIMESTAMP, :privacy_policy_version)'
                );
                $statement->execute([
                    'name' => $name,
                    'email' => $email,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'privacy_policy_version' => '2026-12-20',
                ]);
                $userId = (int) $pdo->lastInsertId();
                $slug = unique_shop_slug($pdo, $shopName);
                $statement = $pdo->prepare(
                    'INSERT INTO shops (owner_id, slug, name, description, email, whatsapp_number) VALUES (:owner_id, :slug, :name, :description, :email, :phone)'
                );
                $statement->execute([
                    'owner_id' => $userId,
                    'slug' => $slug,
                    'name' => $shopName,
                    'description' => 'Bienvenue chez ' . $shopName . ' ! Découvrez nos produits et commandez directement sur WhatsApp.',
                    'email' => $email,
                    'phone' => $phone,
                ]);
                $pdo->commit();
                session_regenerate_id(true);
                $_SESSION['user'] = ['id' => $userId, 'name' => $name, 'email' => $email];
                header('Location: /dashboard.php');
                exit;
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($exception->getCode() === '23000') {
                    $error = 'Cette adresse e-mail est déjà utilisée.';
                } else {
                    throw $exception;
                }
            }
        }
    }
}

$pageTitle = 'Créer mon compte';
require __DIR__ . '/../includes/header.php';
?>
<section class="container py-4 py-md-5">
  <div class="auth-card card border-0 shadow-sm mx-auto">
    <div class="card-body p-4 p-md-5">
      <h1 class="h3 mb-2">Ouvrez votre boutique</h1>
      <p class="text-secondary mb-4">Créez votre espace vendeur en quelques instants.</p>
      <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
      <form method="post" action="/register.php" id="register-form" hidden>
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="privacy_consent" id="privacy-consent-value" value="">
        <div class="mb-3"><label class="form-label" for="name">Votre nom</label><input class="form-control" id="name" name="name" required maxlength="120" autocomplete="name" value="<?= h($_POST['name'] ?? '') ?>"></div>
        <div class="mb-3"><label class="form-label" for="email">Adresse e-mail</label><input class="form-control" id="email" name="email" type="email" required maxlength="190" autocomplete="email" value="<?= h($_POST['email'] ?? '') ?>"></div>
        <div class="mb-3"><label class="form-label" for="password">Mot de passe</label><input class="form-control" id="password" name="password" type="password" required minlength="8" autocomplete="new-password"></div>
        <hr class="my-4">
        <div class="mb-3"><label class="form-label" for="shop_name">Nom de la boutique</label><input class="form-control" id="shop_name" name="shop_name" required maxlength="160" value="<?= h($_POST['shop_name'] ?? '') ?>"></div>
        <div class="mb-4"><label class="form-label" for="whatsapp_number">Numéro WhatsApp international</label><div class="form-text mb-2">Indicatif pays suivi du numéro, chiffres uniquement (ex. 224622123456).</div><input class="form-control" id="whatsapp_number" name="whatsapp_number" inputmode="tel" required minlength="8" maxlength="15" value="<?= h($_POST['whatsapp_number'] ?? '') ?>"></div>
        <button class="btn btn-success btn-lg w-100" type="submit">Créer mon compte vendeur</button>
      </form>
      <p class="text-center text-secondary mt-4 mb-0">Déjà inscrit ? <a href="/login.php">Se connecter</a></p>
    </div>
  </div>
</section>

<div class="privacy-modal-overlay" id="privacy-modal" role="dialog" aria-modal="true" aria-labelledby="privacy-modal-title">
  <div class="privacy-modal-card">
    <div class="privacy-modal-header">
        <div>
          <span class="eyebrow text-success">Avant de continuer</span>
          <h2 class="modal-title h4 mt-1" id="privacy-modal-title">Politique de confidentialité</h2>
        </div>
      </div>
    <div class="privacy-modal-body">
        <p>Pour créer votre boutique, Ecowatshap collecte les données suivantes :</p>
        <ul>
          <li>Votre nom, adresse e-mail et mot de passe (stocké sous forme protégée).</li>
          <li>Le nom de votre boutique et son numéro WhatsApp.</li>
        </ul>
        <p>Ces données servent à créer et sécuriser votre compte, gérer votre boutique et permettre les commandes sur WhatsApp. Elles ne sont pas vendues. Le mot de passe n’est jamais enregistré en clair.</p>
        <p>Vous pouvez demander l’accès, la correction ou la suppression de vos données. Pour toute question, contactez l’administrateur du site.</p>
        <a href="/privacy.php" target="_blank" rel="noopener">Lire la politique complète</a>
        <div class="form-check mt-4">
          <input class="form-check-input" type="checkbox" id="privacy-consent">
          <label class="form-check-label" for="privacy-consent">
            J’ai lu la politique et j’autorise Ecowatshap à collecter et utiliser les données indiquées pour gérer mon compte vendeur.
          </label>
        </div>
      </div>
    <div class="privacy-modal-footer">
        <button type="button" class="btn btn-outline-secondary" id="privacy-decline">Refuser</button>
        <button type="button" class="btn btn-success" id="privacy-accept" disabled>Accepter et continuer</button>
      </div>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const modalElement = document.querySelector('#privacy-modal');
  const consent = document.querySelector('#privacy-consent');
  const accept = document.querySelector('#privacy-accept');
  const decline = document.querySelector('#privacy-decline');
  const form = document.querySelector('#register-form');
  const consentValue = document.querySelector('#privacy-consent-value');

  if (!modalElement) return;
  modalElement.hidden = false;

  consent.addEventListener('change', () => {
    accept.disabled = !consent.checked;
  });
  accept.addEventListener('click', () => {
    consentValue.value = '1';
    form.hidden = false;
    modalElement.hidden = true;
  });
  decline.addEventListener('click', () => {
    window.location.href = '/boutiques.php';
  });
});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
