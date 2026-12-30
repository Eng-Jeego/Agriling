<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_parts.php';
$user = require_login(['admin']);
$layout = 'dashboard';
$title = 'Admin dashboard';
require BASE_PATH . '/includes/header.php';

$search = query_str('search');

// KPI Metrics
$totalUsers = fetch_count('SELECT COUNT(*) FROM users');
$activeUsers = fetch_count("SELECT COUNT(*) FROM users WHERE status = 'active'");
$farmerCount = fetch_count("SELECT COUNT(*) FROM users WHERE user_type = 'farmer'");

$totalProducts = fetch_count('SELECT COUNT(*) FROM products');
$availableProducts = fetch_count("SELECT COUNT(*) FROM products WHERE status = 'available'");

$totalOrders = fetch_count('SELECT COUNT(*) FROM orders');
$orderRevenue = (float) (fetch_one("SELECT COALESCE(SUM(total), 0) AS s FROM orders WHERE status <> 'cancelled'")['s'] ?? 0);
$pendingRequests = fetch_count("SELECT COUNT(*) FROM buyer_requests WHERE status = 'pending'");

$activeMarkets = fetch_count("SELECT COUNT(*) FROM markets WHERE status = 'active'");
$priceRecords = fetch_count('SELECT COUNT(*) FROM market_prices');

// Chart 1: Users by Role
$byRole = fetch_all('SELECT user_type, COUNT(*) AS n FROM users GROUP BY user_type ORDER BY n DESC');
$roleLabels = array_map(fn($r) => ucfirst($r['user_type']), $byRole);
$roleCounts = array_map(fn($r) => (int) $r['n'], $byRole);

// Chart 2: Products by Category
$byCat = fetch_all(
    "SELECT cat.name AS category, COUNT(p.id) AS prod_count, COALESCE(SUM(p.quantity), 0) AS total_qty
     FROM categories cat
     LEFT JOIN commodities c ON c.category_id = cat.id
     LEFT JOIN products p ON p.commodity_id = c.id
     GROUP BY cat.id, cat.name
     ORDER BY prod_count DESC, cat.name ASC"
);
$catLabels = array_map(fn($r) => $r['category'], $byCat);
$catCounts = array_map(fn($r) => (int) $r['prod_count'], $byCat);

// Chart 3: Average Market Price by Commodity (latest KG prices)
$avgPrices = fetch_all(
    "SELECT c.name AS crop, ROUND(AVG(mp.price), 2) AS avg_price
     FROM market_prices mp
     JOIN commodities c ON c.id = mp.commodity_id
     WHERE mp.unit = 'KG'
     GROUP BY c.id, c.name
     ORDER BY avg_price DESC
     LIMIT 8"
);
$priceLabels = array_map(fn($r) => $r['crop'], $avgPrices);
$priceValues = array_map(fn($r) => (float) $r['avg_price'], $avgPrices);

// Chart 4: Orders & Requests Pipeline
$orderStatuses = ['pending', 'confirmed', 'processing', 'completed', 'cancelled'];
$orderStatusMap = array_fill_keys($orderStatuses, 0);
foreach (fetch_all('SELECT status, COUNT(*) AS n FROM orders GROUP BY status') as $row) {
    if (isset($orderStatusMap[$row['status']])) {
        $orderStatusMap[$row['status']] = (int) $row['n'];
    }
}
$reqStatuses = ['pending', 'accepted', 'rejected', 'cancelled'];
$reqStatusMap = array_fill_keys($reqStatuses, 0);
foreach (fetch_all('SELECT status, COUNT(*) AS n FROM buyer_requests GROUP BY status') as $row) {
    if (isset($reqStatusMap[$row['status']])) {
        $reqStatusMap[$row['status']] = (int) $row['n'];
    }
}
?>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="kpi-card">
      <div>
        <div class="kpi-label">Total Users</div>
        <div class="kpi-value"><?= (int) $totalUsers ?></div>
        <div class="kpi-sub"><?= (int) $activeUsers ?> active · <?= (int) $farmerCount ?> farmers</div>
      </div>
      <div class="kpi-icon"><i class="bi bi-people-fill"></i></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="kpi-card">
      <div>
        <div class="kpi-label">Harvest Products</div>
        <div class="kpi-value"><?= (int) $totalProducts ?></div>
        <div class="kpi-sub"><?= (int) $availableProducts ?> available now</div>
      </div>
      <div class="kpi-icon"><i class="bi bi-box-seam-fill"></i></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="kpi-card">
      <div>
        <div class="kpi-label">Order Revenue</div>
        <div class="kpi-value"><?= e(money($orderRevenue)) ?></div>
        <div class="kpi-sub"><?= (int) $totalOrders ?> orders · <?= (int) $pendingRequests ?> pending reqs</div>
      </div>
      <div class="kpi-icon"><i class="bi bi-currency-dollar"></i></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="kpi-card">
      <div>
        <div class="kpi-label">Active Markets</div>
        <div class="kpi-value"><?= (int) $activeMarkets ?></div>
        <div class="kpi-sub"><?= (int) $priceRecords ?> price records</div>
      </div>
      <div class="kpi-icon"><i class="bi bi-shop"></i></div>
    </div>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-5">
    <div class="panel h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 mb-0">Users by Role</h2>
        <span class="badge bg-success-subtle text-success"><?= (int) $totalUsers ?> total</span>
      </div>
      <div class="chart-wrap">
        <canvas id="usersRoleChart"></canvas>
      </div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="panel h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 mb-0">Products by Category</h2>
        <span class="badge bg-success-subtle text-success"><?= (int) $totalProducts ?> listings</span>
      </div>
      <div class="chart-wrap">
        <canvas id="productsCategoryChart"></canvas>
      </div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="panel h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 mb-0">Average Market Price ($ / kg)</h2>
        <span class="small text-muted">Across active markets</span>
      </div>
      <div class="chart-wrap">
        <canvas id="avgPriceChart"></canvas>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="panel h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 mb-0">Orders &amp; Requests Status</h2>
        <span class="small text-muted">Fulfillment overview</span>
      </div>
      <div class="chart-wrap">
        <canvas id="pipelineChart"></canvas>
      </div>
    </div>
  </div>
</div>

<form method="get" class="d-flex gap-2 mb-3">
  <input class="form-control" name="search" value="<?= e($search) ?>" placeholder="Search users...">
  <button class="btn btn-leaf">Search</button>
</form>

<div class="row g-4">
  <div class="col-lg-7">
    <?php
    show_table('Users', fetch_all(
        "SELECT id AS ID, CONCAT(first_name,' ',last_name) AS Name, username AS Username, user_type AS Role, status AS Status
         FROM users WHERE CONCAT(first_name,' ',last_name,' ',username) LIKE ? ORDER BY id DESC LIMIT 20",
        ['%' . $search . '%']
    ));
    ?>
  </div>
  <div class="col-lg-5">
    <?php
    show_table('Recent activity', fetch_all(
        "SELECT COALESCE(u.username,'-') AS User, a.action AS Action, a.created_at AS Time
         FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 10"
    ));
    ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  if (typeof Chart === 'undefined') return;

  var palette = ['#1b7a46', '#2da463', '#52b788', '#d97706', '#0284c7', '#64748b'];

  new Chart(document.getElementById('usersRoleChart'), {
    type: 'doughnut',
    data: {
      labels: <?= json_encode($roleLabels) ?>,
      datasets: [{
        data: <?= json_encode($roleCounts) ?>,
        backgroundColor: palette,
        borderWidth: 2,
        borderColor: '#ffffff'
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '64%',
      plugins: {
        legend: { position: 'bottom', labels: { boxWidth: 12, padding: 14 } }
      }
    }
  });

  new Chart(document.getElementById('productsCategoryChart'), {
    type: 'bar',
    data: {
      labels: <?= json_encode($catLabels) ?>,
      datasets: [{
        label: 'Products',
        data: <?= json_encode($catCounts) ?>,
        backgroundColor: '#2da463',
        borderRadius: 8,
        maxBarThickness: 44
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(0,0,0,0.05)' } },
        x: { grid: { display: false } }
      }
    }
  });

  new Chart(document.getElementById('avgPriceChart'), {
    type: 'bar',
    data: {
      labels: <?= json_encode($priceLabels) ?>,
      datasets: [{
        label: 'Avg Price ($/kg)',
        data: <?= json_encode($priceValues) ?>,
        backgroundColor: '#1b7a46',
        borderRadius: 8,
        maxBarThickness: 28
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        x: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } },
        y: { grid: { display: false } }
      }
    }
  });

  new Chart(document.getElementById('pipelineChart'), {
    type: 'bar',
    data: {
      labels: ['Pending', 'Confirmed / Accepted', 'Processing', 'Completed', 'Cancelled'],
      datasets: [
        {
          label: 'Orders',
          data: [
            <?= (int) $orderStatusMap['pending'] ?>,
            <?= (int) $orderStatusMap['confirmed'] ?>,
            <?= (int) $orderStatusMap['processing'] ?>,
            <?= (int) $orderStatusMap['completed'] ?>,
            <?= (int) $orderStatusMap['cancelled'] ?>
          ],
          backgroundColor: '#1b7a46',
          borderRadius: 6
        },
        {
          label: 'Buyer Requests',
          data: [
            <?= (int) $reqStatusMap['pending'] ?>,
            <?= (int) $reqStatusMap['accepted'] ?>,
            0,
            0,
            <?= (int) ($reqStatusMap['rejected'] + $reqStatusMap['cancelled']) ?>
          ],
          backgroundColor: '#d97706',
          borderRadius: 6
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } },
      scales: {
        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(0,0,0,0.05)' } },
        x: { grid: { display: false } }
      }
    }
  });
});
</script>
<?php require BASE_PATH . '/includes/footer.php'; ?>
