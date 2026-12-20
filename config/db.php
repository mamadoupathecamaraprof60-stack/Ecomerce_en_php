<?php

declare(strict_types=1);

/**
 * Retourne la connexion PDO singleton configurée en utf8mb4.
 *
 * Priorité : `config/local.php`, puis variables d'environnement.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $localConfigFile = __DIR__ . '/local.php';
    $settings = [];

    if (is_file($localConfigFile)) {
        $loaded = require $localConfigFile;
        if (!is_array($loaded)) {
            error_log('[Ecowatshap] config/local.php doit retourner un tableau.');
            http_response_code(500);
            exit('Le service est temporairement indisponible.');
        }
        $settings = $loaded;
    }

    $host = (string) ($settings['host'] ?? (getenv('DB_HOST') ?: '127.0.0.1'));
    $port = (string) ($settings['port'] ?? (getenv('DB_PORT') ?: '3306'));
    $name = (string) ($settings['name'] ?? (getenv('DB_NAME') ?: 'ecowatshap'));
    $user = (string) ($settings['user'] ?? (getenv('DB_USER') ?: 'root'));
    $password = (string) ($settings['password'] ?? (getenv('DB_PASSWORD') ?: ''));
    $debug = (bool) ($settings['debug'] ?? filter_var(getenv('APP_DEBUG'), FILTER_VALIDATE_BOOLEAN));

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);

    try {
        $pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci',
        ]);
    } catch (PDOException $exception) {
        error_log('[Ecowatshap] Connexion base de données impossible : ' . $exception->getMessage());
        http_response_code(500);

        if ($debug) {
            exit('Erreur MySQL : ' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8'));
        }

        exit('Le service est temporairement indisponible. Vérifiez la configuration de la base de données.');
    }

    return $pdo;
}
