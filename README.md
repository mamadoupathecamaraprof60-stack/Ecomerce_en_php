# Ecowatshap — Social Commerce WhatsApp en PHP 8+

Plateforme de **Social Commerce mobile-first** en PHP 8+ natif, MySQL/MariaDB (`utf8mb4`), Bootstrap 5.3.3, Bootstrap Icons 1.11.3 et QRCode.js, conçue pour les commerçants en **Guinée (+224)**, au **Sénégal (+221)** et en **Côte d'Ivoire (+225)**.

---

## Vision & fonctionnalités clés

- **Zero-Friction WhatsApp Checkout** : aucun compte requis pour l'acheteur. Le panier génère un message WhatsApp pré-rempli et structuré vers `wa.me`.
- **Mobile-First & Low-Bandwidth** : pages légères, `loading="lazy"` sur les images, zéro framework lourd.
- **Formatage multi-devises** : `GNF` et `FCFA` sans décimales inutiles (`.00`), `EUR` et `USD` pris en charge.
- **Encodage `utf8mb4` complet** : accents français et émojis commerciaux préservés dans les fiches boutiques et produits.
- **Vitrines vendeurs & QR Code** : URL propres (`/boutique/slug`) avec génération et téléchargement PNG du QR Code via QRCode.js.
- **Sécurité intégrée** : PDO préparé (`ATTR_EMULATE_PREPARES => false`), CSRF, échappement XSS (`h()`), validation stricte des uploads (`finfo` + `getimagesize()`), blocage d'exécution dans `public/uploads/.htaccess` et en-têtes HTTP de sécurité (CSP, `X-Frame-Options`, `X-Content-Type-Options`).

---

## Architecture des dossiers

```text
.htaccess                      # Routage vers /public et blocage des dossiers/fichiers sensibles
config/
  db.php                       # Connexion PDO singleton (utf8mb4)
  local.php                    # Identifiants réels (non versionné)
database/
  schema.sql                   # Schéma de production en utf8mb4_unicode_ci (sans comptes démo)
includes/
  app.php                      # Sessions durcies, CSRF, CSP, prix, wa.me, uploads
  header.php                   # En-tête HTML commun
  footer.php                   # Pied de page HTML commun
src/                           # (Cible recommandée pour découpler la logique)
  Repositories/                # Requêtes PDO (User, Shop, Product)
  Services/                    # Logique métier (WhatsApp, Upload, Auth)
templates/                     # (Cible recommandée pour les vues HTML pures)
public/                        # DocumentRoot web
  .htaccess                    # Réécriture /boutique/<slug> -> boutique.php?slug=<slug>
  assets/css/app.css
  assets/js/app.js
  uploads/
    .htaccess                  # Interdiction stricte d'exécution de scripts
  login.php
  register.php
  dashboard.php
  boutiques.php
  boutique.php
```

---

## Prérequis & installation locale

### Prérequis
- **PHP 8.0+** avec extensions : `pdo_mysql`, `fileinfo`, `mbstring`, `iconv`
- **MySQL 5.7+** ou **MariaDB 10.3+**
- Apache (`mod_rewrite` activé) ou serveur PHP intégré

### Exemple de `.env.example`

```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=ecowatshap
DB_USER=root
DB_PASSWORD=
APP_DEBUG=true
```

### Étapes locales
1. Créer la base en `utf8mb4` :
   ```sql
   CREATE DATABASE ecowatshap CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. Importer le schéma :
   ```bash
   mysql -u root -p ecowatshap < database/schema.sql
   ```
3. Configurer la connexion via les variables d'environnement ci-dessus **ou** en créant `config/local.php` :
   ```php
   <?php
   declare(strict_types=1);

   return [
       'host' => '127.0.0.1',
       'port' => '3306',
       'name' => 'ecowatshap',
       'user' => 'root',
       'password' => '',
       'debug' => true,
   ];
   ```
4. Démarrer en local :
   ```bash
   php -S localhost:8000 -t public
   ```
   Ou configurer un VirtualHost Apache avec `DocumentRoot` pointant vers `public/`.

---

## Déploiement sur hébergement mutualisé (InfinityFree)

### 1. Créer l'hébergement et activer PHP 8.x
1. Créez un compte InfinityFree et choisissez un sous-domaine ou nom de domaine personnalisé.
2. Dans **VistaPanel > Select PHP Version**, sélectionnez **PHP 8.1 ou 8.2** et vérifiez les extensions : `pdo_mysql`, `fileinfo`, `mbstring`, `iconv`.

### 2. Créer et importer la base MySQL
1. Dans **VistaPanel > MySQL Databases**, créez une base et relevez exactement :
   - **MySQL Hostname** (ex. `sqlXXX.infinityfree.com` — **jamais `localhost`**)
   - **Database Name** (ex. `if0_xxxxxxxx_ecowatshap`)
   - **Username** (ex. `if0_xxxxxxxx`)
   - **Password** (mot de passe du compte d'hébergement)
2. Ouvrez **phpMyAdmin**, sélectionnez la base créée, puis importez `database/schema.sql` (encodage `utf-8`).

### 3. Téléverser via FTP (FileZilla)
1. Dans FileZilla, activez **Serveur > Forcer l'affichage des fichiers cachés** afin d'inclure `.htaccess` et `public/uploads/.htaccess`.
2. Transférez le contenu du projet dans `htdocs/` en **excluant** `.git/`, `.env` et tout `config/local.php` de développement.
3. Créez `htdocs/config/local.php` :
   ```php
   <?php
   declare(strict_types=1);

   return [
       'host' => 'sqlXXX.infinityfree.com',
       'port' => '3306',
       'name' => 'if0_xxxxxxxx_ecowatshap',
       'user' => 'if0_xxxxxxxx',
       'password' => 'VOTRE_MOT_DE_PASSE_VPANEL',
       'debug' => false,
   ];
   ```
4. Vérifiez les permissions d'écriture (`755`) sur `htdocs/public/uploads/`.

### 4. SSL, tests et dépannage InfinityFree
1. Activez le **SSL gratuit (HTTPS)** dans l'espace client InfinityFree.
2. Vérifiez `/boutiques.php`, `/boutique/<slug>` (et `/boutique.php?slug=<slug>`), l'inscription, l'upload d'image JPG/PNG/WebP (≤ 2 Mo), le QR Code et le lien WhatsApp.
3. **Dépannage rapide** :
   - *Erreur SQL `[2002]`* : remplacez `localhost` par `sqlXXX.infinityfree.com`.
   - *Erreur 500* : vérifiez la compatibilité des directives dans `.htaccess` (en particulier `<IfModule mod_php*.c>` dans `public/uploads/.htaccess`).
   - *Émojis en `??`* : vérifiez que la base et les tables sont en `utf8mb4_unicode_ci`.

---

## Déploiement sur VPS (Ubuntu / Debian + Apache ou Nginx)

1. Installer **PHP 8.2+**, `php-mysql`, `php-mbstring`, `php-fileinfo`, `php-xml`, **MariaDB** et **Apache 2** (`a2enmod rewrite headers`).
2. Cloner le dépôt hors de `/var/www/html` (ex. `/var/www/ecowatshap`) et pointer `DocumentRoot` vers `/var/www/ecowatshap/public`.
3. Définir `AllowOverride All` sur le répertoire `public/` pour activer `.htaccess` et `public/uploads/.htaccess`.
4. Importer `database/schema.sql`, créer `config/local.php` avec `'debug' => false` et un utilisateur MySQL dédié à droits minimaux (`SELECT, INSERT, UPDATE, DELETE`).
5. Donner l'écriture uniquement à `public/uploads/` :
   ```bash
   sudo chown -R www-data:www-data /var/www/ecowatshap/public/uploads
   sudo chmod 755 /var/www/ecowatshap/public/uploads
   ```
6. Activer HTTPS via **Certbot (Let's Encrypt)** :
   ```bash
   sudo certbot --apache -d votre-domaine.com
   ```

---

## Checklist sécurité avant mise en production

- [ ] `'debug' => false` (aucune erreur PDO affichée aux visiteurs).
- [ ] Aucun compte de démonstration (`aicha@ecowatshap.com`, etc.) présent dans la table `users`.
- [ ] `config/local.php` et `.env` exclus du dépôt Git et inaccessibles en HTTP (`403`).
- [ ] `public/uploads/.htaccess` actif (tester l'impossibilité d'exécuter un fichier `.php`).
- [ ] Certificat SSL/HTTPS actif (le cookie de session bascule automatiquement en `Secure`).
- [ ] Sauvegardes régulières de la base MySQL (`utf8mb4`) et du dossier `public/uploads/`.
