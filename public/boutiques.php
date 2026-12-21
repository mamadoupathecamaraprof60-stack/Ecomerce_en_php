<?php
require_once __DIR__ . '/../includes/app.php';
$query = trim((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));
$sql = 'SELECT s.*, COUNT(p.id) AS product_count FROM shops s
        LEFT JOIN products p ON p.shop_id = s.id AND p.in_stock = 1
        WHERE s.is_public = 1';
$params = [];
if ($query !== '') {
    $sql .= ' AND (s.name LIKE :name OR s.city LIKE :city OR s.description LIKE :description)';
    $like = '%' . $query . '%';
    $params += ['name' => $like, 'city' => $like, 'description' => $like];
}
if ($category !== '') {
    $sql .= ' AND s.category = :category';
    $params['category'] = $category;
}
$sql .= ' GROUP BY s.id ORDER BY s.is_verified DESC, s.name ASC';
$statement = db()->prepare($sql);
$statement->execute($params);
$shops = $statement->fetchAll();
$categories = db()->query('SELECT DISTINCT category FROM shops WHERE is_public = 1 ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);
$pageTitle = 'Annuaire des boutiques';
require __DIR__ . '/../includes/header.php';
?>
<section class="container py-3 py-md-5">
  <div class="hero-panel p-4 p-md-5 mb-4 mb-md-5">
    <div class="row align-items-center g-4">
      <div class="col-lg-7"><p class="eyebrow text-success mb-2">LE COMMERCE LOCAL, EN UN MESSAGE</p><h1 class="display-6 fw-bold mb-3">Les bonnes boutiques, près de vous.</h1><p class="lead text-secondary mb-0">Découvrez des vendeurs locaux et commandez en direct sur WhatsApp.</p></div>
      <div class="col-lg-5"><form method="get" action="/boutiques.php" class="search-panel p-3 bg-white rounded-4 shadow-sm">
        <label class="form-label fw-semibold" for="q">Que recherchez-vous ?</label>
        <div class="input-group mb-2"><span class="input-group-text bg-white"><i class="bi bi-search"></i></span><input class="form-control border-start-0" id="q" name="q" placeholder="Nom, ville, produit…" value="<?= h($query) ?>"></div>
        <select class="form-select mb-3" name="category" aria-label="Filtrer par catégorie"><option value="">Toutes les catégories</option><?php foreach ($categories as $item): ?><option value="<?= h($item) ?>" <?= $category === $item ? 'selected' : '' ?>><?= h($item) ?></option><?php endforeach; ?></select>
        <button class="btn btn-success w-100" type="submit">Rechercher</button>
      </form></div>
    </div>
  </div>
  <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h4 mb-0">Boutiques à découvrir</h2><span class="text-secondary small"><?= count($shops) ?> résultat<?= count($shops) === 1 ? '' : 's' ?></span></div>
  <?php if (!$shops): ?><div class="empty-state text-center p-5"><i class="bi bi-search fs-1 text-success"></i><h3 class="h5 mt-3">Aucune boutique trouvée</h3><p class="text-secondary mb-0">Essayez d’autres mots-clés ou retirez le filtre.</p></div><?php else: ?>
    <div class="row g-3 g-md-4">
      <?php foreach ($shops as $shop): ?>
        <?php $shopIsOpen = shop_is_open($shop); ?>
        <div class="col-12 col-sm-6 col-lg-4"><article class="card shop-card h-100 border-0 shadow-sm">
          <a class="shop-cover" href="/boutique.php?slug=<?= h($shop['slug']) ?>" style="<?= $shop['banner_url'] ? 'background-image:url(&quot;' . h($shop['banner_url']) . '&quot;)' : '' ?>" aria-label="Découvrir <?= h($shop['name']) ?>"></a>
          <div class="card-body pt-0"><div class="d-flex align-items-end gap-3 mb-3">
            <?php if ($shop['logo_url']): ?><img src="<?= h($shop['logo_url']) ?>" alt="" class="shop-avatar"><?php else: ?><span class="shop-avatar avatar-placeholder"><i class="bi bi-shop"></i></span><?php endif; ?>
            <div class="pb-1"><h3 class="h6 mb-1"><?= h($shop['name']) ?><?= $shop['is_verified'] ? ' <i class="bi bi-patch-check-fill text-primary" title="Boutique vérifiée"></i>' : '' ?></h3><span class="small text-secondary"><?= h($shop['city']) ?> · <?= h($shop['category']) ?></span></div>
          </div><p class="text-secondary small shop-description"><?= h($shop['description']) ?></p>
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-auto pt-2"><span class="small text-secondary"><i class="bi bi-box-seam me-1"></i><?= (int) $shop['product_count'] ?> produit<?= (int) $shop['product_count'] === 1 ? '' : 's' ?></span><div class="d-flex align-items-center gap-2"><span class="badge <?= $shopIsOpen ? 'text-bg-success' : 'text-bg-danger' ?>"><?= $shopIsOpen ? 'Ouvert' : 'Fermé' ?></span><a class="btn btn-sm btn-outline-success" href="/boutique.php?slug=<?= h($shop['slug']) ?>">Voir la boutique <i class="bi bi-arrow-right ms-1"></i></a></div></div>
          </div>
        </article></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
