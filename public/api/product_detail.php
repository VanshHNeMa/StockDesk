<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
require_api_login();

try {
    $isAdmin = is_admin();
    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid product ID']);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT p.*, c.category_name, i.quantity, i.updated_at AS stock_updated_at,
               COALESCE((SELECT SUM(pi.quantity) FROM purchase_items pi JOIN purchases pu ON pu.purchase_id = pi.purchase_id WHERE pi.product_id = p.product_id AND pu.status = 'draft'), 0) AS incoming_qty,
               COALESCE((SELECT SUM(si.quantity) FROM sale_items si JOIN sales sa ON sa.sale_id = si.sale_id WHERE si.product_id = p.product_id AND sa.status = 'draft'), 0) AS reserved_qty
        FROM products p
        JOIN categories c ON c.category_id = p.category_id
        JOIN inventory i ON i.product_id = p.product_id
        WHERE p.product_id = ?
        LIMIT 1
    ");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if (!$product) {
        http_response_code(404);
        echo json_encode(['error' => 'Product not found']);
        exit;
    }
    if (!$isAdmin) {
        unset($product['purchase_price']);
    }

    $supSelect = $isAdmin
        ? 's.supplier_id, s.supplier_name, s.phone, s.email, sp.supplier_price'
        : 's.supplier_id, s.supplier_name, s.phone, s.email';
    $supStmt = $pdo->prepare("
        SELECT {$supSelect}
        FROM supplier_products sp
        JOIN suppliers s ON s.supplier_id = sp.supplier_id
        WHERE sp.product_id = ?
        ORDER BY s.supplier_name
    ");
    $supStmt->execute([$id]);
    $suppliers = $supStmt->fetchAll();

    $purchases = [];
    $purSelect = $isAdmin
        ? 'pu.purchase_id, pu.purchase_date, pu.status, pi.quantity, pi.unit_price, s.supplier_name'
        : 'pu.purchase_id, pu.purchase_date, pu.status, pi.quantity, s.supplier_name';
    $purStmt = $pdo->prepare("
        SELECT {$purSelect}
        FROM purchase_items pi
        JOIN purchases pu ON pu.purchase_id = pi.purchase_id
        JOIN suppliers s ON s.supplier_id = pu.supplier_id
        WHERE pi.product_id = ?
        ORDER BY pu.purchase_date DESC, pu.purchase_id DESC
        LIMIT 8
    ");
    $purStmt->execute([$id]);
    $purchases = $purStmt->fetchAll();

    $movStmt = $pdo->prepare("
        SELECT t.transaction_id, t.transaction_type, t.quantity, t.transaction_date, t.remarks, u.full_name
        FROM stock_transactions t
        JOIN users u ON u.user_id = t.user_id
        WHERE t.product_id = ?
        ORDER BY t.transaction_date DESC, t.transaction_id DESC
        LIMIT 12
    ");
    $movStmt->execute([$id]);
    $movements = $movStmt->fetchAll();

    echo json_encode([
        'product' => $product,
        'suppliers' => $suppliers,
        'purchases' => $purchases,
        'movements' => $movements,
        'can_edit' => $isAdmin,
        'is_logged_in' => true,
    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    error_log('Product detail failed: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Unable to load product details']);
}
