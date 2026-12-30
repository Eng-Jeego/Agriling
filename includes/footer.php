<?php $layout = $layout ?? 'public'; ?>
<?php if ($layout === 'public'): ?>
</main>
<footer class="site-footer">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-4">
        <div class="logo mb-2">🌱 AgriLink</div>
        <p class="mb-1">Connecting Farmers, Markets &amp; Consumers.</p>
        <p class="small opacity-75">A smarter way to grow, trade and shop.</p>
      </div>
      <div class="col-md-4">
        <h2 class="h6 text-uppercase">Explore</h2>
        <a href="<?= e(url('products.php')) ?>">Harvest products</a><br>
        <a href="<?= e(url('market-prices.php')) ?>">Daily market prices</a><br>
        <a href="<?= e(url('compare.php')) ?>">Price comparison</a>
      </div>
      <div class="col-md-4">
        <h2 class="h6 text-uppercase">Academic project</h2>
        <p class="small mb-0">Jamhuriya University of Science &amp; Technology<br>
        Faculty of Computer Science &amp; IT · CA23s<br>
        Web Application Development — PHP &amp; MySQL</p>
      </div>
    </div>
    <div class="footer-copy">&copy; <?= date('Y') ?> AgriLink. Built for academic evaluation. No online payments.</div>
  </div>
</footer>
<?php else: ?>
    </div>
  </div>
</div>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
