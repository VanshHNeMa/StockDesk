<?php
$user = current_user();
$isLoggedIn = $user !== null;
$nav = [
    ['dashboard', 'Overview', 'bi-grid-1x2', true],
    ['products', 'Products', 'bi-box-seam', true],
    ['categories', 'Categories', 'bi-tags', false],
    ['suppliers', 'Suppliers', 'bi-truck', false],
    ['customers', 'Customers', 'bi-people', false],
    ['inventory', 'Inventory', 'bi-clipboard-data', true],
    ['purchases', 'Purchases', 'bi-arrow-down-circle', false],
    ['sales', 'Sales', 'bi-arrow-up-circle', false],
    ['transactions', 'Stock history', 'bi-clock-history', false],
    ['reports', 'Reports', 'bi-bar-chart-line', false],
    ['users', 'Users', 'bi-person-gear', false],
];
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e(ucfirst($page)) ?> · StockDesk</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="assets/app.css" rel="stylesheet">
</head>
<body>
  <div class="app-shell">
    <aside class="sidebar" id="app-sidebar" aria-label="Main navigation">
      <a class="brand" href="index.php">
        <span class="brand-mark"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
        <span>StockDesk<small>INVENTORY CONTROL</small></span>
      </a>
      <div class="nav-label">WORKSPACE</div>
      <nav>
        <?php foreach ($nav as [$key, $label, $icon, $isPublic]):
          if (!$isLoggedIn && !$isPublic) continue;
          if ($isLoggedIn && in_array($key, ['categories', 'suppliers', 'reports', 'users'], true) && !is_admin()) continue;
        ?>
          <a class="nav-link <?= $page === $key ? 'active' : '' ?>" href="index.php?page=<?= $key ?>" title="<?= e($label) ?>">
            <i class="bi <?= $icon ?> nav-icon" aria-hidden="true"></i>
            <span class="nav-text"><?= e($label) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>
      <div class="sidebar-bottom">
        <?php if ($isLoggedIn): ?>
          <div class="user-badge">
            <div class="avatar"><?= e(strtoupper(substr($user['full_name'], 0, 1))) ?></div>
            <div>
              <b><?= e($user['full_name']) ?></b>
              <small><?= e(ucfirst($user['role'])) ?></small>
            </div>
          </div>
          <form method="post" action="logout.php">
            <?= csrf_field() ?>
            <button class="signout" type="submit"><i class="bi bi-box-arrow-right me-1"></i>Sign out</button>
          </form>
        <?php else: ?>
          <div class="guest-note">
            <span class="live-dot" aria-hidden="true"></span>
            <span>Guest preview mode</span>
          </div>
        <?php endif; ?>
      </div>
    </aside>

    <main class="main-area">
      <header class="topbar">
        <div class="topbar-title">
          <button class="icon-btn mobile-nav-btn" id="mobile-nav-toggle" type="button" aria-label="Toggle navigation">
            <i class="bi bi-list" aria-hidden="true"></i>
          </button>
          <div>
            <div class="eyebrow">STOCK MANAGEMENT</div>
            <h1><?= e(str_replace('-', ' ', ucfirst($page))) ?></h1>
          </div>
        </div>

        <button class="cmd-trigger" id="cmd-open-btn" type="button" aria-label="Global search (Ctrl + K)">
          <i class="bi bi-search" aria-hidden="true"></i>
          <span>Search products, orders, SKUs...</span>
          <kbd>Ctrl K</kbd>
        </button>

        <div class="top-meta">
          <?php if ($isLoggedIn): ?>
            <div class="dropdown">
              <button class="btn btn-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-plus-lg me-1"></i>Quick create
              </button>
              <ul class="dropdown-menu dropdown-menu-end quick-menu">
                <li><a class="dropdown-item" href="index.php?page=sales"><i class="bi bi-arrow-up-circle"></i> New Sale</a></li>
                <li><a class="dropdown-item" href="index.php?page=purchases"><i class="bi bi-arrow-down-circle"></i> New Purchase Order</a></li>
                <li><a class="dropdown-item" href="index.php?page=customers"><i class="bi bi-person-plus"></i> New Customer</a></li>
                <?php if (is_admin()): ?>
                  <li><hr class="dropdown-divider"></li>
                  <li><a class="dropdown-item" href="index.php?page=products"><i class="bi bi-box-seam"></i> New Product</a></li>
                  <li><a class="dropdown-item" href="index.php?page=suppliers"><i class="bi bi-truck"></i> New Supplier</a></li>
                  <li><a class="dropdown-item" href="index.php?page=categories"><i class="bi bi-tags"></i> New Category</a></li>
                  <li><a class="dropdown-item" href="index.php?page=inventory"><i class="bi bi-sliders"></i> Stock Adjustment</a></li>
                <?php endif; ?>
              </ul>
            </div>
          <?php endif; ?>

          <div class="notif-wrap">
            <button class="icon-btn" id="notif-toggle" type="button" aria-label="Notifications" aria-expanded="false">
              <i class="bi bi-bell" aria-hidden="true"></i>
              <?php if ($notifications['total'] > 0): ?>
                <span class="notif-badge"><?= $notifications['total'] ?></span>
              <?php endif; ?>
            </button>
            <div class="notif-panel d-none" id="notif-panel" role="region" aria-label="Notification center">
              <div class="notif-header">
                <strong>Notifications</strong>
                <span class="muted small"><?= $notifications['total'] ?> active alerts</span>
              </div>
              <div class="notif-body">
                <?php if ($notifications['low']): ?>
                  <div class="notif-section">Low Stock Alerts</div>
                  <?php foreach ($notifications['low'] as $n): ?>
                    <a class="notif-item" href="index.php?page=inventory" data-product-id="<?= (int)$n['product_id'] ?>">
                      <i class="bi bi-exclamation-triangle text-warning"></i>
                      <div><b><?= e($n['product_name']) ?></b><small><?= (int)$n['quantity'] ?> left (min <?= (int)$n['minimum_stock'] ?>)</small></div>
                    </a>
                  <?php endforeach; ?>
                <?php endif; ?>

                <?php if ($notifications['purchases']): ?>
                  <div class="notif-section">Pending Purchases</div>
                  <?php foreach ($notifications['purchases'] as $n): ?>
                    <a class="notif-item" href="index.php?page=purchase-<?= (int)$n['purchase_id'] ?>">
                      <i class="bi bi-arrow-down-circle text-primary"></i>
                      <div><b>PO #<?= (int)$n['purchase_id'] ?> · <?= e($n['supplier_name']) ?></b><small>Draft waiting receipt</small></div>
                    </a>
                  <?php endforeach; ?>
                <?php endif; ?>

                <?php if ($notifications['sales']): ?>
                  <div class="notif-section">Pending Deliveries</div>
                  <?php foreach ($notifications['sales'] as $n): ?>
                    <a class="notif-item" href="index.php?page=sale-<?= (int)$n['sale_id'] ?>">
                      <i class="bi bi-arrow-up-circle text-success"></i>
                      <div><b>Sale #<?= (int)$n['sale_id'] ?> · <?= e($n['customer_name']) ?></b><small>Draft awaiting completion</small></div>
                    </a>
                  <?php endforeach; ?>
                <?php endif; ?>

                <?php if ($notifications['adjustments']): ?>
                  <div class="notif-section">Recent Stock Adjustments</div>
                  <?php foreach ($notifications['adjustments'] as $n): ?>
                    <a class="notif-item" href="index.php?page=transactions">
                      <i class="bi bi-sliders text-muted"></i>
                      <div><b><?= e($n['product_name']) ?></b><small><?= $n['transaction_type'] === 'adjustment_in' ? '+' : '−' ?><?= (int)$n['quantity'] ?> · <?= e(date('d M, H:i', strtotime($n['transaction_date']))) ?></small></div>
                    </a>
                  <?php endforeach; ?>
                <?php endif; ?>

                <?php if (!$notifications['low'] && !$notifications['purchases'] && !$notifications['sales'] && !$notifications['adjustments']): ?>
                  <div class="empty-state py-4">All caught up! No active alerts.</div>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <button class="icon-btn" id="theme-toggle" type="button" aria-label="Toggle color theme" title="Switch light/dark theme">
            <i class="bi bi-moon-stars" aria-hidden="true"></i>
          </button>

          <?php if (!$isLoggedIn): ?>
            <a class="btn btn-light btn-sm" href="login.php">Sign in</a>
            <a class="btn btn-primary btn-sm" href="register.php">Sign up</a>
          <?php endif; ?>
        </div>
      </header>

      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
          <?= e($flash['message']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endif; ?>

      <?php require __DIR__ . '/page.php'; ?>

      <footer class="footer">
        StockDesk · DBMS Inventory System
        <span>All stock changes are recorded in the movement ledger.</span>
      </footer>
    </main>
  </div>

  <!-- Global Command Palette (Ctrl + K) -->
  <div class="cmd-backdrop d-none" id="cmd-backdrop" role="dialog" aria-modal="true" aria-label="Global search">
    <div class="cmd-modal">
      <div class="cmd-input-row">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="text" id="cmd-input" placeholder="Search products, SKUs, customers, suppliers, orders, transactions..." autocomplete="off">
        <button class="btn btn-light btn-sm" id="cmd-close-btn" type="button">Esc</button>
      </div>
      <div class="cmd-results" id="cmd-results">
        <div class="cmd-hint">Type to search across your entire inventory workspace...</div>
      </div>
    </div>
  </div>

  <!-- Product Detail Slide-Over Drawer -->
  <div class="drawer-backdrop d-none" id="drawer-backdrop"></div>
  <aside class="product-drawer" id="product-drawer" aria-label="Product details" aria-hidden="true">
    <div class="drawer-header">
      <div>
        <span class="eyebrow" id="drawer-sku">SKU</span>
        <h3 id="drawer-title">Product Details</h3>
      </div>
      <button class="icon-btn" id="drawer-close" type="button" aria-label="Close drawer"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="drawer-body" id="drawer-body">
      <div class="empty-state">Select a product to inspect details.</div>
    </div>
  </aside>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="assets/app.js"></script>
</body>
</html>
