<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

/**
 * Détermine si la requête courante est servie en HTTPS (y compris derrière un proxy).
 */
function is_https_request(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }

    if (
        !empty($_SERVER['HTTP_X_FORWARDED_PROTO'])
        && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https'
    ) {
        return true;
    }

    return (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

/**
 * Envoie les en-têtes de sécurité HTTP avant toute sortie HTML.
 */
function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }

    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: DENY');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header(
        "Content-Security-Policy: default-src 'self'; "
        . "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; "
        . "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
        . "font-src 'self' https://cdn.jsdelivr.net data:; "
        . "img-src 'self' data: blob: https://images.unsplash.com; "
        . "connect-src 'self'; "
        . "frame-ancestors 'none';"
    );
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => is_https_request(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

send_security_headers();

/**
 * Échappe une valeur pour un affichage HTML sûr (XSS).
 */
function h(string|int|float|null $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Retourne (ou génère) le jeton CSRF stocké en session.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Vérifie le jeton CSRF soumis en POST.
 */
function verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(419);
        exit('Votre session a expiré. Rechargez la page et réessayez.');
    }
}

/**
 * Stocke un message flash en session.
 */
function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Récupère et consomme le message flash courant.
 */
function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return is_array($message) ? $message : null;
}

/**
 * Retourne l'utilisateur connecté ou null.
 */
function current_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

/**
 * Impose l'authentification vendeur pour accéder à la page courante.
 */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash('warning', 'Connectez-vous pour accéder à votre espace vendeur.');
        header('Location: /login.php');
        exit;
    }

    return $user;
}

/**
 * Transforme un nom en slug URL propre.
 */
function slugify(string $text): string
{
    $converted = function_exists('iconv') ? @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) : false;
    $text = is_string($converted) && $converted !== '' ? $converted : $text;
    $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $text), '-'));

    return $slug !== '' ? substr($slug, 0, 110) : 'boutique';
}

/**
 * Génère un slug unique pour une boutique dans la table `shops`.
 */
function unique_shop_slug(PDO $pdo, string $name, ?int $exceptShopId = null): string
{
    $base = slugify($name);
    $slug = $base;
    $suffix = 2;

    while (true) {
        $sql = 'SELECT id FROM shops WHERE slug = :slug';
        $params = ['slug' => $slug];

        if ($exceptShopId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $exceptShopId;
        }

        $statement = $pdo->prepare($sql);
        $statement->execute($params);

        if (!$statement->fetch()) {
            return $slug;
        }

        $slug = substr($base, 0, 100) . '-' . $suffix++;
    }
}

/**
 * Valide et enregistre une image dans `public/uploads/`.
 * Limite par défaut : 2 Mo (optimisé pour mobile 3G et hébergement mutualisé).
 */
function store_upload(string $field, int $maxBytes = 2_097_152): ?string
{
    if (!isset($_FILES[$field]) || (int) ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES[$field];
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($error !== UPLOAD_ERR_OK) {
        $message = match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Chaque image doit peser au maximum 2 Mo.',
            default => 'Le téléversement de l’image a échoué.',
        };
        throw new RuntimeException($message);
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        throw new RuntimeException('Le fichier téléversé est invalide.');
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        throw new RuntimeException('Chaque image doit peser au maximum 2 Mo.');
    }

    // 1. Vérification du MIME réel
    $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmpPath);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Format d’image non pris en charge. Utilisez JPG, PNG ou WebP.');
    }

    // 2. Vérification structurelle de l'image
    if (@getimagesize($tmpPath) === false) {
        throw new RuntimeException('Le fichier envoyé n’est pas une image valide.');
    }

    $directory = __DIR__ . '/../public/uploads';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Le dossier de téléversement ne peut pas être créé.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    $destination = $directory . '/' . $filename;

    if (!move_uploaded_file($tmpPath, $destination)) {
        throw new RuntimeException('Impossible d’enregistrer l’image téléversée.');
    }

    @chmod($destination, 0644);

    return '/uploads/' . $filename;
}

/**
 * Formate intelligemment un prix selon la devise :
 * - GNF / FCFA : aucune décimale inutile (.00 supprimé)
 * - EUR / USD  : 2 décimales uniquement si nécessaire
 */
function format_price(string|int|float $price, string $currency = 'GNF'): string
{
    $value = (float) $price;
    $currency = strtoupper(trim($currency));

    if (in_array($currency, ['GNF', 'FCFA', 'XOF', 'XAF'], true)) {
        $label = ($currency === 'XOF' || $currency === 'XAF') ? 'FCFA' : $currency;
        return number_format((float) round($value), 0, ',', ' ') . ' ' . $label;
    }

    $hasDecimals = abs($value - floor($value)) > 0.0001;
    $formatted = number_format($value, $hasDecimals ? 2 : 0, ',', ' ');

    return match ($currency) {
        'EUR' => $formatted . ' €',
        'USD' => '$' . $formatted,
        default => $formatted . ' ' . $currency,
    };
}

/**
 * Normalise un numéro WhatsApp au format international (chiffres uniquement).
 */
function normalize_whatsapp_number(string $countryCode, string $whatsappNumber): string
{
    $prefix = preg_replace('/\D+/', '', $countryCode) ?? '224';
    $digits = preg_replace('/\D+/', '', $whatsappNumber) ?? '';

    if ($digits === '') {
        return '';
    }

    if (str_starts_with($digits, '00')) {
        $digits = substr($digits, 2);
    }

    if (str_starts_with($digits, $prefix)) {
        return $digits;
    }

    return $prefix . ltrim($digits, '0');
}

/**
 * Construit un lien `https://wa.me/...` sécurisé et encodé.
 */
function build_whatsapp_url(string $countryCode, string $whatsappNumber, string $message): string
{
    $phone = normalize_whatsapp_number($countryCode, $whatsappNumber);
    if ($phone === '') {
        return '#';
    }

    return 'https://wa.me/' . $phone . '?text=' . rawurlencode($message);
}

/**
 * Construit un message de commande WhatsApp clair et engageant.
 *
 * @param array<int, array{name: string, qty: int, price: float}> $items
 */
function build_whatsapp_order_message(string $shopName, array $items, string $currency = 'GNF'): string
{
    $lines = [
        'Bonjour ' . $shopName . ' !',
        'Je souhaite passer commande via Ecowatshap :',
        '',
    ];

    $total = 0.0;

    foreach ($items as $item) {
        $qty = max(1, (int) ($item['qty'] ?? 1));
        $unitPrice = max(0.0, (float) ($item['price'] ?? 0));
        $subtotal = $qty * $unitPrice;
        $total += $subtotal;

        $lines[] = sprintf(
            '• %dx %s — %s',
            $qty,
            trim((string) ($item['name'] ?? 'Produit')),
            format_price($subtotal, $currency)
        );
    }

    $lines[] = '';
    $lines[] = '*Total estimé : ' . format_price($total, $currency) . '*';
    $lines[] = 'Merci de confirmer la disponibilité et la livraison.';

    return implode("\n", $lines);
}
