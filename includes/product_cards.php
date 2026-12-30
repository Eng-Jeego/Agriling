<?php
$products = $products ?? [];
?>
<div class="row g-4">
<?php foreach ($products as $p):
  $imgUrl = product_image_url($p);
  $farmLabel = $p['farm_name'] ?? trim(($p['first_name'] ?? '') . ' ' . ($p['last_name'] ?? ''));
  $cardUnits = product_unit_prices((int) $p['id'], $p['unit'], (float) $p['price'], false);
?>
  <div class="col-sm-6 col-xl-4">
    <article class="product-card">
      <a class="product-media" href="<?= e(url('product.php?id=' . (int) $p['id'])) ?>">
        <?php if ($imgUrl): ?>
          <img src="<?= e($imgUrl) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
        <?php else: ?>
          <div class="product-fallback"><i class="bi bi-flower2"></i></div>
        <?php endif; ?>
        <span class="product-media-overlay"></span>
        <span class="badge-status <?= e($p['status']) ?>"><?= e(str_replace('_', ' ', $p['status'])) ?></span>
        <span class="badge-crop"><?= e($p['category'] ?? $p['crop'] ?? 'Harvest') ?></span>
      </a>
      <div class="product-body">
        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
          <h3 class="mb-0"><a href="<?= e(url('product.php?id=' . (int) $p['id'])) ?>"><?= e($p['name']) ?></a></h3>
          <?php if (count($cardUnits) > 1): ?>
            <span class="price-pill d-inline-flex align-items-center gap-1">
              <span class="js-card-price"><?= e(money((float) $p['price'])) ?></span>
              <small>/</small>
              <select class="price-unit-select js-card-unit" aria-label="Choose unit">
                <?php foreach ($cardUnits as $cu): ?>
                  <?php $cuQty = isset($cu['quantity']) ? $cu['quantity'] : $p['quantity']; ?>
                  <option value="<?= e($cu['code']) ?>"
                          data-price="<?= e(number_format((float) $cu['price'], 2, '.', '')) ?>"
                          data-qty="<?= e((string) $cuQty) ?>"
                          data-label="<?= e($cu['label']) ?>"
                          <?= $cu['code'] === $p['unit'] ? 'selected' : '' ?>>
                    <?= e($cu['label']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </span>
          <?php else: ?>
            <span class="price-pill"><?= e(money((float) $p['price'])) ?> <small>/ <?= e(unit_label($p['unit'])) ?></small></span>
          <?php endif; ?>
        </div>
        <div class="product-specs">
          <span><i class="bi bi-box-seam"></i> <span class="js-card-qty"><?= e($p['quantity']) ?> <?= e(unit_label($p['unit'])) ?></span></span>
          <span><i class="bi bi-calendar3"></i> <?= e($p['harvest_date']) ?></span>
        </div>
        <p class="meta mb-3">
          <i class="bi bi-geo-alt text-success"></i> <?= e($farmLabel ?: 'Local Farm') ?>
          <?php if (!empty($p['farm_location'])): ?> · <?= e($p['farm_location']) ?><?php endif; ?>
        </p>
        <a class="btn btn-leaf w-100 mt-auto" href="<?= e(url('product.php?id=' . (int) $p['id'])) ?>">
          View details <i class="bi bi-arrow-right-short"></i>
        </a>
      </div>
    </article>
  </div>
<?php endforeach; ?>
<?php if (!$products): ?>
  <div class="col-12"><div class="empty-state">No harvests match your search yet.</div></div>
<?php endif; ?>
</div>
<script>
if (!window.__agrilinkCardUnitsInit) {
  window.__agrilinkCardUnitsInit = true;
  document.addEventListener('change', function (e) {
    if (!e.target || !e.target.classList.contains('js-card-unit')) return;
    var sel = e.target;
    var opt = sel.options[sel.selectedIndex];
    var card = sel.closest('.product-card');
    if (!card || !opt) return;
    var priceEl = card.querySelector('.js-card-price');
    var qtyEl = card.querySelector('.js-card-qty');
    var price = parseFloat(opt.getAttribute('data-price'));
    var qty = opt.getAttribute('data-qty');
    var label = opt.getAttribute('data-label') || '';
    if (priceEl && !isNaN(price)) {
      priceEl.textContent = '$' + price.toFixed(2);
    }
    if (qtyEl && qty !== null && qty !== '') {
      qtyEl.textContent = qty + ' ' + label;
    }
  });
}
</script>
