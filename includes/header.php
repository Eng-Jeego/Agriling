<?php
require_once __DIR__ . '/auth.php';
$layout = $layout ?? 'public';
$pageTitle = $title ?? 'Home';
$user = $GLOBALS['auth_user'] ?? null;
if (!$user && !empty($_SESSION['user_id'])) {
    $user = fetch_one("SELECT * FROM users WHERE id = ? AND status = 'active'", [$_SESSION['user_id']]);
}
$flash = flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | AgriLink</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=Fraunces:opsz,wght@9..144,600;9..144,700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(asset('css/style.css')) ?>?v=<?= @filemtime(BASE_PATH . '/assets/css/style.css') ?: 1 ?>" rel="stylesheet">
</head>
<body class="layout-<?= e($layout) ?>">
<?php if ($layout === 'public'): ?>
<header class="site-header">
  <div class="container">
    <nav class="navbar navbar-expand-lg">
      <a class="navbar-brand logo" href="<?= e(url('index.php')) ?>">
        <span class="logo-mark">🌱</span>
        <span>AgriLink</span>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="mainNav">
        <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
          <li class="nav-item"><a class="nav-link" href="<?= e(url('index.php')) ?>">Home</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(url('products.php')) ?>">Products</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(url('market-prices.php')) ?>">Market Prices</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(url('compare.php')) ?>">Compare</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(url('index.php#how')) ?>">How it works</a></li>
          <?php if ($user): ?>
            <li class="nav-item"><a class="nav-link" href="<?= e(url('dashboard.php')) ?>">Dashboard</a></li>
            <li class="nav-item">
              <form method="post" action="<?= e(url('auth/logout.php')) ?>" class="d-inline">
                <?= csrf_field() ?>
                <button class="btn btn-ghost">Logout</button>
              </form>
            </li>
          <?php else: ?>
            <li class="nav-item"><a class="nav-link" href="<?= e(url('auth/login.php')) ?>">Login</a></li>
            <li class="nav-item"><a class="btn btn-leaf" href="<?= e(url('auth/register.php')) ?>">Sign up</a></li>
          <?php endif; ?>
        </ul>
      </div>
    </nav>
  </div>
</header>
<?php else:
  $initials = strtoupper(substr($user['first_name'] ?? 'U', 0, 1) . substr($user['last_name'] ?? '', 0, 1));
  $rawPic = $user['profile_picture'] ?? '';
  $avatarIcon = str_starts_with($rawPic, 'icon:') ? substr($rawPic, 5) : '';
  $avatarUrl = (!$avatarIcon && $rawPic !== '') ? upload_url('profiles', $rawPic) : '';
?>
<div class="dash-shell">
  <aside class="dash-sidebar" id="dashSidebar">
    <a class="logo d-flex align-items-center gap-2 mb-3" href="<?= e(url('index.php')) ?>">
      <span class="logo-mark">🌱</span> AgriLink
    </a>
    <p class="dash-user mb-3">
      <strong><?= e(trim(($user['first_name'] ?? 'User') . ' ' . ($user['last_name'] ?? ''))) ?></strong>
      <span><?= e(roles()[$user['user_type'] ?? ''] ?? '') ?></span>
    </p>
    <?php require BASE_PATH . '/includes/dash_nav.php'; ?>
    <div class="dash-sidebar-footer">
      <div class="d-flex align-items-center gap-2 min-width-0" style="min-width:0">
        <span class="dash-avatar">
          <?php if ($avatarUrl): ?><img src="<?= e($avatarUrl) ?>" alt=""><?php elseif ($avatarIcon): ?><i class="bi <?= e($avatarIcon) ?>"></i><?php else: ?><?= e($initials) ?><?php endif; ?>
        </span>
        <div class="text-truncate small">
          <div class="fw-semibold text-white text-truncate"><?= e($user['username'] ?? 'user') ?></div>
        </div>
      </div>
      <form method="post" action="<?= e(url('auth/logout.php')) ?>" class="m-0 flex-shrink-0">
        <?= csrf_field() ?>
        <button class="btn btn-sm btn-outline-light rounded-pill px-2 py-1" title="Logout">
          <i class="bi bi-box-arrow-right"></i> Logout
        </button>
      </form>
    </div>
  </aside>
  <div class="dash-main">
    <header class="dash-topbar">
      <button class="btn btn-ghost d-lg-none" type="button" id="sidebarToggle" aria-label="Menu">
        <i class="bi bi-list fs-4"></i>
      </button>
      <h1 class="h5 mb-0"><?= e($pageTitle) ?></h1>
      <div class="ms-auto d-flex align-items-center gap-2">
        <?php if (($user['user_type'] ?? '') === 'farmer'): ?>
          <a class="dash-profile-pill" href="<?= e(url('farmer/profile.php')) ?>" title="My profile">
        <?php elseif (($user['user_type'] ?? '') === 'admin'): ?>
          <a class="dash-profile-pill" href="<?= e(url('admin/profile.php')) ?>" title="My profile">
        <?php else: ?>
          <button type="button" class="dash-profile-pill" data-bs-toggle="modal" data-bs-target="#dashProfileModal" title="My profile">
        <?php endif; ?>
          <span class="dash-avatar" style="width:28px;height:28px;font-size:.75rem;">
            <?php if ($avatarUrl): ?><img src="<?= e($avatarUrl) ?>" alt=""><?php elseif ($avatarIcon): ?><i class="bi <?= e($avatarIcon) ?>"></i><?php else: ?><?= e($initials) ?><?php endif; ?>
          </span>
          <span class="d-none d-sm-inline">Profile</span>
        <?php if (in_array($user['user_type'] ?? '', ['farmer', 'admin'], true)): ?>
          </a>
        <?php else: ?>
          </button>
        <?php endif; ?>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('index.php')) ?>"><i class="bi bi-house"></i> Site</a>
        <form method="post" action="<?= e(url('auth/logout.php')) ?>" class="m-0">
          <?= csrf_field() ?>
          <button class="btn btn-outline-light btn-sm">Logout</button>
        </form>
      </div>
    </header>
    <?php if (($user['user_type'] ?? '') !== 'farmer'): ?>
    <div class="modal fade" id="dashProfileModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="modal-title h6 mb-0">Account profile</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body text-center">
            <div class="dash-avatar mx-auto mb-2" style="width:64px;height:64px;font-size:1.3rem;">
              <?php if ($avatarUrl): ?><img src="<?= e($avatarUrl) ?>" alt=""><?php else: ?><?= e($initials) ?><?php endif; ?>
            </div>
            <h3 class="h6 mb-0"><?= e(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))) ?></h3>
            <p class="small text-muted mb-3"><?= e(roles()[$user['user_type'] ?? ''] ?? '') ?> · @<?= e($user['username'] ?? '') ?></p>
            <div class="text-start small border-top pt-2">
              <div class="mb-1"><strong>Email:</strong> <?= e($user['email'] ?? '—') ?></div>
              <div><strong>Phone:</strong> <?= e($user['phone'] ?? '—') ?></div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>
    <div class="dash-content">
<?php endif; ?>

<?php if ($layout === 'public'): ?><main class="<?= e($mainClass ?? 'site-main') ?>"><?php endif; ?>

<?php if ($flash): ?>
  <div class="container <?= $layout === 'dashboard' ? 'px-0' : 'mt-3' ?>">
    <div class="alert alert-<?= e($flash['type'] === 'error' ? 'danger' : $flash['type']) ?> alert-dismissible fade show">
      <?= e($flash['message']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  </div>
<?php endif; ?>
