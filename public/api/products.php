<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
require_api_login();
try {
    $q = trim((string)($_GET['q'] ?? ''));
    $cat = (int)($_GET['cat'] ?? 0);
    $status = trim((string)($_GET['status'] ?? ''));
    $canEdit = is_admin();

    $priceCols = $canEdit ? 'p.purchase_price,p.selling_price' : 'p.selling_price';
    $sql = "SELECT p.product_id,p.sku,p.product_name,p.description,{$priceCols},p.minimum_stock,p.status,c.category_name,i.quantity FROM products p JOIN categories c ON c.category_id=p.category_id JOIN inventory i ON i.product_id=p.product_id WHERE 1=1";
    $params = [];
    if ($q !== '') {
        $sql .= ' AND (p.product_name LIKE ? OR p.sku LIKE ?)';
        $like = '%' . $q . '%';
        $params[] = $like;
        $params[] = $like;
    }
    if ($cat > 0) {
        $sql .= ' AND p.category_id = ?';
        $params[] = $cat;
    }
    if ($status === 'active' || $status === 'inactive') {
        $sql .= ' AND p.status = ?';
        $params[] = $status;
    } elseif ($status === 'low') {
        $sql .= " AND p.status = 'active' AND i.quantity <= p.minimum_stock";
    }
    $sql .= ' ORDER BY p.product_name LIMIT 100';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    echo json_encode(['rows' => $stmt->fetchAll(), 'can_edit' => $canEdit], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    error_log('Product search failed: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Search unavailable']);
}
