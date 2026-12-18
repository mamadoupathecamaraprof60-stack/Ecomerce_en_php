# Ecowatshap — boutique WhatsApp en PHP

Version PHP 8+ / MySQL de l’application Ecowatshap. Interface mobile-first en Bootstrap 5.3.3 et Bootstrap Icons 1.11.3, sans framework lourd.

## Arborescence

```text
config/
  db.php                  Connexion PDO
database/
  schema.sql              Schéma MySQL et données de démonstration
includes/
  app.php                 Session, protection CSRF, échappement et utilitaires
  header.php
  footer.php
public/                   Racine web à configurer sur cet emplacement
  assets/css/app.css
  assets/js/app.js
  uploads/                Images téléversées (exécution PHP interdite)
  login.php
  register.php
  dashboard.php
  boutiques.php
  boutique.php
```

## Installation

1. Configurez MySQL/MariaDB et importez `database/schema.sql` (par exemple `mysql -u root -p < database/schema.sql`).
2. Définissez les variables `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` et `DB_PASSWORD` dans l’environnement PHP du serveur. À défaut, la configuration utilise `127.0.0.1`, `3306`, `ecowatshap`, `root` et un mot de passe vide pour le développement local.
3. Configurez le document root du site sur le dossier `public/`. Activez `mod_rewrite` et `AllowOverride All` pour les URL `/boutique/chez-aicha`. L’URL `boutique.php?slug=chez-aicha` reste disponible.
4. Assurez-vous que PHP dispose de PDO MySQL, Fileinfo, mbstring, iconv et d’un dossier `public/uploads/` accessible en écriture par PHP. En production, activez HTTPS.
5. Ouvrez `/boutiques.php`.

## Démonstration

- E-mail : `aicha@ecowatshap.com`
- Mot de passe : `password123`
- Le bouton **Connexion Démo** ouvre ce compte.
- Les trois autres comptes de démonstration utilisent le même mot de passe.

Remplacez ou désactivez les comptes de démonstration avant le déploiement public. Les commandes sont récapitulées dans le panier et ouvertes dans WhatsApp ; aucun paiement ni enregistrement de commande n’est effectué sur le serveur.
