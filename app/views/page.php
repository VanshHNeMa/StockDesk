<?php
$money = fn($v) => '₹' . number_format((float)$v, 2);
$openForm = fn($action, $return, $confirm = '') => '<form method="post" action="actions.php" class="stack-form"' . ($confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . csrf_field() . '<input type="hidden" name="action" value="' . e($action) . '"><input type="hidden" name="return_page" value="' . e($return) . '">';
$inlineForm = fn($action, $return, $confirm = '') => '<form method="post" action="actions.php" class="inline-form"' . ($confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . csrf_field() . '<input type="hidden" name="action" value="' . e($action) . '"><input type="hidden" name="return_page" value="' . e($return) . '">';
$closeForm = '</form>';
$badge = fn($s) => '<span class="status status-' . e($s) . '">' . e(ucfirst(str_replace('_', ' ', (string)$s))) . '</span>';
$empty = fn($label) => '<div class="empty-state">No ' . e($label) . ' yet.</div>';
$detailId = $data['id'] ?? null;
$user = current_user();
$isAdmin = is_admin();
$firstName = explode(' ', $user['full_name'])[0];
?>
<?php switch ($page):
case 'dashboard': ?>
  <section class="welcome-row">
    <div>
      <div class="eyebrow"><?= $isAdmin ? 'EXECUTIVE INVENTORY & FINANCIAL ANALYTICS' : 'STAFF SHIFT WORKSPACE' ?></div>
      <h2>Good <?= e(date('G') < 12 ? 'morning' : (date('G') < 17 ? 'afternoon' : 'evening')) ?>, <?= e($firstName) ?>.</h2>
      <p><?= $isAdmin ? 'Revenue, profit margins, procurement spend, and inventory health at a glance.' : 'Your daily sales activity, pending fulfillments, and live stock availability.' ?></p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <?php if ($isAdmin): ?>
        <a class="btn btn-light" href="index.php?page=products">＋ Add product</a>
        <a class="btn btn-light" href="index.php?page=reports">Reports</a>
      <?php endif; ?>
      <a class="btn btn-light" href="index.php?page=purchases">↓ New receipt</a>
      <a class="btn btn-primary" href="index.php?page=sales">↑ New sale</a>
    </div>
  </section>

  <!-- Odoo-style Operations Cards -->
  <section class="ops-grid" aria-label="Inventory operations">
    <article class="ops-card">
      <div class="ops-head">
        <div>
          <span class="eyebrow">RECEIPTS</span>
          <h3>Incoming Purchases</h3>
        </div>
        <i class="bi bi-arrow-down-circle ops-icon purchase" aria-hidden="true"></i>
      </div>
      <div class="ops-body">
        <a class="btn btn-primary btn-sm" href="index.php?page=purchases&status=draft"><?= number_format($data['ops']['draft_purchases']) ?> To Receive</a>
        <a class="ops-link" href="index.php?page=purchases">All purchases →</a>
      </div>
    </article>

    <article class="ops-card">
      <div class="ops-head">
        <div>
          <span class="eyebrow">DELIVERY ORDERS</span>
          <h3>Outgoing Sales</h3>
        </div>
        <i class="bi bi-arrow-up-circle ops-icon sale" aria-hidden="true"></i>
      </div>
      <div class="ops-body">
        <a class="btn btn-success btn-sm" href="index.php?page=sales&status=draft"><?= number_format($data['ops']['draft_sales']) ?> To Deliver</a>
        <a class="ops-link" href="index.php?page=sales">All sales →</a>
      </div>
    </article>

    <article class="ops-card">
      <div class="ops-head">
        <div>
          <span class="eyebrow">REPLENISHMENT</span>
          <h3>Low Stock Alerts</h3>
        </div>
        <i class="bi bi-exclamation-triangle ops-icon warn" aria-hidden="true"></i>
      </div>
      <div class="ops-body">
        <a class="btn btn-light btn-sm" href="index.php?page=inventory"><?= number_format($data['stats']['low']) ?> Needs Attention</a>
        <a class="ops-link" href="index.php?page=products&status=low">Filter products →</a>
      </div>
    </article>
  </section>

  <?php if ($isAdmin): ?>
    <?php
      $thisMo = $data['stats']['this_month_revenue'];
      $lastMo = $data['stats']['last_month_revenue'];
      $momText = $lastMo > 0
        ? sprintf('%+.1f%% vs last mo', (($thisMo - $lastMo) / $lastMo) * 100)
        : 'This mo: ' . $money($thisMo);
    ?>
    <!-- Admin Executive KPI Cards -->
    <section class="stat-grid" aria-label="Key metrics">
      <article class="stat-card">
        <div class="kpi-top"><span>Total revenue</span><i class="bi bi-currency-rupee kpi-icon orange" aria-hidden="true"></i></div>
        <strong><?= $money($data['stats']['total_revenue']) ?></strong>
        <small>Today: <?= $money($data['stats']['today']) ?> · <?= e($momText) ?></small>
      </article>
      <article class="stat-card">
        <div class="kpi-top"><span>Est. gross profit</span><i class="bi bi-graph-up-arrow kpi-icon teal" aria-hidden="true"></i></div>
        <strong><?= $money($data['stats']['gross_profit']) ?></strong>
        <small>Margin: <?= number_format($data['stats']['margin_pct'], 1) ?>% · AOV <?= $money($data['stats']['aov']) ?></small>
      </article>
      <article class="stat-card">
        <div class="kpi-top"><span>Inventory value</span><i class="bi bi-wallet2 kpi-icon blue" aria-hidden="true"></i></div>
        <strong><?= $money($data['stats']['value']) ?></strong>
        <small>Retail value: <?= $money($data['stats']['retail_value']) ?></small>
      </article>
      <article class="stat-card">
        <div class="kpi-top"><span>Purchase spend</span><i class="bi bi-bag-check kpi-icon slate" aria-hidden="true"></i></div>
        <strong><?= $money($data['stats']['total_spend']) ?></strong>
        <small><?= number_format($data['stats']['completed_orders']) ?> completed sales</small>
      </article>
      <article class="stat-card warning">
        <div class="kpi-top"><span>Active SKUs &amp; alerts</span><i class="bi bi-exclamation-triangle kpi-icon amber" aria-hidden="true"></i></div>
        <strong><?= number_format($data['stats']['products']) ?> <span class="muted fs-6 fw-normal">/ <?= number_format($data['stats']['low']) ?> low</span></strong>
        <small><?= number_format($data['stats']['units']) ?> units · <?= number_format($data['ops']['total_movements']) ?> movements</small>
      </article>
    </section>

    <!-- Admin Analytics Charts Row 1 -->
    <div class="charts-grid mb-3">
      <section class="panel mb-0">
        <div class="panel-heading">
          <div><h3>Revenue, Profit &amp; Spend</h3><p>Monthly sales revenue, gross profit, and purchase spend (6M).</p></div>
          <span class="sku-pill">6M</span>
        </div>
        <div class="chart-box"><canvas id="chart-cashflow" aria-label="Monthly revenue, profit, and purchase spend chart"></canvas></div>
      </section>

      <section class="panel mb-0">
        <div class="panel-heading">
          <div><h3>Daily Sales Trend</h3><p>Daily completed revenue &amp; order volume (last 14 days).</p></div>
          <span class="sku-pill">14D</span>
        </div>
        <div class="chart-box"><canvas id="chart-daily-sales" aria-label="14-day daily sales trend chart"></canvas></div>
      </section>
    </div>

    <!-- Admin Analytics Charts Row 2 -->
    <div class="charts-grid-3 mb-3">
      <section class="panel mb-0">
        <div class="panel-heading">
          <div><h3>Revenue by Category</h3><p>Share of completed sales revenue.</p></div>
        </div>
        <div class="chart-box chart-box-sm"><canvas id="chart-category-rev" aria-label="Revenue by category chart"></canvas></div>
      </section>

      <section class="panel mb-0">
        <div class="panel-heading">
          <div><h3>30-Day Stock Movements</h3><p>Units moved by transaction type.</p></div>
        </div>
        <?php if (!$data['movement_mix']): ?>
          <?= $empty('recent stock movements') ?>
        <?php else: ?>
          <div class="chart-box chart-box-sm"><canvas id="chart-movements" aria-label="Stock movement breakdown chart"></canvas></div>
        <?php endif; ?>
      </section>

      <section class="panel mb-0">
        <div class="panel-heading">
          <div><h3>Stock Health &amp; Categories</h3><p>Active SKU availability and units on hand.</p></div>
        </div>
        <?php
          $hHealthy = (int)($data['health']['healthy'] ?? 0);
          $hLow = (int)($data['health']['low'] ?? 0);
          $hOut = (int)($data['health']['out_of_stock'] ?? 0);
          $hTotal = max(1, $hHealthy + $hLow + $hOut);
        ?>
        <div class="health-bar mb-2" role="img" aria-label="Stock health distribution">
          <div class="health-seg healthy" style="width: <?= round(($hHealthy / $hTotal) * 100) ?>%"></div>
          <div class="health-seg low" style="width: <?= round(($hLow / $hTotal) * 100) ?>%"></div>
          <div class="health-seg out" style="width: <?= round(($hOut / $hTotal) * 100) ?>%"></div>
        </div>
        <div class="health-legend mb-3">
          <span><i class="dot healthy"></i>In Stock (<?= $hHealthy ?>)</span>
          <span><i class="dot low"></i>Low Stock (<?= $hLow ?>)</span>
          <span><i class="dot out"></i>Out of Stock (<?= $hOut ?>)</span>
        </div>
        <?php
          $maxUnits = max(1, ...array_map(fn($c) => (int)$c['units'], $data['categories_chart'] ?: [['units' => 1]]));
          if ($data['categories_chart']):
        ?>
          <div class="bar-chart">
            <?php foreach ($data['categories_chart'] as $c):
              $pct = round(((int)$c['units'] / $maxUnits) * 100);
            ?>
              <div class="bar-row">
                <div class="bar-meta"><span><?= e($c['category_name']) ?></span><strong><?= number_format((int)$c['units']) ?></strong></div>
                <div class="bar-track"><div class="bar-fill" style="width: <?= $pct ?>%"></div></div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </div>

    <!-- Top Products & Business Analysis -->
    <div class="content-grid mb-3">
      <section class="panel mb-0">
        <div class="panel-heading">
          <div><h3>Top Selling Products</h3><p>Ranked by completed revenue and estimated profit.</p></div>
          <a href="index.php?page=reports&report=top-products">Full report →</a>
        </div>
        <?php if (!$data['top_products']): ?>
          <?= $empty('completed product sales') ?>
        <?php else: ?>
          <div class="table-wrap">
            <table class="table">
              <thead><tr><th>Product</th><th>Units</th><th>Revenue</th><th>Est. Profit</th><th>Margin</th></tr></thead>
              <tbody>
                <?php foreach ($data['top_products'] as $tp):
                  $rev = (float)$tp['revenue'];
                  $prof = (float)$tp['profit'];
                  $mPct = $rev > 0 ? ($prof / $rev) * 100 : 0;
                ?>
                  <tr>
                    <td>
                      <a href="#" class="product-link fw-bold" data-product-id="<?= (int)$tp['product_id'] ?>"><?= e($tp['product_name']) ?></a>
                      <small><?= e($tp['sku']) ?></small>
                    </td>
                    <td><?= number_format((int)$tp['units_sold']) ?></td>
                    <td><b><?= $money($rev) ?></b></td>
                    <td class="<?= $prof >= 0 ? 'text-success' : 'text-danger' ?> fw-bold"><?= $money($prof) ?></td>
                    <td><span class="sku-pill"><?= number_format($mPct, 1) ?>%</span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>

      <section class="panel mb-0">
        <div class="panel-heading">
          <div><h3>Business Analysis</h3><p>Key commercial and inventory efficiency indicators.</p></div>
        </div>
        <div class="insight-list">
          <div class="insight-item">
            <span class="insight-icon orange"><i class="bi bi-trophy"></i></span>
            <div>
              <small>Top Customer</small>
              <?php if ($data['insights']['top_customer']): ?>
                <b><?= e($data['insights']['top_customer']['name']) ?></b>
                <small><?= number_format((int)$data['insights']['top_customer']['orders']) ?> orders · <?= $money($data['insights']['top_customer']['total']) ?></small>
              <?php else: ?>
                <b>No completed sales yet</b>
              <?php endif; ?>
            </div>
          </div>
          <div class="insight-item">
            <span class="insight-icon teal"><i class="bi bi-truck"></i></span>
            <div>
              <small>Top Supplier</small>
              <?php if ($data['insights']['top_supplier']): ?>
                <b><?= e($data['insights']['top_supplier']['name']) ?></b>
                <small><?= number_format((int)$data['insights']['top_supplier']['orders']) ?> POs · <?= $money($data['insights']['top_supplier']['total']) ?></small>
              <?php else: ?>
                <b>No received purchases yet</b>
              <?php endif; ?>
            </div>
          </div>
          <div class="insight-item">
            <span class="insight-icon amber"><i class="bi bi-hourglass-bottom"></i></span>
            <div>
              <small>Slow-Moving Stock (No Sales in 30d)</small>
              <b><?= number_format((int)$data['insights']['dead_stock']['sku_count']) ?> active SKUs</b>
              <small>Capital tied at cost: <?= $money($data['insights']['dead_stock']['tied_value']) ?></small>
            </div>
          </div>
          <div class="insight-item">
            <span class="insight-icon blue"><i class="bi bi-cash-coin"></i></span>
            <div>
              <small>Potential Unrealized Margin</small>
              <?php $unrealized = max(0, $data['stats']['retail_value'] - $data['stats']['value']); ?>
              <b><?= $money($unrealized) ?></b>
              <small>Retail <?= $money($data['stats']['retail_value']) ?> vs Cost <?= $money($data['stats']['value']) ?></small>
            </div>
          </div>
        </div>
      </section>
    </div>

    <script id="dashboard-charts-data" type="application/json"><?= json_encode([
      'role' => 'admin',
      'monthly_cashflow' => $data['monthly_cashflow'],
      'daily_sales' => $data['daily_sales'],
      'category_revenue' => $data['category_revenue'],
      'movement_mix' => $data['movement_mix'],
    ], JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <?php else: ?>
    <!-- Staff Specialized KPI Cards (personal today sales only; no company-wide revenue or cost valuation) -->
    <section class="stat-grid stat-grid-4" aria-label="Staff key metrics">
      <article class="stat-card">
        <div class="kpi-top"><span>My sales today</span><i class="bi bi-currency-rupee kpi-icon orange" aria-hidden="true"></i></div>
        <strong><?= $money($data['staff_stats']['my_today_revenue']) ?></strong>
        <small><?= number_format($data['staff_stats']['my_today_orders']) ?> orders · <?= number_format($data['staff_stats']['my_today_units']) ?> units today</small>
      </article>
      <article class="stat-card">
        <div class="kpi-top"><span>My completed sales</span><i class="bi bi-check2-circle kpi-icon teal" aria-hidden="true"></i></div>
        <strong><?= number_format($data['staff_stats']['my_completed_orders']) ?></strong>
        <small><?= number_format($data['staff_stats']['my_draft_sales']) ?> open drafts created by you</small>
      </article>
      <article class="stat-card">
        <div class="kpi-top"><span>Active products</span><i class="bi bi-box-seam kpi-icon blue" aria-hidden="true"></i></div>
        <strong><?= number_format($data['stats']['products']) ?></strong>
        <small><?= number_format($data['stats']['units']) ?> units on hand</small>
      </article>
      <article class="stat-card warning">
        <div class="kpi-top"><span>Low stock items</span><i class="bi bi-exclamation-triangle kpi-icon amber" aria-hidden="true"></i></div>
        <strong><?= number_format($data['stats']['low']) ?></strong>
        <small>At or below minimum threshold</small>
      </article>
    </section>

    <!-- Staff Charts Row -->
    <div class="charts-grid mb-3">
      <section class="panel mb-0">
        <div class="panel-heading">
          <div><h3>My Sales Activity (7 Days)</h3><p>Orders completed and units dispatched by you.</p></div>
          <span class="sku-pill">7D</span>
        </div>
        <div class="chart-box"><canvas id="chart-staff-activity" aria-label="Staff 7-day sales activity chart"></canvas></div>
      </section>

      <section class="panel mb-0">
        <div class="panel-heading">
          <div><h3>Stock Health &amp; Categories</h3><p>Active SKU availability and units by category.</p></div>
        </div>
        <?php
          $hHealthy = (int)($data['health']['healthy'] ?? 0);
          $hLow = (int)($data['health']['low'] ?? 0);
          $hOut = (int)($data['health']['out_of_stock'] ?? 0);
          $hTotal = max(1, $hHealthy + $hLow + $hOut);
        ?>
        <div class="health-bar mb-2" role="img" aria-label="Stock health distribution">
          <div class="health-seg healthy" style="width: <?= round(($hHealthy / $hTotal) * 100) ?>%"></div>
          <div class="health-seg low" style="width: <?= round(($hLow / $hTotal) * 100) ?>%"></div>
          <div class="health-seg out" style="width: <?= round(($hOut / $hTotal) * 100) ?>%"></div>
        </div>
        <div class="health-legend mb-3">
          <span><i class="dot healthy"></i>In Stock (<?= $hHealthy ?>)</span>
          <span><i class="dot low"></i>Low Stock (<?= $hLow ?>)</span>
          <span><i class="dot out"></i>Out of Stock (<?= $hOut ?>)</span>
        </div>
        <?php
          $maxUnits = max(1, ...array_map(fn($c) => (int)$c['units'], $data['categories_chart'] ?: [['units' => 1]]));
          if ($data['categories_chart']):
        ?>
          <div class="bar-chart">
            <?php foreach ($data['categories_chart'] as $c):
              $pct = round(((int)$c['units'] / $maxUnits) * 100);
            ?>
              <div class="bar-row">
                <div class="bar-meta"><span><?= e($c['category_name']) ?></span><strong><?= number_format((int)$c['units']) ?></strong></div>
                <div class="bar-track"><div class="bar-fill" style="width: <?= $pct ?>%"></div></div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </div>

    <?php if ($data['top_moving']): ?>
      <section class="panel mb-3">
        <div class="panel-heading">
          <div><h3>Fast-Moving Products (30 Days)</h3><p>High-demand SKUs by units dispatched — keep shelf stock ready.</p></div>
          <a href="index.php?page=inventory">Check inventory →</a>
        </div>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Product</th><th>SKU</th><th>Units Sold (30d)</th><th>On Hand</th></tr></thead>
            <tbody>
              <?php foreach ($data['top_moving'] as $tm): ?>
                <tr>
                  <td><a href="#" class="product-link fw-bold" data-product-id="<?= (int)$tm['product_id'] ?>"><?= e($tm['product_name']) ?></a></td>
                  <td><span class="sku-pill"><?= e($tm['sku']) ?></span></td>
                  <td><b><?= number_format((int)$tm['units_sold']) ?></b></td>
                  <td><?= number_format((int)$tm['on_hand']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php endif; ?>

    <script id="dashboard-charts-data" type="application/json"><?= json_encode([
      'role' => 'staff',
      'staff_daily' => $data['staff_daily'],
    ], JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <?php endif; ?>

  <div class="content-grid">
    <section class="panel">
      <div class="panel-heading">
        <div><h3>Needs attention</h3><p>Click any product to inspect stock &amp; history.</p></div>
        <a href="index.php?page=inventory">View inventory →</a>
      </div>
      <?php if (!$data['low']): ?>
        <?= $empty('low-stock products') ?>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Product</th><th>SKU</th><th>On hand</th><th>Minimum</th><th>Status</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($data['low'] as $r): ?>
                <tr>
                  <td>
                    <a href="#" class="product-link fw-bold" data-product-id="<?= (int)$r['product_id'] ?>"><?= e($r['product_name']) ?></a>
                    <small><?= e($r['category_name']) ?></small>
                  </td>
                  <td><span class="sku-pill"><?= e($r['sku']) ?></span></td>
                  <td class="text-danger fw-bold"><?= number_format((int)$r['quantity']) ?></td>
                  <td><?= number_format((int)$r['minimum_stock']) ?></td>
                  <td><?= $badge('low') ?></td>
                  <td><a class="btn btn-primary btn-sm" href="index.php?page=purchases">Reorder</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <section class="panel">
      <div class="panel-heading">
        <div><h3>Recent orders</h3><p>Latest purchases and sales.</p></div>
        <a href="index.php?page=purchases">All orders →</a>
      </div>
      <?php if (!$data['recent']): ?>
        <?= $empty('orders') ?>
      <?php else: ?>
        <div class="activity-list">
          <?php foreach ($data['recent'] as $r): ?>
            <div class="activity-row">
              <span class="activity-icon <?= strtolower($r['kind']) ?>"><?= $r['kind'] === 'Sale' ? '↑' : '↓' ?></span>
              <div class="activity-info">
                <b><a href="index.php?page=<?= strtolower($r['kind']) . '-' . (int)$r['id'] ?>"><?= $r['kind'] ?> #<?= number_format((int)$r['id']) ?></a></b>
                <small><?= e(date('d M, H:i', strtotime($r['happened']))) ?> · <?= e(ucfirst($r['status'])) ?></small>
              </div>
              <?php if ($isAdmin || $r['amount'] !== null): ?>
                <strong><?= $money($r['amount']) ?></strong>
              <?php else: ?>
                <span class="sku-pill"><?= number_format((int)($r['line_count'] ?? 0)) ?> items</span>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>

<?php break; case 'products': ?>
  <div class="<?= is_admin() ? 'split-grid' : '' ?>">
    <?php if (is_admin()): ?>
      <section class="panel">
        <div class="panel-heading">
          <div><h3><?= !empty($data['edit']) ? 'Edit product' : 'Add product' ?></h3><p>Manage master catalogue &amp; supplier pricing.</p></div>
        </div>
        <?php $edit = $data['edit'] ?? []; echo $openForm('save_product', 'products'); ?>
          <input type="hidden" name="product_id" value="<?= e($edit['product_id'] ?? '') ?>">
          <label>Product name<input class="form-control" name="product_name" required maxlength="150" value="<?= e($edit['product_name'] ?? '') ?>"></label>
          <div class="form-row">
            <label>SKU<input class="form-control" name="sku" required maxlength="50" value="<?= e($edit['sku'] ?? '') ?>"></label>
            <label>Category<select class="form-select" name="category_id" required><option value="">Choose category</option><?php foreach ($data['categories'] as $c): ?><option value="<?= $c['category_id'] ?>" <?= ($edit['category_id'] ?? '') == $c['category_id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option><?php endforeach; ?></select></label>
          </div>
          <div class="form-row">
            <label>Cost price (INR)<input class="form-control" name="purchase_price" type="number" min="0" step="0.01" required value="<?= e($edit['purchase_price'] ?? '0.00') ?>"></label>
            <label>Selling price (INR)<input class="form-control" name="selling_price" type="number" min="0" step="0.01" required value="<?= e($edit['selling_price'] ?? '0.00') ?>"></label>
          </div>
          <div class="form-row">
            <label>Minimum stock<input class="form-control" name="minimum_stock" type="number" min="0" required value="<?= e($edit['minimum_stock'] ?? 5) ?>"></label>
            <label>Link supplier (optional)<select class="form-select" name="supplier_id"><option value="0">No supplier mapping</option><?php foreach ($data['suppliers'] as $s): ?><option value="<?= $s['supplier_id'] ?>"><?= e($s['supplier_name']) ?></option><?php endforeach; ?></select></label>
          </div>
          <label>Supplier price<input class="form-control" name="supplier_price" type="number" min="0" step="0.01" value="<?= e($edit['purchase_price'] ?? '0.00') ?>"><small class="muted">Used if a supplier is selected.</small></label>
          <label>Description<textarea class="form-control" name="description" rows="2"><?= e($edit['description'] ?? '') ?></textarea></label>
          <div class="d-flex gap-2">
            <button class="btn btn-primary"><?= !empty($edit) ? 'Save changes' : 'Add product' ?></button>
            <?php if ($edit): ?><a class="btn btn-light" href="index.php?page=products">Cancel</a><?php endif; ?>
          </div>
        <?= $closeForm ?>

        <?php if (!empty($data['edit_suppliers'])): ?>
          <div class="mt-3 pt-3 border-top">
            <div class="eyebrow mb-2">LINKED SUPPLIERS</div>
            <div class="d-grid gap-2">
              <?php foreach ($data['edit_suppliers'] as $sp): ?>
                <div class="d-flex justify-content-between align-items-center small">
                  <span><?= e($sp['supplier_name']) ?> (<?= $money($sp['supplier_price']) ?>)</span>
                  <?= $inlineForm('unlink_supplier_product', 'products', 'Remove supplier mapping?') ?>
                    <input type="hidden" name="product_id" value="<?= $edit['product_id'] ?>">
                    <input type="hidden" name="supplier_id" value="<?= $sp['supplier_id'] ?>">
                    <button class="link-button text-danger" type="submit">Unlink</button>
                  <?= $closeForm ?>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <section class="panel panel-wide">
      <div class="panel-heading">
        <div><h3>Product catalogue</h3><p><?= count($data['rows']) ?> products shown</p></div>
        <div class="d-flex gap-2 flex-wrap align-items-center">
          <form class="search-form flex-wrap" method="get">
            <input type="hidden" name="page" value="products">
            <input class="form-control" id="product-search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Search name or SKU">
            <select class="form-select" id="product-cat-filter" name="cat" onchange="this.form.submit()">
              <option value="0">All categories</option>
              <?php foreach ($data['categories'] as $c): ?>
                <option value="<?= $c['category_id'] ?>" <?= ((int)($_GET['cat'] ?? 0)) === (int)$c['category_id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option>
              <?php endforeach; ?>
            </select>
            <select class="form-select" id="product-status-filter" name="status" onchange="this.form.submit()">
              <option value="">All statuses</option>
              <option value="active" <?= ($_GET['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
              <option value="inactive" <?= ($_GET['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
              <option value="low" <?= ($_GET['status'] ?? '') === 'low' ? 'selected' : '' ?>>Low Stock</option>
            </select>
          </form>
          <div class="btn-group btn-group-sm" role="group" aria-label="View mode">
            <button class="btn btn-light active" type="button" data-view-mode="list" title="List view"><i class="bi bi-list-ul"></i></button>
            <button class="btn btn-light" type="button" data-view-mode="kanban" title="Kanban view"><i class="bi bi-grid"></i></button>
          </div>
        </div>
      </div>

      <div class="table-wrap" id="products-list-view">
        <table class="table">
          <thead><tr><th>Product</th><th>SKU</th><th>Category</th><th><?= $isAdmin ? 'Cost / Sale' : 'Selling Price' ?></th><th>Stock</th><th>Status</th><th></th></tr></thead>
          <tbody id="product-rows">
            <?php if (!$data['rows']): ?>
              <tr><td colspan="7" class="text-center muted">No products match your filter.</td></tr>
            <?php else: foreach ($data['rows'] as $r):
              $isLow = (int)$r['quantity'] <= (int)$r['minimum_stock'];
            ?>
              <tr>
                <td><a href="#" class="product-link fw-bold" data-product-id="<?= (int)$r['product_id'] ?>"><?= e($r['product_name']) ?></a><small><?= e($r['description'] ?? '') ?></small></td>
                <td><span class="sku-pill"><?= e($r['sku']) ?></span></td>
                <td><?= e($r['category_name']) ?></td>
                <td>
                  <b><?= $money($r['selling_price']) ?></b>
                  <?php if ($isAdmin): ?><small>Cost <?= $money($r['purchase_price']) ?></small><?php endif; ?>
                </td>
                <td class="<?= $isLow ? 'text-danger fw-bold' : '' ?>">
                  <?= number_format((int)$r['quantity']) ?>
                  <small>/ min <?= number_format((int)$r['minimum_stock']) ?></small>
                </td>
                <td><?= $badge($r['status']) ?></td>
                <td class="actions">
                  <?php if (is_admin()): ?>
                    <a href="index.php?page=products&edit=<?= $r['product_id'] ?>">Edit</a>
                    <?= $inlineForm('toggle_product', 'products', 'Change status for ' . $r['product_name'] . '?') ?>
                      <input type="hidden" name="product_id" value="<?= $r['product_id'] ?>">
                      <button class="link-button" type="submit"><?= $r['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                    <?= $closeForm ?>
                    <?= $inlineForm('delete_product', 'products', 'Permanently delete ' . $r['product_name'] . '? (Only possible if it has 0 stock and no order history.)') ?>
                      <input type="hidden" name="product_id" value="<?= $r['product_id'] ?>">
                      <button class="link-button text-danger" type="submit">Delete</button>
                    <?= $closeForm ?>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>

      <div class="kanban-grid d-none" id="products-kanban-view">
        <?php foreach ($data['rows'] as $r):
          $isLow = (int)$r['quantity'] <= (int)$r['minimum_stock'];
        ?>
          <article class="kanban-card">
            <div class="d-flex justify-content-between align-items-start gap-2">
              <div>
                <span class="sku-pill"><?= e($r['sku']) ?></span>
                <h4 class="mt-2 mb-1"><?= e($r['product_name']) ?></h4>
                <small class="muted"><?= e($r['category_name']) ?></small>
              </div>
              <?= $badge($r['status']) ?>
            </div>
            <div class="kanban-meta">
              <div><small>Price</small><strong><?= $money($r['selling_price']) ?></strong></div>
              <div><small>On Hand</small><strong class="<?= $isLow ? 'text-danger' : '' ?>"><?= number_format((int)$r['quantity']) ?></strong></div>
            </div>
            <?php if (is_admin()): ?>
              <div class="actions pt-2 border-top">
                <a href="index.php?page=products&edit=<?= $r['product_id'] ?>">Edit</a>
                <?= $inlineForm('delete_product', 'products', 'Permanently delete ' . $r['product_name'] . '?') ?>
                  <input type="hidden" name="product_id" value="<?= $r['product_id'] ?>">
                  <button class="link-button text-danger" type="submit">Delete</button>
                <?= $closeForm ?>
              </div>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  </div>

<?php break; case 'categories': ?>
  <div class="split-grid">
    <section class="panel">
      <h3><?= !empty($data['edit']) ? 'Edit category' : 'Add category' ?></h3>
      <?php $edit = $data['edit'] ?? []; echo $openForm('save_category', 'categories'); ?>
        <input type="hidden" name="category_id" value="<?= e($edit['category_id'] ?? '') ?>">
        <label>Name<input class="form-control" name="category_name" required value="<?= e($edit['category_name'] ?? '') ?>"></label>
        <label>Description<textarea class="form-control" name="description" rows="3"><?= e($edit['description'] ?? '') ?></textarea></label>
        <div class="d-flex gap-2">
          <button class="btn btn-primary">Save category</button>
          <?php if ($edit): ?><a class="btn btn-light" href="index.php?page=categories">Cancel</a><?php endif; ?>
        </div>
      <?= $closeForm ?>
    </section>
    <section class="panel">
      <div class="panel-heading"><h3>Categories</h3><span class="muted"><?= count($data['rows']) ?> total</span></div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Name</th><th>Products</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($data['rows'] as $r): ?>
              <tr>
                <td><b><?= e($r['category_name']) ?></b><small><?= e($r['description'] ?? '') ?></small></td>
                <td><?= $r['product_count'] ?></td>
                <td><?= $badge($r['status']) ?></td>
                <td class="actions">
                  <a href="index.php?page=categories&edit=<?= $r['category_id'] ?>">Edit</a>
                  <?= $inlineForm('toggle_category', 'categories') ?>
                    <input type="hidden" name="category_id" value="<?= $r['category_id'] ?>">
                    <button class="link-button" type="submit"><?= $r['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                  <?= $closeForm ?>
                  <?= $inlineForm('delete_category', 'categories', 'Delete category ' . $r['category_name'] . '?') ?>
                    <input type="hidden" name="category_id" value="<?= $r['category_id'] ?>">
                    <button class="link-button text-danger" type="submit">Delete</button>
                  <?= $closeForm ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>

<?php break; case 'suppliers': ?>
  <div class="split-grid">
    <section class="panel">
      <h3><?= !empty($data['edit']) ? 'Edit supplier' : 'Add supplier' ?></h3>
      <?php $edit = $data['edit'] ?? []; echo $openForm('save_supplier', 'suppliers'); ?>
        <input type="hidden" name="supplier_id" value="<?= e($edit['supplier_id'] ?? '') ?>">
        <label>Supplier name<input class="form-control" name="supplier_name" required value="<?= e($edit['supplier_name'] ?? '') ?>"></label>
        <label>Email<input class="form-control" type="email" name="email" value="<?= e($edit['email'] ?? '') ?>"></label>
        <label>Phone<input class="form-control" name="phone" value="<?= e($edit['phone'] ?? '') ?>"></label>
        <label>Address<textarea class="form-control" name="address" rows="2"><?= e($edit['address'] ?? '') ?></textarea></label>
        <div class="d-flex gap-2">
          <button class="btn btn-primary">Save supplier</button>
          <?php if ($edit): ?><a class="btn btn-light" href="index.php?page=suppliers">Cancel</a><?php endif; ?>
        </div>
      <?= $closeForm ?>
    </section>
    <section class="panel">
      <div class="panel-heading"><h3>Suppliers</h3><span class="muted"><?= count($data['rows']) ?> total</span></div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Supplier</th><th>Products</th><th>Orders</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($data['rows'] as $r): ?>
              <tr>
                <td><b><?= e($r['supplier_name']) ?></b><small><?= e($r['email'] ?? '') ?> <?= e($r['phone'] ?? '') ?></small></td>
                <td><?= $r['product_count'] ?></td>
                <td><?= $r['purchase_count'] ?></td>
                <td><?= $badge($r['status']) ?></td>
                <td class="actions">
                  <a href="index.php?page=suppliers&edit=<?= $r['supplier_id'] ?>">Edit</a>
                  <?= $inlineForm('toggle_supplier', 'suppliers') ?>
                    <input type="hidden" name="supplier_id" value="<?= $r['supplier_id'] ?>">
                    <button class="link-button" type="submit"><?= $r['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                  <?= $closeForm ?>
                  <?= $inlineForm('delete_supplier', 'suppliers', 'Delete supplier ' . $r['supplier_name'] . '?') ?>
                    <input type="hidden" name="supplier_id" value="<?= $r['supplier_id'] ?>">
                    <button class="link-button text-danger" type="submit">Delete</button>
                  <?= $closeForm ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>

<?php break; case 'customers': ?>
  <div class="split-grid">
    <section class="panel">
      <h3><?= !empty($data['edit']) ? 'Edit customer' : 'Add customer' ?></h3>
      <?php $edit = $data['edit'] ?? []; echo $openForm('save_customer', 'customers'); ?>
        <input type="hidden" name="customer_id" value="<?= e($edit['customer_id'] ?? '') ?>">
        <label>Customer name<input class="form-control" name="customer_name" required value="<?= e($edit['customer_name'] ?? '') ?>"></label>
        <label>Email<input class="form-control" type="email" name="email" value="<?= e($edit['email'] ?? '') ?>"></label>
        <label>Phone<input class="form-control" name="phone" value="<?= e($edit['phone'] ?? '') ?>"></label>
        <label>Address<textarea class="form-control" name="address" rows="2"><?= e($edit['address'] ?? '') ?></textarea></label>
        <div class="d-flex gap-2">
          <button class="btn btn-primary">Save customer</button>
          <?php if ($edit): ?><a class="btn btn-light" href="index.php?page=customers">Cancel</a><?php endif; ?>
        </div>
      <?= $closeForm ?>
    </section>
    <section class="panel">
      <div class="panel-heading"><h3>Customers</h3><span class="muted"><?= count($data['rows']) ?> total</span></div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Customer</th><th>Phone</th><th>Sales</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($data['rows'] as $r): ?>
              <tr>
                <td><b><?= e($r['customer_name']) ?></b><small><?= e($r['email'] ?? '') ?></small></td>
                <td><?= e($r['phone'] ?? '—') ?></td>
                <td><?= $r['sale_count'] ?></td>
                <td><?= $badge($r['status']) ?></td>
                <td class="actions">
                  <a href="index.php?page=customers&edit=<?= $r['customer_id'] ?>">Edit</a>
                  <?= $inlineForm('toggle_customer', 'customers') ?>
                    <input type="hidden" name="customer_id" value="<?= $r['customer_id'] ?>">
                    <button class="link-button" type="submit"><?= $r['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                  <?= $closeForm ?>
                  <?= $inlineForm('delete_customer', 'customers', 'Delete customer ' . $r['customer_name'] . '?') ?>
                    <input type="hidden" name="customer_id" value="<?= $r['customer_id'] ?>">
                    <button class="link-button text-danger" type="submit">Delete</button>
                  <?= $closeForm ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>

<?php break; case 'inventory': ?>
  <div class="<?= is_admin() ? 'content-grid' : '' ?>">
    <section class="panel">
      <div class="panel-heading">
        <div><h3>Stock on hand &amp; forecast</h3><p>Forecasted = On Hand + Incoming (draft purchases) − Reserved (draft sales).</p></div>
      </div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Product</th><th>On hand</th><th>Incoming</th><th>Reserved</th><th>Forecasted</th><th>Minimum</th><th>Updated</th></tr></thead>
          <tbody>
            <?php foreach ($data['rows'] as $r):
              $forecast = (int)$r['quantity'] + (int)$r['incoming_qty'] - (int)$r['reserved_qty'];
            ?>
              <tr>
                <td><a href="#" class="product-link fw-bold" data-product-id="<?= (int)$r['product_id'] ?>"><?= e($r['product_name']) ?></a><small><?= e($r['sku']) ?></small></td>
                <td class="<?= ((int)$r['quantity'] <= (int)$r['minimum_stock']) ? 'text-danger fw-bold' : '' ?>"><?= number_format((int)$r['quantity']) ?></td>
                <td class="text-success">+<?= number_format((int)$r['incoming_qty']) ?></td>
                <td class="text-muted">−<?= number_format((int)$r['reserved_qty']) ?></td>
                <td class="fw-bold"><?= number_format($forecast) ?></td>
                <td><?= number_format((int)$r['minimum_stock']) ?></td>
                <td><?= e(date('d M Y H:i', strtotime($r['updated_at']))) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
    <?php if (is_admin()): ?>
      <section class="panel">
        <h3>Stock adjustment</h3>
        <p class="mb-3">Every adjustment requires a reason and creates an immutable ledger record.</p>
        <?= $openForm('adjust_stock', 'inventory') ?>
          <label>Product<select class="form-select" name="product_id" required><option value="">Choose product</option><?php foreach ($data['products'] as $p): ?><option value="<?= $p['product_id'] ?>"><?= e($p['sku'] . ' · ' . $p['product_name']) ?></option><?php endforeach; ?></select></label>
          <div class="form-row">
            <label>Direction<select class="form-select" name="direction"><option value="adjustment_in">Add stock (+)</option><option value="adjustment_out">Remove stock (−)</option></select></label>
            <label>Quantity<input class="form-control" name="quantity" type="number" min="1" required></label>
          </div>
          <label>Reason<input class="form-control" id="adjust-reason" name="remarks" maxlength="255" list="reason-presets" placeholder="e.g., Opening stock or Cycle count" required></label>
          <datalist id="reason-presets">
            <option value="Opening stock">
            <option value="Cycle count correction">
            <option value="Damaged / expired goods">
            <option value="Customer return restock">
          </datalist>
          <button class="btn btn-primary">Record adjustment</button>
        <?= $closeForm ?>
      </section>
    <?php endif; ?>
  </div>

<?php break; case 'purchases': ?>
  <?php $curStatus = (string)($_GET['status'] ?? ''); $curQ = trim((string)($_GET['q'] ?? '')); ?>
  <section class="stat-grid stat-grid-4 mb-3">
    <article class="stat-card"><div class="kpi-top"><span>Total purchases</span><i class="bi bi-bag kpi-icon orange"></i></div><strong><?= number_format(array_sum($data['counts'])) ?></strong><small>All purchase orders</small></article>
    <article class="stat-card"><div class="kpi-top"><span>Drafts to receive</span><i class="bi bi-hourglass-split kpi-icon amber"></i></div><strong><?= number_format($data['counts']['draft'] ?? 0) ?></strong><small>Awaiting goods receipt</small></article>
    <article class="stat-card"><div class="kpi-top"><span>Received</span><i class="bi bi-check2-circle kpi-icon teal"></i></div><strong><?= number_format($data['counts']['received'] ?? 0) ?></strong><small>Posted to inventory</small></article>
    <?php if ($isAdmin): ?>
      <article class="stat-card"><div class="kpi-top"><span>Total spend</span><i class="bi bi-currency-rupee kpi-icon blue"></i></div><strong><?= $money($data['total_spend']) ?></strong><small>Received purchases</small></article>
    <?php else: ?>
      <article class="stat-card"><div class="kpi-top"><span>Cancelled</span><i class="bi bi-x-circle kpi-icon slate"></i></div><strong><?= number_format($data['counts']['cancelled'] ?? 0) ?></strong><small>Cancelled purchase orders</small></article>
    <?php endif; ?>
  </section>
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div class="filter-tabs">
      <a class="filter-tab <?= $curStatus === '' ? 'active' : '' ?>" href="index.php?page=purchases">All (<?= array_sum($data['counts']) ?>)</a>
      <a class="filter-tab <?= $curStatus === 'draft' ? 'active' : '' ?>" href="index.php?page=purchases&status=draft">Draft (<?= $data['counts']['draft'] ?? 0 ?>)</a>
      <a class="filter-tab <?= $curStatus === 'received' ? 'active' : '' ?>" href="index.php?page=purchases&status=received">Received (<?= $data['counts']['received'] ?? 0 ?>)</a>
      <a class="filter-tab <?= $curStatus === 'cancelled' ? 'active' : '' ?>" href="index.php?page=purchases&status=cancelled">Cancelled (<?= $data['counts']['cancelled'] ?? 0 ?>)</a>
    </div>
    <form class="search-form" method="get">
      <input type="hidden" name="page" value="purchases">
      <?php if ($curStatus !== ''): ?><input type="hidden" name="status" value="<?= e($curStatus) ?>"><?php endif; ?>
      <input class="form-control" name="q" value="<?= e($curQ) ?>" placeholder="Search PO # or supplier">
      <button class="btn btn-light">Filter</button>
    </form>
  </div>
  <div class="split-grid">
    <section class="panel">
      <h3>Create purchase order</h3>
      <?php if (!$data['suppliers']): ?><div class="alert alert-warning">No active suppliers yet. Add a supplier before creating a purchase.</div><?php endif; ?>
      <?= $openForm('create_purchase', 'purchases') ?>
        <label>Supplier<select class="form-select" name="supplier_id" required><option value="">Choose supplier</option><?php foreach ($data['suppliers'] as $s): ?><option value="<?= $s['supplier_id'] ?>"><?= e($s['supplier_name']) ?></option><?php endforeach; ?></select></label>
        <label>Notes<textarea class="form-control" name="notes" rows="2"></textarea></label>
        <button class="btn btn-primary" <?= !$data['suppliers'] ? 'disabled' : '' ?>>Create draft</button>
      <?= $closeForm ?>
    </section>
    <section class="panel">
      <h3>Purchase orders</h3>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Order</th><th>Supplier</th><th>Date</th><th>Items</th><?php if ($isAdmin): ?><th>Total</th><?php endif; ?><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php if (!$data['rows']): ?>
              <tr><td colspan="<?= $isAdmin ? 7 : 6 ?>" class="text-center muted">No purchase orders found.</td></tr>
            <?php else: foreach ($data['rows'] as $r): ?>
              <tr>
                <td><b>#<?= number_format($r['purchase_id']) ?></b><small><?= e($r['full_name']) ?></small></td>
                <td><?= e($r['supplier_name']) ?><?php if (!empty($r['notes'])): ?><small><?= e($r['notes']) ?></small><?php endif; ?></td>
                <td><?= e(date('d M Y', strtotime($r['purchase_date']))) ?></td>
                <td><?= $r['line_count'] ?></td>
                <?php if ($isAdmin): ?><td><b><?= $money($r['total']) ?></b></td><?php endif; ?>
                <td><?= $badge($r['status']) ?></td>
                <td><a class="btn btn-light btn-sm" href="index.php?page=purchase-<?= $r['purchase_id'] ?>">Open</a></td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>

<?php break; case 'sales': ?>
  <?php $curStatus = (string)($_GET['status'] ?? ''); $curQ = trim((string)($_GET['q'] ?? '')); ?>
  <section class="stat-grid stat-grid-4 mb-3">
    <article class="stat-card"><div class="kpi-top"><span>Total sales</span><i class="bi bi-receipt kpi-icon orange"></i></div><strong><?= number_format(array_sum($data['counts'])) ?></strong><small>All delivery orders</small></article>
    <article class="stat-card"><div class="kpi-top"><span>Pending drafts</span><i class="bi bi-clock kpi-icon amber"></i></div><strong><?= number_format($data['counts']['draft'] ?? 0) ?></strong><small>Awaiting completion</small></article>
    <article class="stat-card"><div class="kpi-top"><span>Completed</span><i class="bi bi-check2-circle kpi-icon teal"></i></div><strong><?= number_format($data['counts']['completed'] ?? 0) ?></strong><small>Stock deducted</small></article>
    <?php if ($isAdmin): ?>
      <article class="stat-card"><div class="kpi-top"><span>Total revenue</span><i class="bi bi-currency-rupee kpi-icon blue"></i></div><strong><?= $money($data['total_revenue']) ?></strong><small>Completed sales</small></article>
    <?php else: ?>
      <article class="stat-card"><div class="kpi-top"><span>My sales today</span><i class="bi bi-currency-rupee kpi-icon blue"></i></div><strong><?= $money($data['my_today_revenue']) ?></strong><small>Completed by you today</small></article>
    <?php endif; ?>
  </section>
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div class="filter-tabs">
      <a class="filter-tab <?= $curStatus === '' ? 'active' : '' ?>" href="index.php?page=sales">All (<?= array_sum($data['counts']) ?>)</a>
      <a class="filter-tab <?= $curStatus === 'draft' ? 'active' : '' ?>" href="index.php?page=sales&status=draft">Draft (<?= $data['counts']['draft'] ?? 0 ?>)</a>
      <a class="filter-tab <?= $curStatus === 'completed' ? 'active' : '' ?>" href="index.php?page=sales&status=completed">Completed (<?= $data['counts']['completed'] ?? 0 ?>)</a>
      <a class="filter-tab <?= $curStatus === 'cancelled' ? 'active' : '' ?>" href="index.php?page=sales&status=cancelled">Cancelled (<?= $data['counts']['cancelled'] ?? 0 ?>)</a>
    </div>
    <form class="search-form" method="get">
      <input type="hidden" name="page" value="sales">
      <?php if ($curStatus !== ''): ?><input type="hidden" name="status" value="<?= e($curStatus) ?>"><?php endif; ?>
      <input class="form-control" name="q" value="<?= e($curQ) ?>" placeholder="Search Sale # or customer">
      <button class="btn btn-light">Filter</button>
    </form>
  </div>
  <div class="split-grid">
    <section class="panel">
      <h3>Create sale</h3>
      <?php if ($data['sellable_products'] < 1): ?><div class="alert alert-warning">No active product has stock available. Receive a purchase or record an opening stock adjustment first.</div><?php endif; ?>
      <?= $openForm('create_sale', 'sales') ?>
        <label>Customer<select class="form-select" name="customer_id"><option value="0">Walk-in customer</option><?php foreach ($data['customers'] as $c): ?><option value="<?= $c['customer_id'] ?>"><?= e($c['customer_name']) ?></option><?php endforeach; ?></select></label>
        <label>Notes<textarea class="form-control" name="notes" rows="2"></textarea></label>
        <button class="btn btn-primary">Create draft sale</button>
      <?= $closeForm ?>
    </section>
    <section class="panel">
      <h3>Sales</h3>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Sale</th><th>Customer</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php if (!$data['rows']): ?>
              <tr><td colspan="7" class="text-center muted">No sales found.</td></tr>
            <?php else: foreach ($data['rows'] as $r): ?>
              <tr>
                <td><b>#<?= number_format($r['sale_id']) ?></b><small><?= e($r['full_name']) ?></small></td>
                <td><?= e($r['customer']) ?><?php if (!empty($r['notes'])): ?><small><?= e($r['notes']) ?></small><?php endif; ?></td>
                <td><?= e(date('d M Y H:i', strtotime($r['sale_date']))) ?></td>
                <td><?= $r['line_count'] ?></td>
                <td><?php if ($isAdmin || (int)$r['user_id'] === (int)$user['user_id']): ?><b><?= $money($r['total']) ?></b><?php else: ?><span class="muted">—</span><?php endif; ?></td>
                <td><?= $badge($r['status']) ?></td>
                <td><a class="btn btn-light btn-sm" href="index.php?page=sale-<?= $r['sale_id'] ?>">Open</a></td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>

<?php break; case 'purchase-' . ($detailId ?? ''): case 'sale-' . ($detailId ?? ''): ?>
  <?php
    $kind = $data['kind'];
    $order = $data['order'];
    $isDraft = $order['status'] === 'draft';
    $doneLabel = $kind === 'purchase' ? 'Received' : 'Completed';
    $doneStatus = $kind === 'purchase' ? 'received' : 'completed';
    $lineIdKey = $kind === 'purchase' ? 'purchase_item_id' : 'sale_item_id';
  ?>
  <section class="panel">
    <div class="panel-heading">
      <div>
        <span class="eyebrow"><?= strtoupper(e($kind)) ?> ORDER #<?= number_format($detailId) ?></span>
        <h2><?= e($kind === 'purchase' ? $order['supplier_name'] : $order['customer_name']) ?></h2>
        <p><?= e(date('d M Y H:i', strtotime($order[$kind === 'purchase' ? 'purchase_date' : 'sale_date']))) ?> · <?= $badge($order['status']) ?></p>
      </div>
      <div class="d-flex gap-2 flex-wrap no-print">
        <button class="btn btn-light" type="button" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
        <?= $inlineForm('duplicate_order', $page) ?>
          <input type="hidden" name="kind" value="<?= $kind ?>">
          <input type="hidden" name="order_id" value="<?= $detailId ?>">
          <button class="btn btn-light" type="submit"><i class="bi bi-copy"></i> Duplicate</button>
        <?= $closeForm ?>
        <a class="btn btn-light" href="index.php?page=<?= $kind === 'purchase' ? 'purchases' : 'sales' ?>">← Back</a>
      </div>
    </div>

    <!-- Odoo-style Statusbar Stepper -->
    <div class="stepper mb-3" aria-label="Order status">
      <div class="step <?= $isDraft ? 'current' : 'done' ?>">1. Draft</div>
      <div class="step <?= $order['status'] === $doneStatus ? 'current done' : '' ?>">2. <?= $doneLabel ?></div>
      <?php if ($order['status'] === 'cancelled'): ?>
        <div class="step current cancelled">Cancelled</div>
      <?php endif; ?>
    </div>

    <?php $hasSellable = $kind !== 'sale' || (bool)array_filter($data['products'], fn($p) => (int)($p['available'] ?? 0) > 0); if ($isDraft): ?>
      <div class="order-add-row no-print">
        <div class="panel-inset">
          <h3>Add item</h3>
          <?php if ($kind === 'purchase' && !$data['products']): ?>
            <div class="alert alert-warning">No active products are linked to this supplier. Link products to this supplier on the Products page first.</div>
          <?php elseif ($kind === 'sale' && !$hasSellable): ?>
            <div class="alert alert-warning">No stock available to sell. Receive a purchase or record an opening stock adjustment first.</div>
          <?php endif; ?>
          <?= $openForm($kind === 'purchase' ? 'add_purchase_item' : 'add_sale_item', $page) ?>
            <input type="hidden" name="<?= e($kind) ?>_id" value="<?= $detailId ?>">
            <label>Product
              <select class="form-select" name="product_id" required>
                <option value="">Choose product</option>
                <?php foreach ($data['products'] as $p): $available = (int)($p['available'] ?? 0); ?>
                  <option value="<?= $p['product_id'] ?>" data-price="<?= $kind === 'purchase' ? e($p['purchase_price']) : e($p['selling_price']) ?>" <?= $kind === 'sale' && $available < 1 ? 'disabled' : '' ?>>
                    <?= e($p['sku'] . ' - ' . $p['product_name']) ?><?= $kind === 'sale' ? ' - ' . $available . ' available' : '' ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </label>
            <div class="form-row">
              <label>Quantity<input class="form-control" name="quantity" type="number" min="1" value="1" required></label>
              <label>Unit price (INR)<input class="form-control price-field" name="unit_price" type="number" min="0" step="0.01" <?= $kind === 'purchase' ? 'required' : '' ?>></label>
            </div>
            <button class="btn btn-primary" <?= ($kind === 'purchase' && !$data['products']) || ($kind === 'sale' && !$hasSellable) ? 'disabled' : '' ?>>Add line</button>
          <?= $closeForm ?>
        </div>

        <div class="order-actions">
          <h3>Ready to post?</h3>
          <p>Posting updates the stock ledger and current inventory atomically.</p>
          <?= $openForm($kind === 'purchase' ? 'receive_purchase' : 'complete_sale', $page) ?>
            <input type="hidden" name="<?= e($kind) ?>_id" value="<?= $detailId ?>">
            <button class="btn btn-success w-100"><?= $kind === 'purchase' ? 'Receive goods' : 'Complete sale' ?></button>
          <?= $closeForm ?>
          <?= $openForm('cancel_draft', $kind === 'purchase' ? 'purchases' : 'sales', 'Cancel this draft order?') ?>
            <input type="hidden" name="kind" value="<?= $kind ?>">
            <input type="hidden" name="order_id" value="<?= $detailId ?>">
            <button class="btn btn-outline-secondary w-100 mt-2">Cancel draft</button>
          <?= $closeForm ?>
          <?= $openForm('delete_draft', $kind === 'purchase' ? 'purchases' : 'sales', 'Permanently delete this draft order?') ?>
            <input type="hidden" name="kind" value="<?= $kind ?>">
            <input type="hidden" name="order_id" value="<?= $detailId ?>">
            <button class="btn btn-outline-danger w-100 mt-2">Delete draft</button>
          <?= $closeForm ?>
        </div>
      </div>
    <?php elseif (is_admin() && $order['status'] !== 'cancelled'): ?>
      <div class="alert alert-warning no-print">This order has already changed stock. Reversal creates compensating ledger rows.</div>
      <?= $openForm('reverse_order', $kind === 'purchase' ? 'purchases' : 'sales', 'Reverse this entire ' . $kind . ' order? This posts compensating stock movements.') ?>
        <input type="hidden" name="kind" value="<?= $kind ?>">
        <input type="hidden" name="order_id" value="<?= $detailId ?>">
        <button class="btn btn-outline-danger no-print">Reverse entire order</button>
      <?= $closeForm ?>
    <?php endif; ?>

    <div class="table-wrap mt-4">
      <table class="table">
        <thead><tr><th>SKU</th><th>Product</th><th>Quantity</th><th>Unit price</th><th>Line total</th><?php if ($kind === 'sale'): ?><th>Available now</th><?php endif; ?><?php if ($isDraft): ?><th class="no-print"></th><?php endif; ?></tr></thead>
        <tbody>
          <?php if (!$data['items']): ?>
            <tr><td colspan="7" class="text-center muted">No items added to this order yet.</td></tr>
          <?php else: foreach ($data['items'] as $item): ?>
            <tr>
              <td><span class="sku-pill"><?= e($item['sku']) ?></span></td>
              <td><?= e($item['product_name']) ?></td>
              <?php if ($isDraft): ?>
                <td colspan="2">
                  <?= $inlineForm($kind === 'purchase' ? 'update_purchase_item' : 'update_sale_item', $page) ?>
                    <input type="hidden" name="<?= e($kind) ?>_id" value="<?= $detailId ?>">
                    <input type="hidden" name="<?= $lineIdKey ?>" value="<?= $item[$lineIdKey] ?>">
                    <div class="d-flex gap-1 align-items-center">
                      <input class="form-control form-control-sm" style="width:72px" type="number" name="quantity" min="1" value="<?= (int)$item['quantity'] ?>" required>
                      <input class="form-control form-control-sm" style="width:96px" type="number" name="unit_price" min="0" step="0.01" value="<?= e($item['unit_price']) ?>" required>
                      <button class="btn btn-light btn-sm" type="submit">Update</button>
                    </div>
                  <?= $closeForm ?>
                </td>
              <?php else: ?>
                <td><?= number_format((int)$item['quantity']) ?></td>
                <td><?= $money($item['unit_price']) ?></td>
              <?php endif; ?>
              <td><?= $money((float)$item['quantity'] * (float)$item['unit_price']) ?></td>
              <?php if ($kind === 'sale'): ?><td><?= number_format((int)$item['available']) ?></td><?php endif; ?>
              <?php if ($isDraft): ?>
                <td class="no-print">
                  <?= $inlineForm($kind === 'purchase' ? 'remove_purchase_item' : 'remove_sale_item', $page, 'Remove ' . $item['product_name'] . ' from this draft?') ?>
                    <input type="hidden" name="<?= e($kind) ?>_id" value="<?= $detailId ?>">
                    <input type="hidden" name="<?= $lineIdKey ?>" value="<?= $item[$lineIdKey] ?>">
                    <button class="link-button text-danger" type="submit">Remove</button>
                  <?= $closeForm ?>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="<?= $kind === 'sale' ? 5 : 4 ?>" class="text-end">Order total</th>
            <th><?= $money($data['total']) ?></th>
            <?php if ($kind === 'sale'): ?><th></th><?php endif; ?>
            <?php if ($isDraft): ?><th class="no-print"></th><?php endif; ?>
          </tr>
        </tfoot>
      </table>
    </div>
  </section>

<?php break; case 'transactions': ?>
  <?php $curType = (string)($_GET['type'] ?? ''); ?>
  <div class="filter-tabs mb-3">
    <a class="filter-tab <?= $curType === '' ? 'active' : '' ?>" href="index.php?page=transactions">All</a>
    <?php foreach (['purchase_in' => 'Purchase In', 'sale_out' => 'Sale Out', 'adjustment_in' => 'Adj In', 'adjustment_out' => 'Adj Out', 'reversal_in' => 'Reversal In', 'reversal_out' => 'Reversal Out'] as $k => $lbl): ?>
      <a class="filter-tab <?= $curType === $k ? 'active' : '' ?>" href="index.php?page=transactions&type=<?= $k ?>"><?= $lbl ?></a>
    <?php endforeach; ?>
  </div>
  <section class="panel">
    <div class="panel-heading"><div><h3>Stock movement ledger</h3><p>Entries are immutable; corrections use compensating movements.</p></div></div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>ID</th><th>Date</th><th>Product</th><th>Movement</th><th>Quantity</th><th>Recorded by</th><th>Remarks</th></tr></thead>
        <tbody>
          <?php if (!$data['rows']): ?>
            <tr><td colspan="7" class="text-center muted">No stock movements found.</td></tr>
          <?php else: foreach ($data['rows'] as $r): ?>
            <tr>
              <td>#<?= $r['transaction_id'] ?></td>
              <td><?= e(date('d M Y H:i', strtotime($r['transaction_date']))) ?></td>
              <td><b><?= e($r['product_name']) ?></b><small><?= e($r['sku']) ?></small></td>
              <td><?= $badge($r['transaction_type']) ?></td>
              <td><?= in_array($r['transaction_type'], ['purchase_in', 'adjustment_in', 'reversal_in'], true) ? '+' : '−' ?><?= number_format((int)$r['quantity']) ?></td>
              <td><?= e($r['full_name']) ?></td>
              <td><?= e($r['remarks'] ?? '—') ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </section>

<?php break; case 'reports': ?>
  <section class="panel">
    <div class="panel-heading">
      <div><h3><?= e($data['reports'][$data['report']][0]) ?></h3><p>Computed from completed sales, received purchases and recorded stock movements.</p></div>
      <div class="d-flex gap-2 align-items-center flex-wrap no-print">
        <form method="get"><input type="hidden" name="page" value="reports"><select class="form-select" name="report" onchange="this.form.submit()"><?php foreach ($data['reports'] as $key => $report): ?><option value="<?= e($key) ?>" <?= $data['report'] === $key ? 'selected' : '' ?>><?= e($report[0]) ?></option><?php endforeach; ?></select></form>
        <?php if ($data['rows']): ?>
          <button class="btn btn-light" id="export-csv-btn" type="button" data-filename="<?= e($data['report']) ?>"><i class="bi bi-download"></i> Export CSV</button>
          <button class="btn btn-light" type="button" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
        <?php endif; ?>
      </div>
    </div>
    <?php if (!$data['rows']): echo $empty('report rows'); else: ?>
      <div class="table-wrap">
        <table class="table" id="report-table">
          <thead><tr><?php foreach (array_keys($data['rows'][0]) as $col): ?><th><?= e(ucwords(str_replace('_', ' ', $col))) ?></th><?php endforeach; ?></tr></thead>
          <tbody>
            <?php foreach ($data['rows'] as $r): ?>
              <tr>
                <?php foreach ($r as $key => $v): ?>
                  <td><?php if (is_numeric($v) && preg_match('/(revenue|spend|price|value|total|amount)$/i', $key)): ?><?= $money($v) ?><?php else: ?><?= e($v ?? '—') ?><?php endif; ?></td>
                <?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

<?php break; case 'users': ?>
  <div class="split-grid">
    <section class="panel">
      <h3>Create user</h3>
      <?= $openForm('create_user', 'users') ?>
        <label>Full name<input class="form-control" name="full_name" required></label>
        <label>Email<input class="form-control" type="email" name="email" required></label>
        <label>Temporary password<input class="form-control" type="password" name="password" minlength="<?= MIN_PASSWORD_LENGTH ?>" required><small class="muted">At least <?= MIN_PASSWORD_LENGTH ?> characters.</small></label>
        <label>Role<select class="form-select" name="role"><option value="staff">Staff</option><option value="admin">Admin</option></select></label>
        <button class="btn btn-primary">Create user</button>
      <?= $closeForm ?>
    </section>
    <section class="panel">
      <h3>Accounts</h3>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($data['rows'] as $r): ?>
              <tr>
                <td><?= e($r['full_name']) ?></td>
                <td><?= e($r['email']) ?></td>
                <td><?= e(ucfirst($r['role'])) ?></td>
                <td><?= $badge($r['status']) ?></td>
                <td class="actions">
                  <?php if ((int)$r['user_id'] !== (int)$user['user_id']): ?>
                    <?= $inlineForm('toggle_user_role', 'users', 'Change role for ' . $r['full_name'] . '?') ?>
                      <input type="hidden" name="user_id" value="<?= $r['user_id'] ?>">
                      <button class="link-button" type="submit"><?= $r['role'] === 'admin' ? 'Make Staff' : 'Make Admin' ?></button>
                    <?= $closeForm ?>
                    <?= $inlineForm('toggle_user', 'users') ?>
                      <input type="hidden" name="user_id" value="<?= $r['user_id'] ?>">
                      <button class="link-button" type="submit"><?= $r['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                    <?= $closeForm ?>
                    <?= $inlineForm('delete_user', 'users', 'Delete user ' . $r['full_name'] . '?') ?>
                      <input type="hidden" name="user_id" value="<?= $r['user_id'] ?>">
                      <button class="link-button text-danger" type="submit">Delete</button>
                    <?= $closeForm ?>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
<?php endswitch; ?>
