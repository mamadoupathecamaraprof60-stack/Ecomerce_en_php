<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: DENY');

function h(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(419);
        exit('Votre session a expiré. Rechargez la page et réessayez.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($message) ? $message : null;
}

function current_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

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

function slugify(string $text): string
{
    $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
    $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $text), '-'));
    return $slug !== '' ? substr($slug, 0, 110) : 'boutique';
}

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

function store_upload(string $field): ?string
{
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Le téléversement de l’image a échoué.');
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Chaque image doit peser au maximum 5 Mo.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Format d’image non pris en charge. Utilisez JPG, PNG ou WebP.');
    }
    if (!extension_loaded('gd')) {
        throw new RuntimeException('La compression des images nécessite l’extension GD de PHP.');
    }

    $imageInfo = getimagesize($file['tmp_name']);
    if ($imageInfo === false || ($imageInfo['mime'] ?? '') !== $mime) {
        throw new RuntimeException('Le fichier téléversé ne contient pas une image valide.');
    }
    $contents = file_get_contents($file['tmp_name']);
    $source = $contents === false ? false : imagecreatefromstring($contents);
    if ($source === false) {
        throw new RuntimeException('Impossible de lire cette image. Vérifiez son format et réessayez.');
    }

    $directory = __DIR__ . '/../public/uploads';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        imagedestroy($source);
        throw new RuntimeException('Le dossier de téléversement ne peut pas être créé.');
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    $destination = $directory . '/' . $filename;
    $width = imagesx($source);
    $height = imagesy($source);
    $scaledWidth = min(800, $width);
    $scaledHeight = max(1, (int) round($height * ($scaledWidth / $width)));
    $image = imagecreatetruecolor($scaledWidth, $scaledHeight);
    if ($image === false) {
        imagedestroy($source);
        throw new RuntimeException('Impossible de préparer la compression de cette image.');
    }

    if ($mime === 'image/jpeg') {
        $white = imagecolorallocate($image, 255, 255, 255);
        imagefill($image, 0, 0, $white);
    } else {
        imagealphablending($image, false);
        imagesavealpha($image, true);
        $transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);
        imagefill($image, 0, 0, $transparent);
    }
    imagecopyresampled($image, $source, 0, 0, 0, 0, $scaledWidth, $scaledHeight, $width, $height);
    $saved = match ($mime) {
        'image/jpeg' => imagejpeg($image, $destination, 80),
        'image/png' => imagepng($image, $destination, 6),
        'image/webp' => function_exists('imagewebp') && imagewebp($image, $destination, 80),
    };
    imagedestroy($source);
    imagedestroy($image);
    if (!$saved) {
        if (is_file($destination)) {
            unlink($destination);
        }
        throw new RuntimeException('Impossible d’enregistrer l’image compressée. Vérifiez le support du format par GD.');
    }
    return '/uploads/' . $filename;
}

function shop_is_open(array $shop): bool
{
    $timezone = new DateTimeZone('Africa/Conakry');
    $now = new DateTimeImmutable('now', $timezone);
    $currentTime = $now->format('H:i:s');
    $openingTime = (string) ($shop['opening_time'] ?? '08:00:00');
    $closingTime = (string) ($shop['closing_time'] ?? '20:00:00');

    if ($openingTime === $closingTime) {
        return true;
    }
    if ($openingTime < $closingTime) {
        return $currentTime >= $openingTime && $currentTime < $closingTime;
    }
    return $currentTime >= $openingTime || $currentTime < $closingTime;
}

function format_price(string|int|float $price, string $currency): string
{
    return number_format((float) $price, 0, ',', ' ') . ' ' . $currency;
}
