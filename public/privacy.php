<?php
require_once __DIR__ . '/../includes/app.php';

$pageTitle = 'Politique de confidentialité';
require __DIR__ . '/../includes/header.php';
?>
<section class="container py-4 py-md-5">
  <article class="card border-0 shadow-sm mx-auto" style="max-width: 800px;">
    <div class="card-body p-4 p-md-5">
      <span class="eyebrow text-success">Informations sur vos données</span>
      <h1 class="h2 mt-2 mb-4">Politique de confidentialité</h1>

      <h2 class="h5">Données collectées</h2>
      <p>Lors de la création d’un compte vendeur, nous collectons votre nom, votre adresse e-mail, votre mot de passe, le nom de votre boutique et votre numéro WhatsApp.</p>

      <h2 class="h5 mt-4">Utilisation des données</h2>
      <p>Ces données sont utilisées pour créer et sécuriser votre compte, afficher les informations de votre boutique, gérer les produits et permettre aux clients de vous contacter sur WhatsApp.</p>

      <h2 class="h5 mt-4">Sécurité et conservation</h2>
      <p>Les mots de passe sont enregistrés sous forme de hachage sécurisé. Nous appliquons des mesures techniques raisonnables pour protéger les données. Elles sont conservées tant que votre compte reste actif ou selon les obligations applicables.</p>

      <h2 class="h5 mt-4">Partage des données</h2>
      <p>Vos données ne sont pas vendues. Les informations publiques de votre boutique peuvent être visibles sur le site. Votre adresse e-mail et vos données de connexion ne doivent pas être publiées sur la vitrine.</p>

      <h2 class="h5 mt-4">Vos choix et vos droits</h2>
      <p>Vous pouvez demander l’accès, la correction ou la suppression de vos données et retirer votre consentement pour les traitements facultatifs en contactant l’administrateur du site.</p>

      <h2 class="h5 mt-4">Consentement</h2>
      <p>Le consentement est demandé avant la création du compte vendeur. Le refus empêche la création du compte, car les données indiquées sont nécessaires au service.</p>

      <a class="btn btn-success mt-3" href="/register.php">Créer mon compte</a>
    </div>
  </article>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
