<?php
require_once __DIR__ . '/../includes/app.php';
$user = require_login();
$pdo = db();
$statement = $pdo->prepare('SELECT * FROM shops WHERE owner_id = :owner_id');
$statement->execute(['owner_id' => $user['id']]);
$shop = $statement->fetch();
if (!$shop) {
    http_response_code(404);
    exit('Aucune boutique n’est associée à ce compte.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'save_shop') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $category = trim((string) ($_POST['category'] ?? ''));
            $city = trim((string) ($_POST['city'] ?? ''));
            $phone = preg_replace('/\D+/', '', (string) ($_POST['whatsapp_number'] ?? ''));
            $country = trim((string) ($_POST['country_code'] ?? '+224'));
            $currency = (string) ($_POST['currency'] ?? 'GNF');
            $openingTime = trim((string) ($_POST['opening_time'] ?? ''));
            $closingTime = trim((string) ($_POST['closing_time'] ?? ''));
            $isPublic = isset($_POST['is_public']) ? 1 : 0;
            if ($name === '' || mb_strlen($name) > 160 || $description === '' || mb_strlen($description) > 3000 ||
                $category === '' || mb_strlen($category) > 100 || $city === '' || mb_strlen($city) > 100 ||
                strlen($phone) < 8 || strlen($phone) > 15 ||
                !in_array($country, ['+224', '+225', '+221', '+223', '+226', '+237', '+228', '+229', '+33'], true) ||
                !in_array($currency, ['GNF', 'FCFA', 'EUR', 'USD'], true) ||
                !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $openingTime) ||
                !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $closingTime)) {
                throw new RuntimeException('Vérifiez les champs de la boutique et le numéro WhatsApp.');
            }
            $logo = store_upload('logo');
            $banner = store_upload('banner');
            $slug = unique_shop_slug($pdo, $name, (int) $shop['id']);
            $statement = $pdo->prepare(
                'UPDATE shops SET name = :name, slug = :slug, description = :description, category = :category,
                 city = :city, whatsapp_number = :phone, country_code = :country, currency = :currency,
                 opening_time = :opening_time, closing_time = :closing_time,
                 is_public = :is_public, logo_url = COALESCE(:logo, logo_url), banner_url = COALESCE(:banner, banner_url)
                 WHERE id = :id AND owner_id = :owner_id'
            );
            $statement->execute([
                'name' => $name, 'slug' => $slug, 'description' => $description, 'category' => $category,
                'city' => $city, 'phone' => $phone, 'country' => $country, 'currency' => $currency,
                'opening_time' => $openingTime, 'closing_time' => $closingTime,
                'is_public' => $isPublic, 'logo' => $logo, 'banner' => $banner,
                'id' => $shop['id'], 'owner_id' => $user['id'],
            ]);
            flash('success', 'Les informations de votre boutique ont été mises à jour.');
        } elseif ($action === 'save_product') {
            $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
            $name = trim((string) ($_POST['name'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $category = trim((string) ($_POST['category'] ?? 'Général'));
            $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
            $inStock = isset($_POST['in_stock']) ? 1 : 0;
            if ($name === '' || mb_strlen($name) > 160 || mb_strlen($description) > 3000 ||
                $category === '' || mb_strlen($category) > 100 || $price === false || $price < 0 || $price > 9999999999) {
                throw new RuntimeException('Vérifiez le nom, la catégorie, la description et le prix du produit.');
            }
            $image = store_upload('image');
            if ($productId) {
                $statement = $pdo->prepare('SELECT image_url FROM products WHERE id = :id AND shop_id = :shop_id');
                $statement->execute(['id' => $productId, 'shop_id' => $shop['id']]);
                $existing = $statement->fetch();
                if (!$existing) {
                    throw new RuntimeException('Ce produit n’existe pas dans votre boutique.');
                }
                $statement = $pdo->prepare(
                    'UPDATE products SET name = :name, description = :description, category = :category,
                     price = :price, in_stock = :in_stock, image_url = :image WHERE id = :id AND shop_id = :shop_id'
                );
                $statement->execute([
                    'name' => $name, 'description' => $description, 'category' => $category,
                    'price' => $price, 'in_stock' => $inStock, 'image' => $image ?? $existing['image_url'],
                    'id' => $productId, 'shop_id' => $shop['id'],
                ]);
                flash('success', 'Le produit a été modifié.');
            } else {
                $statement = $pdo->prepare(
                    'INSERT INTO products (shop_id, name, description, category, price, in_stock, image_url)
                     VALUES (:shop_id, :name, :description, :category, :price, :in_stock, :image)'
                );
                $statement->execute([
                    'shop_id' => $shop['id'], 'name' => $name, 'description' => $description,
                    'category' => $category, 'price' => $price, 'in_stock' => $inStock,
                    'image' => $image ?? '',
                ]);
                flash('success', 'Le produit a été ajouté.');
            }
        } elseif ($action === 'delete_product') {
            $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$productId) {
                throw new RuntimeException('Produit invalide.');
            }
            $statement = $pdo->prepare('DELETE FROM products WHERE id = :id AND shop_id = :shop_id');
            $statement->execute(['id' => $productId, 'shop_id' => $shop['id']]);
            flash($statement->rowCount() ? 'success' : 'warning', $statement->rowCount() ? 'Le produit a été supprimé.' : 'Produit introuvable.');
        } else {
            throw new RuntimeException('Action non reconnue.');
        }
    } catch (RuntimeException $exception) {
        flash('danger', $exception->getMessage());
    }
    header('Location: /dashboard.php');
    exit;
}

$statement = $pdo->prepare('SELECT * FROM products WHERE shop_id = :shop_id ORDER BY created_at DESC, id DESC');
$statement->execute(['shop_id' => $shop['id']]);
$products = $statement->fetchAll();
$pageTitle = 'Espace vendeur';
require __DIR__ . '/../includes/header.php';
?>
<section class="container py-3 py-md-4">
  <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div><p class="eyebrow mb-1">ESPACE VENDEUR</p><h1 class="h2 mb-0">Bonjour <?= h($user['name']) ?></h1></div>
    <a class="btn btn-outline-success" href="/boutique.php?slug=<?= h($shop['slug']) ?>" target="_blank" rel="noopener"><i class="bi bi-eye me-2"></i>Voir ma vitrine</a>
  </div>
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4 d-flex flex-column flex-md-row align-items-center gap-4">
      <div class="flex-grow-1">
        <h2 class="h5 mb-2"><i class="bi bi-qr-code me-2 text-success"></i>QR code de ma boutique</h2>
        <p class="text-secondary mb-2">Partagez ce code pour permettre à vos clients d’ouvrir directement votre boutique.</p>
        <a class="text-break" href="/boutique.php?slug=<?= h($shop['slug']) ?>" target="_blank" rel="noopener" data-shop-link>/boutique.php?slug=<?= h($shop['slug']) ?></a>
        <?php if (!$shop['is_public']): ?><p class="alert alert-warning py-2 mt-3 mb-0">Votre boutique n’est pas publique. Activez sa visibilité dans les paramètres pour que ce lien soit accessible.</p><?php endif; ?>
      </div>
      <div class="text-center">
        <div class="qr-code-frame mb-3" data-shop-qr data-shop-path="/boutique.php?slug=<?= h($shop['slug']) ?>" aria-live="polite">
          <span class="small text-secondary" data-qr-status>Génération du QR code…</span>
        </div>
        <button class="btn btn-sm btn-outline-success" type="button" data-qr-download data-qr-filename="qr-<?= h($shop['slug']) ?>.png" disabled>
          <i class="bi bi-download me-1"></i>Télécharger le QR code
        </button>
      </div>
    </div>
  </div>
  <div class="row g-4">
    <div class="col-12 col-xl-5">
      <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
          <h2 class="h5 mb-4"><i class="bi bi-shop me-2 text-success"></i>Ma boutique</h2>
          <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="save_shop">
            <div class="mb-3"><label class="form-label" for="shop-name">Nom</label><input class="form-control" id="shop-name" name="name" maxlength="160" required value="<?= h($shop['name']) ?>"></div>
            <div class="mb-3"><label class="form-label" for="slug">Adresse publique</label><div class="input-group"><span class="input-group-text">/boutique/</span><input class="form-control" id="slug" value="<?= h($shop['slug']) ?>" disabled></div><div class="form-text">Générée automatiquement à partir du nom de la boutique.</div></div>
            <div class="mb-3"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="3" maxlength="3000" required><?= h($shop['description']) ?></textarea></div>
            <div class="row g-3">
              <div class="col-12 col-sm-6"><label class="form-label" for="category">Catégorie</label><input class="form-control" id="category" name="category" maxlength="100" required value="<?= h($shop['category']) ?>"></div>
              <div class="col-12 col-sm-6"><label class="form-label" for="city">Ville</label><input class="form-control" id="city" name="city" maxlength="100" required value="<?= h($shop['city']) ?>"></div>
              <div class="col-5"><label class="form-label" for="country">Indicatif</label><select class="form-select" id="country" name="country_code"><?php foreach (['+224', '+225', '+221', '+223', '+226', '+237', '+228', '+229', '+33'] as $code): ?><option value="<?= h($code) ?>" <?= $shop['country_code'] === $code ? 'selected' : '' ?>><?= h($code) ?></option><?php endforeach; ?></select></div>
              <div class="col-7"><label class="form-label" for="phone">WhatsApp</label><input class="form-control" id="phone" name="whatsapp_number" inputmode="tel" minlength="8" maxlength="15" required value="<?= h($shop['whatsapp_number']) ?>"></div>
              <div class="col-12"><label class="form-label" for="currency">Devise</label><select class="form-select" id="currency" name="currency"><?php foreach (['GNF', 'FCFA', 'EUR', 'USD'] as $currency): ?><option value="<?= h($currency) ?>" <?= $shop['currency'] === $currency ? 'selected' : '' ?>><?= h($currency) ?></option><?php endforeach; ?></select></div>
              <div class="col-6"><label class="form-label" for="opening-time">Ouverture</label><input class="form-control" type="time" id="opening-time" name="opening_time" required value="<?= h(substr((string) $shop['opening_time'], 0, 5)) ?>"></div>
              <div class="col-6"><label class="form-label" for="closing-time">Fermeture</label><input class="form-control" type="time" id="closing-time" name="closing_time" required value="<?= h(substr((string) $shop['closing_time'], 0, 5)) ?>"></div>
              <div class="col-12"><label class="form-label" for="logo">Logo (JPG, PNG ou WebP, 5 Mo max.)</label><input class="form-control" type="file" id="logo" name="logo" accept="image/jpeg,image/png,image/webp"></div>
              <div class="col-12"><label class="form-label" for="banner">Bannière (JPG, PNG ou WebP, 5 Mo max.)</label><input class="form-control" type="file" id="banner" name="banner" accept="image/jpeg,image/png,image/webp"></div>
            </div>
            <div class="form-check form-switch my-3"><input class="form-check-input" type="checkbox" role="switch" id="public" name="is_public" <?= $shop['is_public'] ? 'checked' : '' ?>><label class="form-check-label" for="public">Boutique visible dans l’annuaire</label></div>
            <button class="btn btn-success w-100" type="submit">Enregistrer la boutique</button>
          </form>
        </div>
      </div>
    </div>
    <div class="col-12 col-xl-7">
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
          <h2 class="h5 mb-3"><i class="bi bi-plus-circle me-2 text-success"></i>Ajouter un produit</h2>
          <form method="post" enctype="multipart/form-data" class="row g-3">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="save_product">
            <div class="col-12 col-md-6"><label class="form-label" for="product-name">Nom</label><input class="form-control" id="product-name" name="name" required maxlength="160"></div>
            <div class="col-6 col-md-3"><label class="form-label" for="product-price">Prix (<?= h($shop['currency']) ?>)</label><input class="form-control" id="product-price" name="price" type="number" min="0" step="0.01" required></div>
            <div class="col-6 col-md-3"><label class="form-label" for="product-category">Catégorie</label><input class="form-control" id="product-category" name="category" maxlength="100" value="Général" required></div>
            <div class="col-12"><label class="form-label" for="product-description">Description</label><textarea class="form-control" id="product-description" name="description" rows="2" maxlength="3000"></textarea></div>
            <div class="col-12 col-md-7"><label class="form-label" for="product-image">Image (facultative, JPG, PNG ou WebP, 5 Mo max.)</label><input class="form-control" type="file" id="product-image" name="image" accept="image/jpeg,image/png,image/webp"></div>
            <div class="col-12 col-md-5 d-flex align-items-end"><div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" id="product-stock" name="in_stock" checked><label class="form-check-label" for="product-stock">Disponible à la vente</label></div></div>
            <div class="col-12"><button class="btn btn-success" type="submit">Ajouter le produit</button></div>
          </form>
        </div>
      </div>
      <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 mb-0">Mes produits</h2><span class="badge text-bg-light"><?= count($products) ?> produit<?= count($products) === 1 ? '' : 's' ?></span></div>
      <?php if (!$products): ?><div class="empty-state text-center p-5"><i class="bi bi-box-seam fs-1 text-success"></i><p class="mb-0 mt-2">Ajoutez votre premier produit pour commencer.</p></div><?php endif; ?>
      <div class="d-grid gap-3">
        <?php foreach ($products as $product): ?>
          <article class="card border-0 shadow-sm"><div class="card-body p-3 p-md-4">
            <form method="post" enctype="multipart/form-data" class="row g-3 align-items-start">
              <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="save_product"><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
              <div class="col-4 col-md-3"><?php if ($product['image_url']): ?><img src="<?= h($product['image_url']) ?>" class="product-thumb" alt="<?= h($product['name']) ?>"><?php else: ?><div class="product-thumb placeholder-thumb"><i class="bi bi-image"></i></div><?php endif; ?></div>
              <div class="col-8 col-md-9"><div class="row g-2">
                <div class="col-12 col-md-6"><label class="form-label small" for="name-<?= (int) $product['id'] ?>">Nom</label><input class="form-control form-control-sm" id="name-<?= (int) $product['id'] ?>" name="name" maxlength="160" required value="<?= h($product['name']) ?>"></div>
                <div class="col-6 col-md-3"><label class="form-label small" for="price-<?= (int) $product['id'] ?>">Prix</label><input class="form-control form-control-sm" id="price-<?= (int) $product['id'] ?>" name="price" type="number" min="0" step="0.01" required value="<?= h($product['price']) ?>"></div>
                <div class="col-6 col-md-3"><label class="form-label small" for="category-<?= (int) $product['id'] ?>">Catégorie</label><input class="form-control form-control-sm" id="category-<?= (int) $product['id'] ?>" name="category" maxlength="100" required value="<?= h($product['category']) ?>"></div>
                <div class="col-12"><label class="form-label small" for="description-<?= (int) $product['id'] ?>">Description</label><textarea class="form-control form-control-sm" id="description-<?= (int) $product['id'] ?>" name="description" rows="2" maxlength="3000"><?= h($product['description']) ?></textarea></div>
                <div class="col-12"><label class="form-label small" for="image-<?= (int) $product['id'] ?>">Remplacer l’image (facultatif)</label><input class="form-control form-control-sm" id="image-<?= (int) $product['id'] ?>" type="file" name="image" accept="image/jpeg,image/png,image/webp"></div>
                <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
                  <div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="stock-<?= (int) $product['id'] ?>" name="in_stock" <?= $product['in_stock'] ? 'checked' : '' ?>><label class="form-check-label small" for="stock-<?= (int) $product['id'] ?>">Disponible</label></div>
                  <button class="btn btn-sm btn-outline-success" type="submit">Enregistrer</button>
                </div>
              </div></div>
            </form>
            <form method="post" class="text-end mt-2" data-confirm="Supprimer ce produit ?">
              <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="delete_product"><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
              <button class="btn btn-sm btn-link text-danger text-decoration-none" type="submit"><i class="bi bi-trash me-1"></i>Supprimer</button>
            </form>
          </div></article>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" referrerpolicy="no-referrer"></script>
<script src="/assets/js/qr.js" defer></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
