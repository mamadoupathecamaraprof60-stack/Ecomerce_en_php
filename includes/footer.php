</main>
<footer class="border-top bg-white py-4 mt-5">
  <div class="container d-flex flex-column flex-sm-row justify-content-between gap-2 text-secondary small">
    <span>© <?= date('Y') ?> Ecowatshap — Vendez simplement sur WhatsApp.</span>
    <div class="d-flex flex-wrap gap-3">
      <a href="/boutiques.php" class="link-secondary">Découvrir les boutiques</a>
      <a href="/concepteurs.php" class="link-secondary">Concepteurs</a>
    </div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="/assets/js/app.js?v=<?= (int) filemtime(__DIR__ . '/../public/assets/js/app.js') ?>" defer></script>
</body>
</html>
