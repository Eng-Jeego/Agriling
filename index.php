<?php
$title = 'Home';
$layout = 'public';
$mainClass = 'site-main home-main';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/queries.php';

$products = getProducts($pdo, '', 0, 6, 'available');
$prices = array_slice(getLatestPrices($pdo), 0, 8);
$stats = [
    ['label' => 'Farmers', 'value' => fetch_count("SELECT COUNT(*) FROM users WHERE user_type = 'farmer' AND status = 'active'"), 'icon' => 'bi-people'],
    ['label' => 'Harvests', 'value' => fetch_count("SELECT COUNT(*) FROM products WHERE status IN ('available','upcoming')"), 'icon' => 'bi-basket2'],
    ['label' => 'Markets', 'value' => fetch_count("SELECT COUNT(*) FROM markets WHERE status = 'active'"), 'icon' => 'bi-shop'],
    ['label' => 'Price records', 'value' => fetch_count('SELECT COUNT(*) FROM market_prices'), 'icon' => 'bi-graph-up-arrow'],
];
$featuredCrops = [
    ['name' => 'Tomatoes', 'tag' => 'Vegetables', 'sub' => 'Fresh greenhouse & farm harvests', 'img' => upload_url('products', 'tomatoes.jpg'), 'q' => 'Tomato', 'btn' => 'Browse Tomatoes'],
    ['name' => 'Bananas', 'tag' => 'Fruits', 'sub' => 'Sweet Afgooye Cavendish bunches', 'img' => upload_url('products', 'bananas.jpg'), 'q' => 'Banana', 'btn' => 'Browse Bananas'],
    ['name' => 'Red Onions', 'tag' => 'Vegetables', 'sub' => 'Wholesale & retail dry sacks', 'img' => upload_url('products', 'onions.jpg'), 'q' => 'Onion', 'btn' => 'Browse Onions'],
    ['name' => 'Mangoes & Maize', 'tag' => 'Seasonal', 'sub' => 'Sweet mangoes & golden grains', 'img' => upload_url('products', 'mangoes.jpg'), 'q' => '', 'btn' => 'View All Produce'],
];
?>
<section class="hero" style="--hero-bg: url('<?= e(asset('images/hero-harvest.jpg')) ?>')">
  <div class="container position-relative">
    <div class="row align-items-center g-4 g-lg-5">
      <div class="col-lg-7">
        <p class="eyebrow text-white-50 mb-2">Jamhuriya · CA23s · AgriLink</p>
        <h1>Connecting farmers, markets &amp; consumers</h1>
        <p class="lead">A smarter way to grow, trade and shop. See harvests, compare daily market prices, and connect buyers with farmers — all from one place.</p>
        <form class="hero-search" action="<?= e(url('products.php')) ?>" method="get">
          <span class="hero-search-icon"><i class="bi bi-search"></i></span>
          <input type="search" name="search" class="form-control" placeholder="Search tomatoes, bananas, maize..." required>
          <button class="btn btn-leaf" type="submit">Search harvests</button>
        </form>
        <div class="hero-pills">
          <span><i class="bi bi-check2-circle me-1"></i>Daily prices</span>
          <span><i class="bi bi-check2-circle me-1"></i>Bulk requests</span>
          <span><i class="bi bi-check2-circle me-1"></i>Shopping calculator</span>
          <span><i class="bi bi-check2-circle me-1"></i>Live MySQL data</span>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="hero-visual">
          <img src="<?= e(asset('images/hero-harvest.jpg')) ?>" alt="Fresh farm harvest baskets">
          <div class="hero-visual-badge">
            <span class="dot"></span>
            <div>
              <strong>Direct from local farms</strong>
              <small>Verified harvests &amp; daily market rates</small>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="container stats-row">
  <div class="row g-3">
    <?php foreach ($stats as $s): ?>
      <div class="col-6 col-lg-3">
        <div class="stat-mini d-flex align-items-center gap-3">
          <div class="stat-mini-icon"><i class="bi <?= e($s['icon']) ?>"></i></div>
          <div>
            <strong><?= e($s['value']) ?></strong>
            <span><?= e($s['label']) ?></span>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="section pb-0">
  <div class="container">
    <div class="section-title d-flex justify-content-between align-items-end flex-wrap gap-2">
      <div>
        <p class="eyebrow mb-1">Featured Categories</p>
        <h2>Popular farm produce</h2>
        <p>Explore fresh vegetables, fruits, and grains across local markets.</p>
      </div>
      <a class="btn btn-outline-success rounded-pill" href="<?= e(url('products.php')) ?>">Explore all <i class="bi bi-arrow-right-short"></i></a>
    </div>
    <div class="row g-4">
      <?php foreach ($featuredCrops as $crop):
        $cropUrl = url('products.php' . ($crop['q'] ? '?search=' . urlencode($crop['q']) : ''));
      ?>
        <div class="col-sm-6 col-lg-3">
          <article class="produce-card">
            <a class="produce-card-media" href="<?= e($cropUrl) ?>">
              <img src="<?= e($crop['img']) ?>" alt="<?= e($crop['name']) ?>" loading="lazy">
              <span class="produce-tag"><?= e($crop['tag']) ?></span>
            </a>
            <div class="produce-card-body">
              <h3 class="h5 mb-1"><a href="<?= e($cropUrl) ?>"><?= e($crop['name']) ?></a></h3>
              <p class="text-muted small mb-3"><?= e($crop['sub']) ?></p>
              <a class="btn btn-produce mt-auto w-100" href="<?= e($cropUrl) ?>">
                <?= e($crop['btn']) ?> <i class="bi bi-arrow-right-short"></i>
              </a>
            </div>
          </article>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-title d-flex justify-content-between align-items-end flex-wrap gap-2">
      <div>
        <h2>Available harvests</h2>
        <p>Live listings published by farmers in AgriLink.</p>
      </div>
      <a class="btn btn-outline-success rounded-pill" href="<?= e(url('products.php')) ?>">All products</a>
    </div>
    <?php require __DIR__ . '/includes/product_cards.php'; ?>
  </div>
</section>

<section class="section pt-0">
  <div class="container">
    <div class="section-title">
      <h2>Latest market prices</h2>
      <p>Compare the same crop across markets. Prices come from MySQL, not placeholders.</p>
    </div>
    <?php require __DIR__ . '/includes/price_table.php'; ?>
    <a class="btn btn-leaf mt-3" href="<?= e(url('compare.php')) ?>">Open price comparison</a>
  </div>
</section>

<section class="section pt-0" id="how">
  <div class="container">
    <div class="section-title">
      <h2>How AgriLink works</h2>
    </div>
    <div class="row g-3">
      <?php
      $steps = [
          ['Farmers publish', 'Add harvest quantity, unit, price and availability so buyers can find real stock.', 'bi-basket3'],
          ['Markets update prices', 'Administrators record daily prices per market and unit (kg, ½ kg, ¼ kg, pcs).', 'bi-currency-dollar'],
          ['Buyers connect', 'Wholesalers and retailers send purchase requests. Farmers accept or reject them.', 'bi-truck'],
          ['Consumers plan', 'Shoppers build lists and calculate estimated costs from live market prices.', 'bi-calculator'],
      ];
      $n = 1;
      foreach ($steps as [$h, $p, $icon]): ?>
        <div class="col-md-6 col-xl-3">
          <div class="how-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <div class="how-num mb-0"><i class="bi <?= e($icon) ?>"></i></div>
              <span class="how-step">0<?= $n++ ?></span>
            </div>
            <h3 class="h5"><?= e($h) ?></h3>
            <p class="mb-0 text-muted"><?= e($p) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
