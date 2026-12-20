# Ecowatshap — boutique WhatsApp en PHP

Application e-commerce mobile-first en PHP 8+, MySQL/MariaDB, Bootstrap 5.3.3 et Bootstrap Icons 1.11.3. Ce guide décrit le déploiement sur InfinityFree, de la création de l’hébergement jusqu’aux tests.

## Arborescence

```text
.htaccess                 Routage vers le dossier public et protection des fichiers privés
config/
  db.php                  Connexion PDO
  local.php               Identifiants de base de données (à créer sur l’hébergement)
database/
  schema.sql              Tables et données de démonstration
includes/
  app.php                 Sessions, protection CSRF et fonctions communes
  header.php
  footer.php
public/                   Fichiers web servis par Apache
  assets/css/app.css
  assets/js/app.js
  uploads/                Images téléversées
  login.php
  register.php
  dashboard.php
  boutiques.php
  boutique.php
```

## Déploiement sur InfinityFree

### 1. Créer le site

1. Créez un compte InfinityFree et un compte d’hébergement.
2. Choisissez un sous-domaine gratuit proposé ou associez votre propre domaine, puis attendez que le domaine soit indiqué comme actif dans le panneau de contrôle.
3. Dans les réglages PHP de l’hébergement, sélectionnez une version PHP 8.x proposée. L’application a besoin de PDO MySQL, Fileinfo, mbstring et iconv.

### 2. Créer la base de données

1. Dans le panneau de contrôle, ouvrez la section **MySQL Databases** et créez une base.
2. Notez exactement le nom de la base, le nom d’utilisateur, le mot de passe et le nom d’hôte MySQL indiqués par le panneau. Les noms peuvent inclure un préfixe propre à votre compte.
3. Utilisez l’hôte MySQL fourni par InfinityFree — pas `localhost` — et ne supposez pas que le nom de la base est simplement `ecowatshap`.
4. Ouvrez **phpMyAdmin** depuis le panneau, sélectionnez la base créée, puis importez `database/schema.sql` depuis l’onglet **Import**. Le script crée les tables et les comptes de démonstration dans la base sélectionnée.

### 3. Téléverser l’application

1. Ouvrez le gestionnaire de fichiers InfinityFree ou connectez-vous par FTP avec les paramètres FTP affichés dans le panneau. Le serveur FTP, le nom d’utilisateur FTP et les identifiants MySQL sont distincts : utilisez ceux correspondant au service concerné.
2. Ouvrez le dossier `htdocs`, activez l’affichage des fichiers cachés dans votre client FTP, puis téléversez **le contenu du dépôt** en conservant la structure : `.htaccess`, `config/`, `database/`, `includes/` et `public/`. Ne téléversez pas le dossier `.git` ni de fichier `.env` contenant des identifiants.
3. Dans `htdocs/config/`, créez `local.php` avec les valeurs de votre compte :

   ```php
   <?php
   return [
       'host' => 'nom-hote-mysql-fourni-par-infinityfree',
       'port' => '3306',
       'name' => 'nom-complet-de-la-base',
       'user' => 'nom-complet-de-l-utilisateur',
       'password' => 'mot-de-passe-mysql',
   ];
   ```

   Remplacez chaque valeur par celle indiquée dans votre panneau. Ce fichier est ignoré par Git et les accès directs au dossier `config/` sont bloqués par `.htaccess`. Ne publiez pas son contenu.

4. Vérifiez que `public/uploads/` existe et qu’il est accessible en écriture par PHP. Les images acceptées sont JPG, PNG ou WebP, jusqu’à 5 Mo chacune.

Si la base existe déjà avant cette mise à jour, importez une fois `database/privacy-consent-migration.sql` depuis phpMyAdmin pour ajouter les champs qui enregistrent la version et la date du consentement.

### 4. Ouvrir et vérifier le site

1. Visitez le domaine ou sous-domaine activé. La page d’accueil doit ouvrir l’annuaire des boutiques.
2. Vérifiez `/boutiques.php`, la vitrine `/boutique/chez-aicha` et aussi l’URL de secours `/boutique.php?slug=chez-aicha`.
3. Testez le compte démo : `aicha@ecowatshap.com` / `password123`, ou le bouton **Connexion Démo**. Testez l’ajout et la modification d’un produit, puis le panier et le lien WhatsApp.
4. Activez le certificat SSL depuis le panneau InfinityFree si cette option est disponible pour votre domaine, puis vérifiez que le site s’ouvre en HTTPS.
5. Avant de partager le site, créez votre propre compte vendeur et supprimez les comptes de démonstration depuis phpMyAdmin :

   ```sql
   DELETE FROM users
   WHERE email IN (
     'aicha@ecowatshap.com',
     'tech@ecowatshap.com',
     'saveurs@ecowatshap.com',
     'glow@ecowatshap.com'
   );
   ```

   Les boutiques et produits associés sont supprimés automatiquement. La connexion démo ne fonctionnera plus après cette suppression.

## Déploiement local

1. Créez une base MySQL nommée `ecowatshap`, puis importez le schéma avec `mysql -u root -p ecowatshap < database/schema.sql`.
2. Définissez `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` et `DB_PASSWORD`, ou créez `config/local.php` comme indiqué ci-dessus.
3. Faites pointer le document root du serveur web vers `public/`. Activez `mod_rewrite` et l’autorisation des règles `.htaccess` pour les URL propres.
4. PHP doit disposer de PDO MySQL, Fileinfo, mbstring et iconv. En production, activez HTTPS.

## Dépannage

- **Erreur de connexion à la base** : recopiez l’hôte MySQL, le nom de base et l’utilisateur tels qu’affichés dans le panneau, préfixes inclus. Sur InfinityFree, ne remplacez pas l’hôte par `localhost`.
- **Erreur 500 ou URL `/boutique/chez-aicha` introuvable** : vérifiez que le fichier `.htaccess` situé à la racine de `htdocs` a bien été téléversé et que les règles de réécriture Apache sont acceptées. L’URL `boutique.php?slug=chez-aicha` est disponible sans URL propre.
- **Échec d’import SQL** : sélectionnez d’abord la base créée dans phpMyAdmin, puis importez le fichier. Le schéma ne tente pas de créer une base, car l’hébergeur attribue lui-même son nom.
- **Échec de téléversement d’image** : confirmez que `public/uploads/` existe et est accessible en écriture, et que l’image est au format JPG, PNG ou WebP et ne dépasse pas 5 Mo.

Les commandes sont récapitulées dans le panier et ouvertes dans WhatsApp ; cette version ne stocke pas les commandes et ne traite pas de paiement sur le serveur.

Après la création de votre boutique, son espace vendeur affiche un QR code contenant le lien direct de la vitrine, avec une option de téléchargement PNG. La génération se fait dans le navigateur avec QRCode.js servi par cdnjs ; une connexion à cdnjs est donc nécessaire pour afficher et télécharger le code.
