<?php
require_once __DIR__ . '/../includes/app.php';
$slug = trim((string) ($_GET['slug'] ?? ''));
$statement = db()->prepare('SELECT * FROM shops WHERE slug = :slug AND is_public = 1 LIMIT 1');
$statement->execute(['slug' => $slug]);
$shop = $statement->fetch();
if (!$shop) {
    http_response_code(404);
    $pageTitle = 'Boutique introuvable';
    require __DIR__ . '/../includes/header.php';
    echo '<section class="container py-5 text-center"><i class="bi bi-shop-window fs-1 text-secondary"></i><h1 class="h3 mt-3">Cette boutique est introuvable</h1><a href="/boutiques.php" class="btn btn-success mt-3">Voir les boutiques</a></section>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}
$statement = db()->prepare('SELECT * FROM products WHERE shop_id = :shop_id AND in_stock = 1 ORDER BY created_at DESC, id DESC');
$statement->execute(['shop_id' => $shop['id']]);
$products = $statement->fetchAll();
$phone = normalize_whatsapp_number((string) $shop['country_code'], (string) $shop['whatsapp_number']);
$storeData = [
    'slug' => $shop['slug'],
    'currency' => $shop['currency'],
    'phone' => $phone,
    'products' => array_map(static fn(array $product): array => [
        'id' => (int) $product['id'],
        'name' => $product['name'],
        'price' => (float) $product['price'],
    ], $products),
];
$pageTitle = $shop['name'];
require __DIR__ . '/../includes/header.php';
?>
<section class="container py-3 py-md-4" data-store-root>
  <div class="store-banner mb-4" style="<?= $shop['banner_url'] ? 'background-image:linear-gradient(90deg,rgba(0,0,0,.42),rgba(0,0,0,.05)),url(&quot;' . h($shop['banner_url']) . '&quot;)' : '' ?>">
    <div class="store-banner-content">
      <?php if ($shop['logo_url']): ?><img src="<?= h($shop['logo_url']) ?>" class="store-logo" alt="Logo de <?= h($shop['name']) ?>"><?php else: ?><span class="store-logo logo-placeholder"><i class="bi bi-shop"></i></span><?php endif; ?>
      <div class="text-white"><div class="small mb-1"><?= h($shop['city']) ?> · <?= h($shop['category']) ?><?= $shop['is_verified'] ? ' · Boutique vérifiée' : '' ?></div><h1 class="h2 fw-bold mb-1"><?= h($shop['name']) ?></h1><p class="mb-0 small"><?= h($shop['description']) ?></p></div>
    </div>
  </div>
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div><h2 class="h4 mb-1">Nos produits</h2><span class="text-secondary small"><?= count($products) ?> article<?= count($products) === 1 ? '' : 's' ?> disponible<?= count($products) === 1 ? '' : 's' ?></span></div>
    <button class="btn btn-success position-relative" type="button" data-bs-toggle="offcanvas" data-bs-target="#cartPanel" aria-controls="cartPanel"><i class="bi bi-bag me-2"></i>Mon panier <span class="badge text-bg-light ms-1" data-cart-count>0</span></button>
  </div>
  <?php if (!$products): ?><div class="empty-state text-center p-5"><i class="bi bi-basket fs-1 text-success"></i><p class="text-secondary mt-2 mb-0">Aucun produit disponible pour le moment.</p></div><?php else: ?>
    <div class="row g-3 g-md-4">
      <?php foreach ($products as $product): ?>
        <div class="col-6 col-md-4 col-lg-3"><article class="card product-card h-100 border-0 shadow-sm">
          <?php if ($product['image_url']): ?><img class="card-img-top product-image" src="<?= h($product['image_url']) ?>" alt="<?= h($product['name']) ?>" loading="lazy"><?php else: ?><div class="product-image placeholder-thumb"><i class="bi bi-image"></i></div><?php endif; ?>
          <div class="card-body d-flex flex-column p-3"><span class="small text-success mb-1"><?= h($product['category']) ?></span><h3 class="h6 product-title"><?= h($product['name']) ?></h3><p class="small text-secondary product-description"><?= h($product['description']) ?></p><div class="mt-auto"><div class="fw-bold mb-2"><?= h(format_price($product['price'], $shop['currency'])) ?></div><button class="btn btn-sm btn-outline-success w-100" type="button" data-add-product="<?= (int) $product['id'] ?>"><i class="bi bi-plus-lg me-1"></i>Ajouter au panier</button></div></div>
        </article></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<div class="offcanvas offcanvas-end" tabindex="-1" id="cartPanel" aria-labelledby="cartPanelLabel">
  <div class="offcanvas-header border-bottom"><div><h2 class="offcanvas-title h5" id="cartPanelLabel">Votre panier</h2><div class="small text-secondary"><?= h($shop['name']) ?></div></div><button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Fermer"></button></div>
  <div class="offcanvas-body d-flex flex-column"><div class="flex-grow-1" data-cart-items><p class="text-secondary text-center py-5">Votre panier est vide.</p></div><div class="border-top pt-3"><div class="d-flex justify-content-between fw-bold mb-3"><span>Total estimé</span><span data-cart-total>0 <?= h($shop['currency']) ?></span></div><button class="btn btn-success btn-lg w-100" type="button" data-checkout><i class="bi bi-whatsapp me-2"></i>Commander sur WhatsApp</button><p class="small text-secondary text-center mt-2 mb-0">La commande sera envoyée au vendeur pour confirmation.</p></div></div>
</div>
<script id="store-data" type="application/json"><?= json_encode($storeData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
