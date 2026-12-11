<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

try {
    $q = trim((string)($_GET['q'] ?? ''));
    $like = '%' . $q . '%';
    $user = current_user();
    $isLoggedIn = $user !== null;
    $isAdmin = is_admin();
    $results = [];

    // 1. Products (public)
    $stmt = $pdo->prepare("
        SELECT p.product_id, p.sku, p.product_name, p.selling_price, i.quantity
        FROM products p
        JOIN inventory i ON i.product_id = p.product_id
        WHERE (? = '' OR p.product_name LIKE ? OR p.sku LIKE ?)
        ORDER BY p.product_name LIMIT 6
    ");
    $stmt->execute([$q, $like, $like]);
    foreach ($stmt->fetchAll() as $r) {
        $results[] = [
            'group' => 'Products',
            'title' => $r['product_name'],
            'subtitle' => $r['sku'] . ' · ' . (int)$r['quantity'] . ' on hand · ₹' . number_format((float)$r['selling_price'], 2),
            'action' => 'drawer',
            'id' => (int)$r['product_id'],
            'url' => 'index.php?page=products&q=' . rawurlencode($r['sku']),
        ];
    }

    if ($isLoggedIn) {
        // 2. Customers
        $stmt = $pdo->prepare("
            SELECT customer_id, customer_name, phone, email
            FROM customers
            WHERE (? = '' OR customer_name LIKE ? OR phone LIKE ? OR email LIKE ?)
            ORDER BY customer_name LIMIT 4
        ");
        $stmt->execute([$q, $like, $like, $like]);
        foreach ($stmt->fetchAll() as $r) {
            $results[] = [
                'group' => 'Customers',
                'title' => $r['customer_name'],
                'subtitle' => trim(($r['phone'] ?? '') . ' ' . ($r['email'] ?? '')) ?: 'Customer',
                'action' => 'link',
                'url' => 'index.php?page=customers&edit=' . (int)$r['customer_id'],
            ];
        }

        // 3. Sales (Invoices)
        $stmt = $pdo->prepare("
            SELECT s.sale_id, s.status, s.sale_date, COALESCE(c.customer_name, 'Walk-in') AS customer_name
            FROM sales s
            LEFT JOIN customers c ON c.customer_id = s.customer_id
            WHERE (? = '' OR CAST(s.sale_id AS CHAR) LIKE ? OR c.customer_name LIKE ?)
            ORDER BY s.sale_id DESC LIMIT 4
        ");
        $stmt->execute([$q, $like, $like]);
        foreach ($stmt->fetchAll() as $r) {
            $results[] = [
                'group' => 'Sales / Invoices',
                'title' => 'Sale #' . $r['sale_id'] . ' · ' . $r['customer_name'],
                'subtitle' => ucfirst($r['status']) . ' · ' . date('d M Y', strtotime($r['sale_date'])),
                'action' => 'link',
                'url' => 'index.php?page=sale-' . (int)$r['sale_id'],
            ];
        }

        // 4. Purchases
        $stmt = $pdo->prepare("
            SELECT p.purchase_id, p.status, p.purchase_date, s.supplier_name
            FROM purchases p
            JOIN suppliers s ON s.supplier_id = p.supplier_id
            WHERE (? = '' OR CAST(p.purchase_id AS CHAR) LIKE ? OR s.supplier_name LIKE ?)
            ORDER BY p.purchase_id DESC LIMIT 4
        ");
        $stmt->execute([$q, $like, $like]);
        foreach ($stmt->fetchAll() as $r) {
            $results[] = [
                'group' => 'Purchases',
                'title' => 'Purchase #' . $r['purchase_id'] . ' · ' . $r['supplier_name'],
                'subtitle' => ucfirst($r['status']) . ' · ' . date('d M Y', strtotime($r['purchase_date'])),
                'action' => 'link',
                'url' => 'index.php?page=purchase-' . (int)$r['purchase_id'],
            ];
        }

        // 5. Stock Transactions
        $stmt = $pdo->prepare("
            SELECT t.transaction_id, t.transaction_type, t.quantity, t.remarks, p.product_name, p.sku
            FROM stock_transactions t
            JOIN products p ON p.product_id = t.product_id
            WHERE (? = '' OR p.product_name LIKE ? OR p.sku LIKE ? OR t.remarks LIKE ?)
            ORDER BY t.transaction_id DESC LIMIT 4
        ");
        $stmt->execute([$q, $like, $like, $like]);
        foreach ($stmt->fetchAll() as $r) {
            $results[] = [
                'group' => 'Transactions',
                'title' => '#' . $r['transaction_id'] . ' ' . $r['product_name'],
                'subtitle' => str_replace('_', ' ', $r['transaction_type']) . ' (' . (int)$r['quantity'] . ') · ' . ($r['remarks'] ?? ''),
                'action' => 'link',
                'url' => 'index.php?page=transactions',
            ];
        }
    }

    if ($isAdmin) {
        // 6. Suppliers (admin)
        $stmt = $pdo->prepare("
            SELECT supplier_id, supplier_name, email, phone
            FROM suppliers
            WHERE (? = '' OR supplier_name LIKE ? OR email LIKE ?)
            ORDER BY supplier_name LIMIT 4
        ");
        $stmt->execute([$q, $like, $like]);
        foreach ($stmt->fetchAll() as $r) {
            $results[] = [
                'group' => 'Suppliers',
                'title' => $r['supplier_name'],
                'subtitle' => trim(($r['phone'] ?? '') . ' ' . ($r['email'] ?? '')) ?: 'Supplier',
                'action' => 'link',
                'url' => 'index.php?page=suppliers&edit=' . (int)$r['supplier_id'],
            ];
        }
    }

    echo json_encode(['results' => $results], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    error_log('Global search failed: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Search unavailable']);
}
