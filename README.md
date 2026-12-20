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

### Avant l’import

1. Conservez une sauvegarde du dépôt ou téléchargez une archive ZIP depuis GitHub.
2. Préparez l’adresse du site, une adresse e-mail de contact pour la confidentialité et les identifiants MySQL fournis par l’hébergeur.
3. Cette application nécessite HTTPS, PHP 8 ou supérieur, PDO MySQL, `mbstring`, `fileinfo` et `iconv`.

### 1. Créer le compte et le site

1. Ouvrez InfinityFree et créez un compte gratuit.
2. Dans le panneau, choisissez **Create Site**.
3. Saisissez un sous-domaine gratuit proposé ou ajoutez un domaine que vous possédez déjà.
4. Attendez que le site soit indiqué comme actif.
5. Ouvrez les paramètres PHP de l’hébergement et sélectionnez une version PHP 8.x disponible.
6. Depuis **SSL**, activez HTTPS si le domaine est compatible.

### 2. Créer la base de données

1. Dans le panneau de contrôle, ouvrez la section **MySQL Databases** et créez une base.
2. Créez ou sélectionnez un utilisateur MySQL, puis associez cet utilisateur à la base avec tous les privilèges nécessaires.
3. Notez exactement le nom complet de la base, le nom complet de l’utilisateur, le mot de passe et le nom d’hôte affichés par le panneau.
4. Ouvrez **phpMyAdmin** depuis InfinityFree.
5. Sélectionnez la nouvelle base dans la colonne de gauche.
6. Cliquez sur **Importer**, choisissez `database/schema.sql`, puis lancez l’import.
7. Utilisez l’hôte MySQL indiqué par InfinityFree, jamais `localhost`, sauf si l’hôte du panneau indique explicitement une autre valeur.
8. Le script crée les tables, les données de démonstration et les champs de consentement de confidentialité.

### 3. Téléverser l’application

1. Depuis le panneau InfinityFree, ouvrez **Online File Manager**, ou utilisez FileZilla avec les informations FTP du compte.
2. Ouvrez le dossier `htdocs`. Pour un domaine principal, c’est généralement le dossier actif du site.
3. Téléversez à la racine de `htdocs` les dossiers et fichiers suivants du dépôt : `.htaccess`, `config/`, `database/`, `includes/` et `public/`.
4. Ne téléversez ni `.git/`, ni `.env`, ni les identifiants personnels.
5. Vérifiez que `htdocs/public/assets/` et `htdocs/public/uploads/` sont présents.
6. Dans `htdocs/config/`, créez un fichier `local.php` avec les valeurs réelles du panneau :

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

7. Vérifiez que `public/uploads/` existe. Dans le gestionnaire de fichiers, donnez à ce dossier les permissions d’écriture prises en charge par l’hébergeur, généralement `755` ou selon sa documentation.
8. Les images acceptées sont JPG, PNG ou WebP, jusqu’à 5 Mo chacune.

**Base déjà existante :** si votre base contient déjà la table `users` avant cette mise à jour, importez une fois `database/privacy-consent-migration.sql` depuis phpMyAdmin. Ce script ajoute la date et la version du consentement.

### 4. Ouvrir et vérifier le site

1. Ouvrez `https://votre-domaine/boutiques.php`.
2. Vérifiez `/privacy.php`, `/register.php`, la vitrine `/boutique/chez-aicha` et l’URL de secours `/boutique.php?slug=chez-aicha`.
3. Sur `/register.php`, vérifiez que le formulaire reste masqué tant que la politique n’est pas acceptée.
4. Testez une inscription avec une adresse réelle, puis vérifiez que l’acceptation apparaît dans la table `users`.
5. Testez le compte démo : `aicha@ecowatshap.com` / `password123`, ou le bouton **Connexion Démo**.
6. Testez l’ajout d’un produit, sa modification, le panier et le lien WhatsApp.
7. Avant de publier définitivement, créez votre propre compte vendeur et supprimez les comptes de démonstration depuis phpMyAdmin :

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

### 5. Mettre à jour plus tard

1. Téléchargez une sauvegarde de `config/local.php` et de la base MySQL avant toute modification.
2. Téléversez uniquement les fichiers modifiés, ou remplacez toute l’application si vous avez vérifié les fichiers locaux.
3. Ne remplacez jamais `config/local.php` par les identifiants de votre dépôt local.
4. Après une mise à jour du schéma, réimportez uniquement les migrations nécessaires depuis phpMyAdmin.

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
