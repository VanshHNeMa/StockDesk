<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_login();
$page = trim((string)($_GET['page'] ?? 'dashboard'));
if (!preg_match('/^(dashboard|products|categories|suppliers|customers|inventory|purchases|sales|transactions|reports|users|purchase-\d+|sale-\d+)$/', $page)) {
    $page = 'dashboard';
}
$adminPages = ['categories', 'suppliers', 'reports', 'users'];
if (in_array($page, $adminPages, true)) require_role('admin');

$currentUser = current_user();
$currentUserId = (int)$currentUser['user_id'];
$isAdmin = is_admin();

$data = [];
$notifications = ['low' => [], 'purchases' => [], 'sales' => [], 'adjustments' => [], 'total' => 0];
try {
    // Load Notification Center items
    $notifications['low'] = $pdo->query("SELECT product_id, sku, product_name, quantity, minimum_stock FROM low_stock_products ORDER BY quantity ASC LIMIT 5")->fetchAll();
    $notifications['purchases'] = $pdo->query("SELECT p.purchase_id, p.purchase_date, s.supplier_name FROM purchases p JOIN suppliers s ON s.supplier_id=p.supplier_id WHERE p.status='draft' ORDER BY p.purchase_id DESC LIMIT 5")->fetchAll();
    $notifications['sales'] = $pdo->query("SELECT sa.sale_id, sa.sale_date, COALESCE(c.customer_name,'Walk-in') AS customer_name FROM sales sa LEFT JOIN customers c ON c.customer_id=sa.customer_id WHERE sa.status='draft' ORDER BY sa.sale_id DESC LIMIT 5")->fetchAll();
    $notifications['adjustments'] = $pdo->query("SELECT t.transaction_id, t.transaction_type, t.quantity, t.transaction_date, p.product_name FROM stock_transactions t JOIN products p ON p.product_id=t.product_id WHERE t.transaction_type IN ('adjustment_in','adjustment_out') ORDER BY t.transaction_id DESC LIMIT 5")->fetchAll();
    $notifications['total'] = count($notifications['low']) + count($notifications['purchases']) + count($notifications['sales']);

    switch ($page) {
        case 'dashboard':
            $data['stats'] = [
                'products' => (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='active'")->fetchColumn(),
                'units' => (int)$pdo->query('SELECT COALESCE(SUM(quantity),0) FROM inventory')->fetchColumn(),
                'low' => (int)$pdo->query('SELECT COUNT(*) FROM low_stock_products')->fetchColumn(),
                'total_orders' => (int)$pdo->query('SELECT COUNT(*) FROM sales')->fetchColumn(),
            ];
            $data['ops'] = [
                'draft_purchases' => (int)$pdo->query("SELECT COUNT(*) FROM purchases WHERE status='draft'")->fetchColumn(),
                'draft_sales' => (int)$pdo->query("SELECT COUNT(*) FROM sales WHERE status='draft'")->fetchColumn(),
                'total_movements' => (int)$pdo->query('SELECT COUNT(*) FROM stock_transactions')->fetchColumn(),
            ];
            $data['health'] = $pdo->query("
                SELECT
                    COALESCE(SUM(CASE WHEN i.quantity > p.minimum_stock THEN 1 ELSE 0 END), 0) AS healthy,
                    COALESCE(SUM(CASE WHEN i.quantity > 0 AND i.quantity <= p.minimum_stock THEN 1 ELSE 0 END), 0) AS low,
                    COALESCE(SUM(CASE WHEN i.quantity = 0 THEN 1 ELSE 0 END), 0) AS out_of_stock
                FROM products p
                JOIN inventory i ON i.product_id = p.product_id
                WHERE p.status = 'active'
            ")->fetch() ?: ['healthy' => 0, 'low' => 0, 'out_of_stock' => 0];
            $data['low'] = $pdo->query('SELECT * FROM low_stock_products ORDER BY quantity ASC LIMIT 8')->fetchAll();
            $data['categories_chart'] = $pdo->query("SELECT c.category_name, COALESCE(SUM(i.quantity),0) AS units FROM categories c LEFT JOIN products p ON p.category_id=c.category_id AND p.status='active' LEFT JOIN inventory i ON i.product_id=p.product_id WHERE c.status='active' GROUP BY c.category_id, c.category_name ORDER BY units DESC LIMIT 6")->fetchAll();

            if ($isAdmin) {
                $data['stats']['today'] = (float)$pdo->query("SELECT COALESCE(SUM(si.quantity*si.unit_price),0) FROM sales s JOIN sale_items si ON si.sale_id=s.sale_id WHERE s.status='completed' AND DATE(s.sale_date)=CURDATE()")->fetchColumn();
                $data['stats']['total_revenue'] = (float)$pdo->query("SELECT COALESCE(SUM(si.quantity*si.unit_price),0) FROM sales s JOIN sale_items si ON si.sale_id=s.sale_id WHERE s.status='completed'")->fetchColumn();
                $data['stats']['completed_orders'] = (int)$pdo->query("SELECT COUNT(*) FROM sales WHERE status='completed'")->fetchColumn();
                $data['stats']['value'] = (float)$pdo->query('SELECT COALESCE(SUM(stock_value),0) FROM inventory_valuation')->fetchColumn();
                $data['stats']['retail_value'] = (float)$pdo->query('SELECT COALESCE(SUM(i.quantity * p.selling_price),0) FROM inventory i JOIN products p ON p.product_id=i.product_id')->fetchColumn();
                $data['stats']['total_spend'] = (float)$pdo->query("SELECT COALESCE(SUM(pi.quantity*pi.unit_price),0) FROM purchases p JOIN purchase_items pi ON pi.purchase_id=p.purchase_id WHERE p.status='received'")->fetchColumn();
                $data['stats']['gross_profit'] = (float)$pdo->query("SELECT COALESCE(SUM((si.unit_price - p.purchase_price) * si.quantity),0) FROM sales s JOIN sale_items si ON si.sale_id=s.sale_id JOIN products p ON p.product_id=si.product_id WHERE s.status='completed'")->fetchColumn();
                $data['stats']['this_month_revenue'] = (float)$pdo->query("SELECT COALESCE(SUM(si.quantity*si.unit_price),0) FROM sales s JOIN sale_items si ON si.sale_id=s.sale_id WHERE s.status='completed' AND DATE_FORMAT(s.sale_date,'%Y-%m')=DATE_FORMAT(CURDATE(),'%Y-%m')")->fetchColumn();
                $data['stats']['last_month_revenue'] = (float)$pdo->query("SELECT COALESCE(SUM(si.quantity*si.unit_price),0) FROM sales s JOIN sale_items si ON si.sale_id=s.sale_id WHERE s.status='completed' AND DATE_FORMAT(s.sale_date,'%Y-%m')=DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH),'%Y-%m')")->fetchColumn();
                $data['stats']['aov'] = $data['stats']['completed_orders'] > 0
                    ? $data['stats']['total_revenue'] / $data['stats']['completed_orders']
                    : 0.0;
                $data['stats']['margin_pct'] = $data['stats']['total_revenue'] > 0
                    ? ($data['stats']['gross_profit'] / $data['stats']['total_revenue']) * 100
                    : 0.0;

                // 6-month Revenue, Profit & Purchase Spend series (filled for last 6 months)
                $salesByMonth = [];
                foreach ($pdo->query("
                    SELECT DATE_FORMAT(s.sale_date, '%Y-%m') AS ym,
                           COALESCE(SUM(si.quantity * si.unit_price), 0) AS revenue,
                           COALESCE(SUM((si.unit_price - p.purchase_price) * si.quantity), 0) AS profit
                    FROM sales s
                    JOIN sale_items si ON si.sale_id = s.sale_id
                    JOIN products p ON p.product_id = si.product_id
                    WHERE s.status = 'completed'
                      AND s.sale_date >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01')
                    GROUP BY ym
                ")->fetchAll() as $row) {
                    $salesByMonth[$row['ym']] = $row;
                }
                $spendByMonth = [];
                foreach ($pdo->query("
                    SELECT DATE_FORMAT(pu.purchase_date, '%Y-%m') AS ym,
                           COALESCE(SUM(pi.quantity * pi.unit_price), 0) AS spend
                    FROM purchases pu
                    JOIN purchase_items pi ON pi.purchase_id = pu.purchase_id
                    WHERE pu.status = 'received'
                      AND pu.purchase_date >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01')
                    GROUP BY ym
                ")->fetchAll() as $row) {
                    $spendByMonth[$row['ym']] = (float)$row['spend'];
                }
                $monthlySeries = [];
                $baseMonth = new DateTimeImmutable('first day of this month');
                for ($i = 5; $i >= 0; $i--) {
                    $dt = $baseMonth->modify("-{$i} months");
                    $ym = $dt->format('Y-m');
                    $monthlySeries[] = [
                        'ym' => $ym,
                        'label' => $dt->format('M Y'),
                        'short' => $dt->format('M'),
                        'revenue' => (float)($salesByMonth[$ym]['revenue'] ?? 0),
                        'profit' => (float)($salesByMonth[$ym]['profit'] ?? 0),
                        'spend' => (float)($spendByMonth[$ym] ?? 0),
                    ];
                }
                $data['monthly_cashflow'] = $monthlySeries;

                // 14-day Daily Sales Revenue & Orders trend
                $dailyMap = [];
                foreach ($pdo->query("
                    SELECT DATE(s.sale_date) AS dt,
                           COUNT(DISTINCT s.sale_id) AS orders,
                           COALESCE(SUM(si.quantity * si.unit_price), 0) AS revenue
                    FROM sales s
                    JOIN sale_items si ON si.sale_id = s.sale_id
                    WHERE s.status = 'completed'
                      AND s.sale_date >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
                    GROUP BY DATE(s.sale_date)
                ")->fetchAll() as $row) {
                    $dailyMap[$row['dt']] = $row;
                }
                $dailySeries = [];
                $todayDt = new DateTimeImmutable('today');
                for ($i = 13; $i >= 0; $i--) {
                    $dt = $todayDt->modify("-{$i} days");
                    $key = $dt->format('Y-m-d');
                    $dailySeries[] = [
                        'date' => $dt->format('d M'),
                        'revenue' => (float)($dailyMap[$key]['revenue'] ?? 0),
                        'orders' => (int)($dailyMap[$key]['orders'] ?? 0),
                    ];
                }
                $data['daily_sales'] = $dailySeries;

                // Category Revenue & Inventory Value breakdown
                $data['category_revenue'] = $pdo->query("
                    SELECT c.category_name,
                           COALESCE(SUM(si.quantity * si.unit_price), 0) AS revenue,
                           COALESCE(SUM(si.quantity), 0) AS units_sold
                    FROM categories c
                    LEFT JOIN products p ON p.category_id = c.category_id
                    LEFT JOIN sale_items si ON si.product_id = p.product_id
                    LEFT JOIN sales s ON s.sale_id = si.sale_id AND s.status = 'completed'
                    WHERE c.status = 'active'
                    GROUP BY c.category_id, c.category_name
                    ORDER BY revenue DESC, c.category_name ASC
                    LIMIT 6
                ")->fetchAll();

                // Stock movement breakdown (last 30 days)
                $data['movement_mix'] = $pdo->query("
                    SELECT transaction_type, COUNT(*) AS tx_count, COALESCE(SUM(quantity), 0) AS units
                    FROM stock_transactions
                    WHERE transaction_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                    GROUP BY transaction_type
                    ORDER BY units DESC
                ")->fetchAll();

                // Top-selling products (revenue + margin)
                $data['top_products'] = $pdo->query("
                    SELECT p.product_id, p.sku, p.product_name,
                           SUM(si.quantity) AS units_sold,
                           SUM(si.quantity * si.unit_price) AS revenue,
                           SUM((si.unit_price - p.purchase_price) * si.quantity) AS profit
                    FROM sale_items si
                    JOIN sales s ON s.sale_id = si.sale_id
                    JOIN products p ON p.product_id = si.product_id
                    WHERE s.status = 'completed'
                    GROUP BY p.product_id, p.sku, p.product_name
                    ORDER BY revenue DESC
                    LIMIT 5
                ")->fetchAll();

                // Business analysis highlights
                $data['insights'] = [
                    'top_customer' => $pdo->query("
                        SELECT COALESCE(c.customer_name, 'Walk-in Customer') AS name,
                               COUNT(DISTINCT s.sale_id) AS orders,
                               COALESCE(SUM(si.quantity * si.unit_price), 0) AS total
                        FROM sales s
                        LEFT JOIN customers c ON c.customer_id = s.customer_id
                        JOIN sale_items si ON si.sale_id = s.sale_id
                        WHERE s.status = 'completed'
                        GROUP BY s.customer_id, COALESCE(c.customer_name, 'Walk-in Customer')
                        ORDER BY total DESC
                        LIMIT 1
                    ")->fetch() ?: null,
                    'top_supplier' => $pdo->query("
                        SELECT su.supplier_name AS name,
                               COUNT(DISTINCT pu.purchase_id) AS orders,
                               COALESCE(SUM(pi.quantity * pi.unit_price), 0) AS total
                        FROM purchases pu
                        JOIN suppliers su ON su.supplier_id = pu.supplier_id
                        JOIN purchase_items pi ON pi.purchase_id = pu.purchase_id
                        WHERE pu.status = 'received'
                        GROUP BY su.supplier_id, su.supplier_name
                        ORDER BY total DESC
                        LIMIT 1
                    ")->fetch() ?: null,
                    'dead_stock' => $pdo->query("
                        SELECT COUNT(*) AS sku_count,
                               COALESCE(SUM(i.quantity * p.purchase_price), 0) AS tied_value
                        FROM products p
                        JOIN inventory i ON i.product_id = p.product_id
                        WHERE p.status = 'active'
                          AND i.quantity > 0
                          AND NOT EXISTS (
                              SELECT 1
                              FROM sale_items si
                              JOIN sales s ON s.sale_id = si.sale_id
                              WHERE si.product_id = p.product_id
                                AND s.status = 'completed'
                                AND s.sale_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                          )
                    ")->fetch() ?: ['sku_count' => 0, 'tied_value' => 0],
                ];

                $data['recent'] = $pdo->query("SELECT 'Sale' AS kind,s.sale_id AS id,s.sale_date AS happened,s.status,COALESCE(SUM(si.quantity*si.unit_price),0) AS amount FROM sales s LEFT JOIN sale_items si ON si.sale_id=s.sale_id GROUP BY s.sale_id,s.sale_date,s.status UNION ALL SELECT 'Purchase',p.purchase_id,p.purchase_date,p.status,COALESCE(SUM(pi.quantity*pi.unit_price),0) FROM purchases p LEFT JOIN purchase_items pi ON pi.purchase_id=p.purchase_id GROUP BY p.purchase_id,p.purchase_date,p.status ORDER BY happened DESC LIMIT 6")->fetchAll();
            } else {
                // Specialized Staff Dashboard (only personal today/shift sales; no company-wide revenue or cost valuation)
                $stmt = $pdo->prepare("
                    SELECT COALESCE(SUM(si.quantity * si.unit_price), 0) AS today_rev,
                           COUNT(DISTINCT s.sale_id) AS today_orders,
                           COALESCE(SUM(si.quantity), 0) AS today_units
                    FROM sales s
                    JOIN sale_items si ON si.sale_id = s.sale_id
                    WHERE s.status = 'completed'
                      AND s.user_id = ?
                      AND DATE(s.sale_date) = CURDATE()
                ");
                $stmt->execute([$currentUserId]);
                $todayRow = $stmt->fetch() ?: ['today_rev' => 0, 'today_orders' => 0, 'today_units' => 0];

                $stmt = $pdo->prepare("SELECT COUNT(*) FROM sales WHERE user_id = ? AND status = 'completed'");
                $stmt->execute([$currentUserId]);
                $myCompleted = (int)$stmt->fetchColumn();

                $stmt = $pdo->prepare("SELECT COUNT(*) FROM sales WHERE user_id = ? AND status = 'draft'");
                $stmt->execute([$currentUserId]);
                $myDrafts = (int)$stmt->fetchColumn();

                $data['staff_stats'] = [
                    'my_today_revenue' => (float)$todayRow['today_rev'],
                    'my_today_orders' => (int)$todayRow['today_orders'],
                    'my_today_units' => (int)$todayRow['today_units'],
                    'my_completed_orders' => $myCompleted,
                    'my_draft_sales' => $myDrafts,
                ];

                // Staff 7-day personal completed orders & units sold
                $stmt = $pdo->prepare("
                    SELECT DATE(s.sale_date) AS dt,
                           COUNT(DISTINCT s.sale_id) AS orders,
                           COALESCE(SUM(si.quantity), 0) AS units
                    FROM sales s
                    LEFT JOIN sale_items si ON si.sale_id = s.sale_id
                    WHERE s.status = 'completed'
                      AND s.user_id = ?
                      AND s.sale_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                    GROUP BY DATE(s.sale_date)
                ");
                $stmt->execute([$currentUserId]);
                $staffDailyMap = [];
                foreach ($stmt->fetchAll() as $row) {
                    $staffDailyMap[$row['dt']] = $row;
                }
                $staffDaily = [];
                $todayDt = new DateTimeImmutable('today');
                for ($i = 6; $i >= 0; $i--) {
                    $dt = $todayDt->modify("-{$i} days");
                    $key = $dt->format('Y-m-d');
                    $staffDaily[] = [
                        'date' => $dt->format('d M'),
                        'orders' => (int)($staffDailyMap[$key]['orders'] ?? 0),
                        'units' => (int)($staffDailyMap[$key]['units'] ?? 0),
                    ];
                }
                $data['staff_daily'] = $staffDaily;

                // Top moving products by units (no revenue/cost exposed)
                $data['top_moving'] = $pdo->query("
                    SELECT p.product_id, p.sku, p.product_name, i.quantity AS on_hand,
                           COALESCE(SUM(si.quantity), 0) AS units_sold
                    FROM products p
                    JOIN inventory i ON i.product_id = p.product_id
                    JOIN sale_items si ON si.product_id = p.product_id
                    JOIN sales s ON s.sale_id = si.sale_id
                    WHERE s.status = 'completed'
                      AND s.sale_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                    GROUP BY p.product_id, p.sku, p.product_name, i.quantity
                    ORDER BY units_sold DESC
                    LIMIT 5
                ")->fetchAll();

                // Recent orders (hide purchase spend and other staff sales amounts)
                $stmt = $pdo->prepare("
                    SELECT 'Sale' AS kind, s.sale_id AS id, s.sale_date AS happened, s.status,
                           COUNT(si.sale_item_id) AS line_count,
                           CASE WHEN s.user_id = ? THEN COALESCE(SUM(si.quantity*si.unit_price),0) ELSE NULL END AS amount
                    FROM sales s
                    LEFT JOIN sale_items si ON si.sale_id = s.sale_id
                    GROUP BY s.sale_id, s.sale_date, s.status, s.user_id
                    UNION ALL
                    SELECT 'Purchase', p.purchase_id, p.purchase_date, p.status,
                           COUNT(pi.purchase_item_id) AS line_count,
                           NULL AS amount
                    FROM purchases p
                    LEFT JOIN purchase_items pi ON pi.purchase_id = p.purchase_id
                    GROUP BY p.purchase_id, p.purchase_date, p.status
                    ORDER BY happened DESC
                    LIMIT 6
                ");
                $stmt->execute([$currentUserId]);
                $data['recent'] = $stmt->fetchAll();
            }
            break;

        case 'products':
            $search = trim((string)($_GET['q'] ?? ''));
            $catFilter = (int)($_GET['cat'] ?? 0);
            $statusFilter = trim((string)($_GET['status'] ?? ''));
            $sql = 'SELECT p.*,c.category_name,i.quantity FROM products p JOIN categories c ON c.category_id=p.category_id JOIN inventory i ON i.product_id=p.product_id WHERE 1=1';
            $params = [];
            if ($search !== '') {
                $sql .= ' AND (p.product_name LIKE ? OR p.sku LIKE ?)';
                $like = '%' . $search . '%';
                $params[] = $like;
                $params[] = $like;
            }
            if ($catFilter > 0) {
                $sql .= ' AND p.category_id = ?';
                $params[] = $catFilter;
            }
            if ($statusFilter === 'active' || $statusFilter === 'inactive') {
                $sql .= ' AND p.status = ?';
                $params[] = $statusFilter;
            } elseif ($statusFilter === 'low') {
                $sql .= " AND p.status = 'active' AND i.quantity <= p.minimum_stock";
            }
            $sql .= ' ORDER BY p.product_name LIMIT 200';
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $data['rows'] = $stmt->fetchAll();
            $data['categories'] = $pdo->query("SELECT category_id,category_name FROM categories WHERE status='active' ORDER BY category_name")->fetchAll();
            $data['suppliers'] = $pdo->query("SELECT supplier_id,supplier_name FROM suppliers WHERE status='active' ORDER BY supplier_name")->fetchAll();
            $edit = (int)($_GET['edit'] ?? 0);
            if ($edit) {
                $stmt = $pdo->prepare('SELECT * FROM products WHERE product_id=?');
                $stmt->execute([$edit]);
                $data['edit'] = $stmt->fetch();
                $sp = $pdo->prepare('SELECT sp.*, s.supplier_name FROM supplier_products sp JOIN suppliers s ON s.supplier_id=sp.supplier_id WHERE sp.product_id=? ORDER BY s.supplier_name');
                $sp->execute([$edit]);
                $data['edit_suppliers'] = $sp->fetchAll();
            }
            break;

        case 'categories':
            $data['rows'] = $pdo->query('SELECT c.*,COUNT(p.product_id) AS product_count FROM categories c LEFT JOIN products p ON p.category_id=c.category_id GROUP BY c.category_id ORDER BY c.category_name')->fetchAll();
            $id = (int)($_GET['edit'] ?? 0);
            if ($id) {
                $stmt = $pdo->prepare('SELECT * FROM categories WHERE category_id=?');
                $stmt->execute([$id]);
                $data['edit'] = $stmt->fetch();
            }
            break;

        case 'suppliers':
            $data['rows'] = $pdo->query('SELECT s.*,COUNT(DISTINCT sp.product_id) AS product_count,COUNT(DISTINCT pu.purchase_id) AS purchase_count FROM suppliers s LEFT JOIN supplier_products sp ON sp.supplier_id=s.supplier_id LEFT JOIN purchases pu ON pu.supplier_id=s.supplier_id GROUP BY s.supplier_id ORDER BY s.supplier_name')->fetchAll();
            $id = (int)($_GET['edit'] ?? 0);
            if ($id) {
                $stmt = $pdo->prepare('SELECT * FROM suppliers WHERE supplier_id=?');
                $stmt->execute([$id]);
                $data['edit'] = $stmt->fetch();
            }
            break;

        case 'customers':
            $data['rows'] = $pdo->query('SELECT c.*,COUNT(DISTINCT s.sale_id) AS sale_count FROM customers c LEFT JOIN sales s ON s.customer_id=c.customer_id GROUP BY c.customer_id ORDER BY c.customer_name')->fetchAll();
            $id = (int)($_GET['edit'] ?? 0);
            if ($id) {
                $stmt = $pdo->prepare('SELECT * FROM customers WHERE customer_id=?');
                $stmt->execute([$id]);
                $data['edit'] = $stmt->fetch();
            }
            break;

        case 'inventory':
            // Odoo-style stock view: On Hand, Incoming (draft purchases), Reserved (draft sales), Forecasted
            $data['rows'] = $pdo->query("
                SELECT p.product_id, p.sku, p.product_name, p.minimum_stock, i.quantity, i.updated_at,
                       COALESCE(inc.qty, 0) AS incoming_qty,
                       COALESCE(res.qty, 0) AS reserved_qty
                FROM products p
                JOIN inventory i ON i.product_id = p.product_id
                LEFT JOIN (
                    SELECT pi.product_id, SUM(pi.quantity) AS qty
                    FROM purchase_items pi JOIN purchases pu ON pu.purchase_id = pi.purchase_id
                    WHERE pu.status = 'draft' GROUP BY pi.product_id
                ) inc ON inc.product_id = p.product_id
                LEFT JOIN (
                    SELECT si.product_id, SUM(si.quantity) AS qty
                    FROM sale_items si JOIN sales sa ON sa.sale_id = si.sale_id
                    WHERE sa.status = 'draft' GROUP BY si.product_id
                ) res ON res.product_id = p.product_id
                WHERE p.status = 'active'
                ORDER BY (i.quantity <= p.minimum_stock) DESC, p.product_name
            ")->fetchAll();
            $data['products'] = $pdo->query("SELECT product_id,sku,product_name FROM products WHERE status='active' ORDER BY product_name")->fetchAll();
            break;

        case 'purchases':
            $status = trim((string)($_GET['status'] ?? ''));
            $q = trim((string)($_GET['q'] ?? ''));
            $sql = 'SELECT p.purchase_id,p.purchase_date,p.status,p.received_at,p.notes,s.supplier_name,u.full_name,COALESCE(li.line_count,0) AS line_count,COALESCE(li.total,0) AS total FROM purchases p JOIN suppliers s ON s.supplier_id=p.supplier_id JOIN users u ON u.user_id=p.user_id LEFT JOIN (SELECT purchase_id,COUNT(*) AS line_count,SUM(quantity*unit_price) AS total FROM purchase_items GROUP BY purchase_id) li ON li.purchase_id=p.purchase_id WHERE 1=1';
            $params = [];
            if (in_array($status, ['draft', 'received', 'cancelled'], true)) {
                $sql .= ' AND p.status = ?';
                $params[] = $status;
            }
            if ($q !== '') {
                $sql .= ' AND (CAST(p.purchase_id AS CHAR) LIKE ? OR s.supplier_name LIKE ?)';
                $like = '%' . $q . '%';
                $params[] = $like;
                $params[] = $like;
            }
            $sql .= ' ORDER BY p.purchase_id DESC LIMIT 200';
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $data['rows'] = $stmt->fetchAll();
            $data['counts'] = $pdo->query("SELECT status, COUNT(*) AS cnt FROM purchases GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
            if ($isAdmin) {
                $data['total_spend'] = (float)$pdo->query("SELECT COALESCE(SUM(pi.quantity*pi.unit_price),0) FROM purchases p JOIN purchase_items pi ON pi.purchase_id=p.purchase_id WHERE p.status='received'")->fetchColumn();
            }
            $data['suppliers'] = $pdo->query("SELECT supplier_id,supplier_name FROM suppliers WHERE status='active' ORDER BY supplier_name")->fetchAll();
            break;

        case 'sales':
            $status = trim((string)($_GET['status'] ?? ''));
            $q = trim((string)($_GET['q'] ?? ''));
            $sql = "SELECT s.sale_id,s.sale_date,s.status,s.completed_at,s.notes,s.user_id,COALESCE(c.customer_name,'Walk-in') AS customer,u.full_name,COALESCE(li.line_count,0) AS line_count,COALESCE(li.total,0) AS total FROM sales s LEFT JOIN customers c ON c.customer_id=s.customer_id JOIN users u ON u.user_id=s.user_id LEFT JOIN (SELECT sale_id,COUNT(*) AS line_count,SUM(quantity*unit_price) AS total FROM sale_items GROUP BY sale_id) li ON li.sale_id=s.sale_id WHERE 1=1";
            $params = [];
            if (in_array($status, ['draft', 'completed', 'cancelled'], true)) {
                $sql .= ' AND s.status = ?';
                $params[] = $status;
            }
            if ($q !== '') {
                $sql .= " AND (CAST(s.sale_id AS CHAR) LIKE ? OR COALESCE(c.customer_name,'Walk-in') LIKE ?)";
                $like = '%' . $q . '%';
                $params[] = $like;
                $params[] = $like;
            }
            $sql .= ' ORDER BY s.sale_id DESC LIMIT 200';
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $data['rows'] = $stmt->fetchAll();
            $data['counts'] = $pdo->query("SELECT status, COUNT(*) AS cnt FROM sales GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
            if ($isAdmin) {
                $data['total_revenue'] = (float)$pdo->query("SELECT COALESCE(SUM(si.quantity*si.unit_price),0) FROM sales s JOIN sale_items si ON si.sale_id=s.sale_id WHERE s.status='completed'")->fetchColumn();
            } else {
                $stmt = $pdo->prepare("SELECT COALESCE(SUM(si.quantity*si.unit_price),0) FROM sales s JOIN sale_items si ON si.sale_id=s.sale_id WHERE s.status='completed' AND s.user_id=? AND DATE(s.sale_date)=CURDATE()");
                $stmt->execute([$currentUserId]);
                $data['my_today_revenue'] = (float)$stmt->fetchColumn();
            }
            $data['customers'] = $pdo->query("SELECT customer_id,customer_name FROM customers WHERE status='active' ORDER BY customer_name")->fetchAll();
            $data['sellable_products'] = (int)$pdo->query("SELECT COUNT(*) FROM products p JOIN inventory i ON i.product_id=p.product_id WHERE p.status='active' AND i.quantity>0")->fetchColumn();
            break;

        case 'transactions':
            $type = trim((string)($_GET['type'] ?? ''));
            $sql = 'SELECT t.*,p.sku,p.product_name,u.full_name FROM stock_transactions t JOIN products p ON p.product_id=t.product_id JOIN users u ON u.user_id=t.user_id';
            $params = [];
            if (in_array($type, ['purchase_in', 'sale_out', 'adjustment_in', 'adjustment_out', 'reversal_in', 'reversal_out'], true)) {
                $sql .= ' WHERE t.transaction_type = ?';
                $params[] = $type;
            }
            $sql .= ' ORDER BY t.transaction_date DESC,t.transaction_id DESC LIMIT 500';
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $data['rows'] = $stmt->fetchAll();
            break;

        case 'users':
            $data['rows'] = $pdo->query('SELECT user_id,full_name,email,role,status,created_at FROM users ORDER BY created_at DESC')->fetchAll();
            break;

        case 'reports':
            $report = (string)($_GET['report'] ?? 'low-stock');
            $reports = [
                'inventory' => ['Complete inventory', 'SELECT p.sku,p.product_name,c.category_name,i.quantity,p.minimum_stock,p.selling_price FROM products p JOIN categories c ON c.category_id=p.category_id JOIN inventory i ON i.product_id=p.product_id ORDER BY p.product_name'],
                'low-stock' => ['Low-stock products', 'SELECT * FROM low_stock_products ORDER BY quantity ASC'],
                'top-products' => ['Top-selling products', "SELECT p.sku,p.product_name,SUM(si.quantity) units_sold,SUM(si.quantity*si.unit_price) revenue FROM sale_items si JOIN sales s ON s.sale_id=si.sale_id JOIN products p ON p.product_id=si.product_id WHERE s.status='completed' GROUP BY p.product_id,p.sku,p.product_name ORDER BY units_sold DESC LIMIT 10"],
                'monthly-sales' => ['Monthly sales', "SELECT DATE_FORMAT(s.sale_date,'%Y-%m') month,SUM(si.quantity*si.unit_price) revenue,COUNT(DISTINCT s.sale_id) orders FROM sales s JOIN sale_items si ON si.sale_id=s.sale_id WHERE s.status='completed' GROUP BY DATE_FORMAT(s.sale_date,'%Y-%m') ORDER BY month DESC LIMIT 24"],
                'monthly-purchases' => ['Monthly purchases', "SELECT DATE_FORMAT(p.purchase_date,'%Y-%m') month,SUM(pi.quantity*pi.unit_price) spend,COUNT(DISTINCT p.purchase_id) purchases FROM purchases p JOIN purchase_items pi ON pi.purchase_id=p.purchase_id WHERE p.status='received' GROUP BY DATE_FORMAT(p.purchase_date,'%Y-%m') ORDER BY month DESC LIMIT 24"],
                'supplier-history' => ['Supplier purchase history', "SELECT su.supplier_name,p.purchase_id,p.purchase_date,p.status,COALESCE(SUM(pi.quantity*pi.unit_price),0) total FROM suppliers su JOIN purchases p ON p.supplier_id=su.supplier_id LEFT JOIN purchase_items pi ON pi.purchase_id=p.purchase_id GROUP BY su.supplier_id,p.purchase_id ORDER BY p.purchase_date DESC"],
                'category-sales' => ['Category-wise sales', "SELECT c.category_name,SUM(si.quantity) units_sold,SUM(si.quantity*si.unit_price) revenue FROM categories c JOIN products p ON p.category_id=c.category_id JOIN sale_items si ON si.product_id=p.product_id JOIN sales s ON s.sale_id=si.sale_id WHERE s.status='completed' GROUP BY c.category_id,c.category_name ORDER BY revenue DESC"],
                'never-sold' => ['Products never sold', "SELECT p.sku,p.product_name FROM products p WHERE NOT EXISTS (SELECT 1 FROM sale_items si JOIN sales s ON s.sale_id=si.sale_id WHERE si.product_id=p.product_id AND s.status='completed') ORDER BY p.product_name"],
                'valuation' => ['Inventory valuation', 'SELECT * FROM inventory_valuation ORDER BY stock_value DESC'],
                'movements' => ['Stock movement history', 'SELECT t.transaction_id,p.sku,p.product_name,t.transaction_type,t.quantity,t.transaction_date,u.full_name,t.remarks FROM stock_transactions t JOIN products p ON p.product_id=t.product_id JOIN users u ON u.user_id=t.user_id ORDER BY t.transaction_date DESC LIMIT 500'],
                'above-average' => ['Above-average selling price', 'SELECT sku,product_name,selling_price FROM products WHERE selling_price>(SELECT AVG(selling_price) FROM products) ORDER BY selling_price DESC'],
            ];
            if (!isset($reports[$report])) $report = 'low-stock';
            $data['reports'] = $reports;
            $data['report'] = $report;
            $data['rows'] = $pdo->query($reports[$report][1])->fetchAll();
            break;

        default:
            if (preg_match('/^(purchase|sale)-(\d+)$/', $page, $m)) {
                $kind = $m[1];
                $id = (int)$m[2];
                $data['kind'] = $kind;
                $data['id'] = $id;
                if ($kind === 'purchase') {
                    $stmt = $pdo->prepare('SELECT p.*,s.supplier_name FROM purchases p JOIN suppliers s ON s.supplier_id=p.supplier_id WHERE p.purchase_id=?');
                } else {
                    $stmt = $pdo->prepare('SELECT s.*,COALESCE(c.customer_name,"Walk-in") customer_name FROM sales s LEFT JOIN customers c ON c.customer_id=s.customer_id WHERE s.sale_id=?');
                }
                $stmt->execute([$id]);
                $data['order'] = $stmt->fetch();
                if (!$data['order']) { http_response_code(404); exit('Order not found.'); }
                if ($kind === 'purchase') {
                    $stmt = $pdo->prepare('SELECT pi.*,p.sku,p.product_name FROM purchase_items pi JOIN products p ON p.product_id=pi.product_id WHERE pi.purchase_id=? ORDER BY p.product_name');
                } else {
                    $stmt = $pdo->prepare('SELECT si.*,p.sku,p.product_name,i.quantity available FROM sale_items si JOIN products p ON p.product_id=si.product_id JOIN inventory i ON i.product_id=p.product_id WHERE si.sale_id=? ORDER BY p.product_name');
                }
                $stmt->execute([$id]);
                $data['items'] = $stmt->fetchAll();
                $data['total'] = array_sum(array_map(fn($x) => (float)$x['quantity'] * (float)$x['unit_price'], $data['items']));
                if ($kind === 'purchase') {
                    $stmt = $pdo->prepare("SELECT p.product_id,p.sku,p.product_name,sp.supplier_price AS purchase_price,p.selling_price FROM products p JOIN supplier_products sp ON sp.product_id=p.product_id JOIN purchases pu ON pu.supplier_id=sp.supplier_id WHERE pu.purchase_id=? AND p.status='active' ORDER BY p.product_name");
                    $stmt->execute([$id]);
                    $data['products'] = $stmt->fetchAll();
                } else {
                    $data['products'] = $pdo->query("SELECT p.product_id,p.sku,p.product_name,p.purchase_price,p.selling_price,i.quantity AS available FROM products p JOIN inventory i ON i.product_id=p.product_id WHERE p.status='active' ORDER BY p.product_name")->fetchAll();
                }
            }
    }
} catch (Throwable $exception) {
    error_log('Page load failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Unable to load this page. Check the database setup.');
}
$flash = take_flash();
require dirname(__DIR__) . '/app/views/layout.php';
