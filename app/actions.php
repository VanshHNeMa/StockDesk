<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed'); }
verify_csrf();
$action = (string)($_POST['action'] ?? '');
$userId = (int)current_user()['user_id'];

try {
    switch ($action) {
        case 'save_product':
            require_role('admin');
            $id = (int)($_POST['product_id'] ?? 0);
            $data = [
                post_int('category_id'),
                post_string('sku', 50),
                post_string('product_name', 150),
                post_string('description', 5000, false),
                post_money('purchase_price'),
                post_money('selling_price'),
                post_int('minimum_stock', 0),
            ];
            if ($id) {
                $pdo->prepare('UPDATE products SET category_id=?,sku=?,product_name=?,description=?,purchase_price=?,selling_price=?,minimum_stock=? WHERE product_id=?')
                    ->execute([...$data, $id]);
            } else {
                $pdo->prepare('INSERT INTO products(category_id,sku,product_name,description,purchase_price,selling_price,minimum_stock) VALUES(?,?,?,?,?,?,?)')
                    ->execute($data);
                $id = (int)$pdo->lastInsertId();
            }
            $supplierId = (int)($_POST['supplier_id'] ?? 0);
            if ($supplierId > 0) {
                $price = post_money('supplier_price');
                $pdo->prepare('INSERT INTO supplier_products(supplier_id,product_id,supplier_price) VALUES(?,?,?) ON DUPLICATE KEY UPDATE supplier_price=VALUES(supplier_price)')
                    ->execute([$supplierId, $id, $price]);
            }
            flash('Product saved.');
            redirect('products');

        case 'unlink_supplier_product':
            require_role('admin');
            $productId = post_int('product_id');
            $supplierId = post_int('supplier_id');
            $pdo->prepare('DELETE FROM supplier_products WHERE product_id=? AND supplier_id=?')->execute([$productId, $supplierId]);
            flash('Supplier mapping removed.');
            redirect('products');

        case 'toggle_product':
            require_role('admin');
            $id = post_int('product_id');
            $pdo->prepare("UPDATE products SET status=IF(status='active','inactive','active') WHERE product_id=?")->execute([$id]);
            flash('Product status updated.');
            redirect('products');

        case 'delete_product':
            require_role('admin');
            $id = post_int('product_id');
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT quantity FROM inventory WHERE product_id=? FOR UPDATE');
            $stmt->execute([$id]);
            $qty = $stmt->fetchColumn();
            if ($qty !== false && (int)$qty > 0) {
                throw new InvalidArgumentException('Cannot delete a product with stock on hand (' . (int)$qty . ' units). Deactivate it instead.');
            }
            $checks = [
                'purchase_items' => 'SELECT 1 FROM purchase_items WHERE product_id=? LIMIT 1',
                'sale_items' => 'SELECT 1 FROM sale_items WHERE product_id=? LIMIT 1',
                'stock_transactions' => 'SELECT 1 FROM stock_transactions WHERE product_id=? LIMIT 1',
            ];
            foreach ($checks as $sql) {
                $c = $pdo->prepare($sql);
                $c->execute([$id]);
                if ($c->fetchColumn()) {
                    throw new InvalidArgumentException('Cannot delete a product that has order or movement history. Deactivate it to archive it safely.');
                }
            }
            $pdo->prepare('DELETE FROM supplier_products WHERE product_id=?')->execute([$id]);
            $pdo->prepare('DELETE FROM inventory WHERE product_id=?')->execute([$id]);
            $del = $pdo->prepare('DELETE FROM products WHERE product_id=?');
            $del->execute([$id]);
            if ($del->rowCount() !== 1) throw new InvalidArgumentException('Product not found.');
            $pdo->commit();
            flash('Product permanently deleted.');
            redirect('products');

        case 'save_category':
            require_role('admin');
            $id = (int)($_POST['category_id'] ?? 0);
            $values = [post_string('category_name', 100), post_string('description', 5000, false)];
            if ($id) {
                $pdo->prepare('UPDATE categories SET category_name=?,description=? WHERE category_id=?')->execute([...$values, $id]);
            } else {
                $pdo->prepare('INSERT INTO categories(category_name,description) VALUES(?,?)')->execute($values);
            }
            flash('Category saved.');
            redirect('categories');

        case 'toggle_category':
            require_role('admin');
            $pdo->prepare("UPDATE categories SET status=IF(status='active','inactive','active') WHERE category_id=?")->execute([post_int('category_id')]);
            flash('Category status updated.');
            redirect('categories');

        case 'delete_category':
            require_role('admin');
            $id = post_int('category_id');
            $c = $pdo->prepare('SELECT 1 FROM products WHERE category_id=? LIMIT 1');
            $c->execute([$id]);
            if ($c->fetchColumn()) throw new InvalidArgumentException('Cannot delete a category that still has products. Reassign or deactivate it instead.');
            $pdo->prepare('DELETE FROM categories WHERE category_id=?')->execute([$id]);
            flash('Category deleted.');
            redirect('categories');

        case 'save_supplier':
            require_role('admin');
            $id = (int)($_POST['supplier_id'] ?? 0);
            $email = post_string('email', 190, false);
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Enter a valid supplier email.');
            $values = [post_string('supplier_name', 120), $email ?: null, post_string('phone', 30, false), post_string('address', 3000, false)];
            if ($id) {
                $pdo->prepare('UPDATE suppliers SET supplier_name=?,email=?,phone=?,address=? WHERE supplier_id=?')->execute([...$values, $id]);
            } else {
                $pdo->prepare('INSERT INTO suppliers(supplier_name,email,phone,address) VALUES(?,?,?,?)')->execute($values);
            }
            flash('Supplier saved.');
            redirect('suppliers');

        case 'toggle_supplier':
            require_role('admin');
            $pdo->prepare("UPDATE suppliers SET status=IF(status='active','inactive','active') WHERE supplier_id=?")->execute([post_int('supplier_id')]);
            flash('Supplier status updated.');
            redirect('suppliers');

        case 'delete_supplier':
            require_role('admin');
            $id = post_int('supplier_id');
            $c = $pdo->prepare('SELECT 1 FROM purchases WHERE supplier_id=? LIMIT 1');
            $c->execute([$id]);
            if ($c->fetchColumn()) throw new InvalidArgumentException('Cannot delete a supplier with existing purchase orders. Deactivate it instead.');
            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM supplier_products WHERE supplier_id=?')->execute([$id]);
            $pdo->prepare('DELETE FROM suppliers WHERE supplier_id=?')->execute([$id]);
            $pdo->commit();
            flash('Supplier deleted.');
            redirect('suppliers');

        case 'save_customer':
            $id = (int)($_POST['customer_id'] ?? 0);
            $email = post_string('email', 190, false);
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Enter a valid customer email.');
            $values = [post_string('customer_name', 120), $email ?: null, post_string('phone', 30, false), post_string('address', 3000, false)];
            if ($id) {
                $pdo->prepare('UPDATE customers SET customer_name=?,email=?,phone=?,address=? WHERE customer_id=?')->execute([...$values, $id]);
            } else {
                $pdo->prepare('INSERT INTO customers(customer_name,email,phone,address) VALUES(?,?,?,?)')->execute($values);
            }
            flash('Customer saved.');
            redirect('customers');

        case 'toggle_customer':
            $pdo->prepare("UPDATE customers SET status=IF(status='active','inactive','active') WHERE customer_id=?")->execute([post_int('customer_id')]);
            flash('Customer status updated.');
            redirect('customers');

        case 'delete_customer':
            $id = post_int('customer_id');
            $c = $pdo->prepare('SELECT 1 FROM sales WHERE customer_id=? LIMIT 1');
            $c->execute([$id]);
            if ($c->fetchColumn()) throw new InvalidArgumentException('Cannot delete a customer with existing sales. Deactivate them instead.');
            $pdo->prepare('DELETE FROM customers WHERE customer_id=?')->execute([$id]);
            flash('Customer deleted.');
            redirect('customers');

        case 'create_user':
            require_role('admin');
            $name = post_string('full_name', 100);
            $email = post_string('email', 190);
            $password = (string)($_POST['password'] ?? '');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Enter a valid email.');
            if (strlen($password) < MIN_PASSWORD_LENGTH) throw new InvalidArgumentException('Use a password with at least ' . MIN_PASSWORD_LENGTH . ' characters.');
            $role = (string)($_POST['role'] ?? 'staff');
            if (!in_array($role, ['admin', 'staff'], true)) throw new InvalidArgumentException('Invalid role.');
            $pdo->prepare('INSERT INTO users(full_name,email,password_hash,role) VALUES(?,?,?,?)')
                ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
            flash('User account created.');
            redirect('users');

        case 'toggle_user':
            require_role('admin');
            $target = post_int('user_id');
            if ($target === $userId) throw new InvalidArgumentException('You cannot deactivate your own account.');
            $pdo->prepare("UPDATE users SET status=IF(status='active','inactive','active') WHERE user_id=?")->execute([$target]);
            flash('User status updated.');
            redirect('users');

        case 'toggle_user_role':
            require_role('admin');
            $target = post_int('user_id');
            if ($target === $userId) throw new InvalidArgumentException('You cannot change your own role.');
            $pdo->prepare("UPDATE users SET role=IF(role='admin','staff','admin') WHERE user_id=?")->execute([$target]);
            flash('User role updated.');
            redirect('users');

        case 'delete_user':
            require_role('admin');
            $target = post_int('user_id');
            if ($target === $userId) throw new InvalidArgumentException('You cannot delete your own account.');
            foreach (['purchases', 'sales', 'stock_transactions'] as $tbl) {
                $c = $pdo->prepare("SELECT 1 FROM {$tbl} WHERE user_id=? LIMIT 1");
                $c->execute([$target]);
                if ($c->fetchColumn()) throw new InvalidArgumentException('Cannot delete a user who has recorded orders or stock movements. Deactivate them instead.');
            }
            $pdo->prepare('DELETE FROM users WHERE user_id=?')->execute([$target]);
            flash('User deleted.');
            redirect('users');

        case 'create_purchase':
            $supplier = post_int('supplier_id');
            $stmt = $pdo->prepare("INSERT INTO purchases(supplier_id,user_id,status,notes) SELECT supplier_id,?,'draft',? FROM suppliers WHERE supplier_id=? AND status='active'");
            $stmt->execute([$userId, post_string('notes', 3000, false), $supplier]);
            if ($stmt->rowCount() !== 1) throw new InvalidArgumentException('Select an active supplier.');
            $id = (int)$pdo->lastInsertId();
            flash('Draft purchase created. Add products, then receive it.');
            redirect('purchase-' . $id);

        case 'add_purchase_item':
            $purchase = post_int('purchase_id');
            $product = post_int('product_id');
            $qty = post_int('quantity');
            $price = post_money('unit_price');
            $stmt = $pdo->prepare("SELECT p.supplier_id FROM purchases p JOIN supplier_products sp ON sp.supplier_id=p.supplier_id WHERE p.purchase_id=? AND p.status='draft' AND sp.product_id=?");
            $stmt->execute([$purchase, $product]);
            if (!$stmt->fetch()) throw new InvalidArgumentException('Purchase must be draft and product must be linked to its supplier.');
            $pdo->prepare('INSERT INTO purchase_items(purchase_id,product_id,quantity,unit_price) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE quantity=quantity+VALUES(quantity),unit_price=VALUES(unit_price)')
                ->execute([$purchase, $product, $qty, $price]);
            flash('Purchase line saved.');
            redirect('purchase-' . $purchase);

        case 'update_purchase_item':
            $purchase = post_int('purchase_id');
            $itemId = post_int('purchase_item_id');
            $qty = post_int('quantity');
            $price = post_money('unit_price');
            $stmt = $pdo->prepare("UPDATE purchase_items pi JOIN purchases p ON p.purchase_id=pi.purchase_id SET pi.quantity=?,pi.unit_price=? WHERE pi.purchase_item_id=? AND pi.purchase_id=? AND p.status='draft'");
            $stmt->execute([$qty, $price, $itemId, $purchase]);
            if ($stmt->rowCount() < 1) throw new InvalidArgumentException('Line item could not be updated (order may no longer be draft).');
            flash('Purchase line updated.');
            redirect('purchase-' . $purchase);

        case 'remove_purchase_item':
            $purchase = post_int('purchase_id');
            $itemId = post_int('purchase_item_id');
            $stmt = $pdo->prepare("DELETE pi FROM purchase_items pi JOIN purchases p ON p.purchase_id=pi.purchase_id WHERE pi.purchase_item_id=? AND pi.purchase_id=? AND p.status='draft'");
            $stmt->execute([$itemId, $purchase]);
            if ($stmt->rowCount() !== 1) throw new InvalidArgumentException('Line item could not be removed.');
            flash('Purchase line removed.');
            redirect('purchase-' . $purchase);

        case 'receive_purchase':
            $purchase = post_int('purchase_id');
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT purchase_id,status FROM purchases WHERE purchase_id=? FOR UPDATE');
            $stmt->execute([$purchase]);
            $header = $stmt->fetch();
            if (!$header || $header['status'] !== 'draft') throw new InvalidArgumentException('Only a draft purchase can be received.');
            $stmt = $pdo->prepare('SELECT pi.purchase_item_id,pi.product_id,pi.quantity FROM purchase_items pi WHERE pi.purchase_id=? ORDER BY pi.product_id FOR UPDATE');
            $stmt->execute([$purchase]);
            $items = $stmt->fetchAll();
            if (!$items) throw new InvalidArgumentException('Add at least one product before receiving the purchase.');
            foreach ($items as $item) {
                $pdo->prepare("INSERT INTO stock_transactions(product_id,user_id,purchase_item_id,transaction_type,quantity,remarks) VALUES(?,?,?,'purchase_in',?,'Purchase received')")
                    ->execute([$item['product_id'], $userId, $item['purchase_item_id'], $item['quantity']]);
            }
            $stmt = $pdo->prepare("UPDATE purchases SET status='received',received_at=NOW() WHERE purchase_id=? AND status='draft'");
            $stmt->execute([$purchase]);
            if ($stmt->rowCount() !== 1) throw new RuntimeException('Purchase state changed; no stock was committed.');
            $pdo->commit();
            flash('Purchase received and stock posted.');
            redirect('purchases');

        case 'create_sale':
            $customer = (int)($_POST['customer_id'] ?? 0);
            $customer = $customer ?: null;
            if ($customer) {
                $stmt = $pdo->prepare("SELECT customer_id FROM customers WHERE customer_id=? AND status='active'");
                $stmt->execute([$customer]);
                if (!$stmt->fetch()) throw new InvalidArgumentException('Select an active customer.');
            }
            $pdo->prepare("INSERT INTO sales(customer_id,user_id,status,notes) VALUES(?,?,'draft',?)")
                ->execute([$customer, $userId, post_string('notes', 3000, false)]);
            $id = (int)$pdo->lastInsertId();
            flash('Draft sale created. Add products, then complete it.');
            redirect('sale-' . $id);

        case 'add_sale_item':
            $sale = post_int('sale_id');
            $product = post_int('product_id');
            $qty = post_int('quantity');
            $stmt = $pdo->prepare("SELECT p.selling_price FROM products p JOIN sales s ON s.sale_id=? WHERE p.product_id=? AND p.status='active' AND s.status='draft'");
            $stmt->execute([$sale, $product]);
            $row = $stmt->fetch();
            if (!$row) throw new InvalidArgumentException('Sale must be draft and product must be active.');
            $raw = trim((string)($_POST['unit_price'] ?? ''));
            $price = $raw === '' ? number_format((float)$row['selling_price'], 2, '.', '') : post_money('unit_price');
            $pdo->prepare('INSERT INTO sale_items(sale_id,product_id,quantity,unit_price) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE quantity=quantity+VALUES(quantity),unit_price=VALUES(unit_price)')
                ->execute([$sale, $product, $qty, $price]);
            flash('Sale line saved.');
            redirect('sale-' . $sale);

        case 'update_sale_item':
            $sale = post_int('sale_id');
            $itemId = post_int('sale_item_id');
            $qty = post_int('quantity');
            $price = post_money('unit_price');
            $stmt = $pdo->prepare("UPDATE sale_items si JOIN sales s ON s.sale_id=si.sale_id SET si.quantity=?,si.unit_price=? WHERE si.sale_item_id=? AND si.sale_id=? AND s.status='draft'");
            $stmt->execute([$qty, $price, $itemId, $sale]);
            if ($stmt->rowCount() < 1) throw new InvalidArgumentException('Line item could not be updated.');
            flash('Sale line updated.');
            redirect('sale-' . $sale);

        case 'remove_sale_item':
            $sale = post_int('sale_id');
            $itemId = post_int('sale_item_id');
            $stmt = $pdo->prepare("DELETE si FROM sale_items si JOIN sales s ON s.sale_id=si.sale_id WHERE si.sale_item_id=? AND si.sale_id=? AND s.status='draft'");
            $stmt->execute([$itemId, $sale]);
            if ($stmt->rowCount() !== 1) throw new InvalidArgumentException('Line item could not be removed.');
            flash('Sale line removed.');
            redirect('sale-' . $sale);

        case 'complete_sale':
            $sale = post_int('sale_id');
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT sale_id,status FROM sales WHERE sale_id=? FOR UPDATE');
            $stmt->execute([$sale]);
            $header = $stmt->fetch();
            if (!$header || $header['status'] !== 'draft') throw new InvalidArgumentException('Only a draft sale can be completed.');
            $stmt = $pdo->prepare('SELECT si.sale_item_id,si.product_id,si.quantity,i.quantity AS available FROM sale_items si JOIN inventory i ON i.product_id=si.product_id WHERE si.sale_id=? ORDER BY si.product_id FOR UPDATE');
            $stmt->execute([$sale]);
            $items = $stmt->fetchAll();
            if (!$items) throw new InvalidArgumentException('Add at least one product before completing the sale.');
            foreach ($items as $item) {
                if ((int)$item['available'] < (int)$item['quantity']) {
                    throw new InvalidArgumentException('Insufficient stock for product ID ' . $item['product_id'] . '. Sale was not completed.');
                }
            }
            foreach ($items as $item) {
                $pdo->prepare("INSERT INTO stock_transactions(product_id,user_id,sale_item_id,transaction_type,quantity,remarks) VALUES(?,?,?,'sale_out',?,'Sale completed')")
                    ->execute([$item['product_id'], $userId, $item['sale_item_id'], $item['quantity']]);
            }
            $stmt = $pdo->prepare("UPDATE sales SET status='completed',completed_at=NOW() WHERE sale_id=? AND status='draft'");
            $stmt->execute([$sale]);
            if ($stmt->rowCount() !== 1) throw new RuntimeException('Sale state changed; no stock was committed.');
            $pdo->commit();
            flash('Sale completed and stock deducted.');
            redirect('sales');

        case 'adjust_stock':
            require_role('admin');
            $stmt = $pdo->prepare('CALL adjust_stock(?,?,?,?,?)');
            $stmt->execute([
                post_int('product_id'),
                $userId,
                post_int('quantity'),
                post_string('direction', 20),
                post_string('remarks', 255),
            ]);
            while ($stmt->nextRowset()) {}
            $stmt->closeCursor();
            flash('Stock adjustment recorded in the movement ledger.');
            redirect('inventory');

        case 'reverse_order':
            require_role('admin');
            $kind = (string)($_POST['kind'] ?? '');
            $id = post_int('order_id');
            if (!in_array($kind, ['purchase', 'sale'], true)) throw new InvalidArgumentException('Invalid order type.');
            $table = $kind === 'purchase' ? 'purchases' : 'sales';
            $key = $kind === 'purchase' ? 'purchase_id' : 'sale_id';
            $lineTable = $kind === 'purchase' ? 'purchase_items' : 'sale_items';
            $lineKey = $kind === 'purchase' ? 'purchase_item_id' : 'sale_item_id';
            $originalType = $kind === 'purchase' ? 'purchase_in' : 'sale_out';
            $reverseType = $kind === 'purchase' ? 'reversal_out' : 'reversal_in';
            $targetStatus = $kind === 'purchase' ? 'received' : 'completed';

            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT status FROM {$table} WHERE {$key}=? FOR UPDATE");
            $stmt->execute([$id]);
            $header = $stmt->fetch();
            if (!$header || $header['status'] !== $targetStatus) throw new InvalidArgumentException('Only a posted order can be reversed.');
            $stmt = $pdo->prepare("SELECT st.transaction_id,st.product_id,st.quantity FROM stock_transactions st JOIN {$lineTable} li ON li.{$lineKey}=st.{$lineKey} WHERE li.{$key}=? AND st.transaction_type=? ORDER BY st.product_id FOR UPDATE");
            $stmt->execute([$id, $originalType]);
            $moves = $stmt->fetchAll();
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$lineTable} WHERE {$key}=?");
            $stmt->execute([$id]);
            $lineCount = (int)$stmt->fetchColumn();
            if (!$moves || count($moves) !== $lineCount) throw new RuntimeException('Movement history is incomplete; reversal was stopped for review.');
            $stmt = $pdo->prepare("SELECT i.product_id FROM inventory i JOIN {$lineTable} li ON li.product_id=i.product_id WHERE li.{$key}=? ORDER BY i.product_id FOR UPDATE");
            $stmt->execute([$id]);
            $stmt->fetchAll();
            foreach ($moves as $move) {
                $pdo->prepare('INSERT INTO stock_transactions(product_id,user_id,reversal_of_transaction_id,transaction_type,quantity,remarks) VALUES(?,?,?,?,?,?)')
                    ->execute([$move['product_id'], $userId, $move['transaction_id'], $reverseType, $move['quantity'], ucfirst($kind) . ' cancellation reversal']);
            }
            $stmt = $pdo->prepare("UPDATE {$table} SET status='cancelled' WHERE {$key}=? AND status=?");
            $stmt->execute([$id, $targetStatus]);
            if ($stmt->rowCount() !== 1) throw new RuntimeException('Order status changed; reversal was rolled back.');
            $pdo->commit();
            flash(ucfirst($kind) . ' reversed; compensating stock movements were recorded.');
            redirect($kind === 'purchase' ? 'purchases' : 'sales');

        case 'cancel_draft':
            $kind = (string)($_POST['kind'] ?? '');
            $id = post_int('order_id');
            if ($kind === 'purchase') {
                $stmt = $pdo->prepare("UPDATE purchases SET status='cancelled' WHERE purchase_id=? AND status='draft'");
                $page = 'purchases';
            } elseif ($kind === 'sale') {
                $stmt = $pdo->prepare("UPDATE sales SET status='cancelled' WHERE sale_id=? AND status='draft'");
                $page = 'sales';
            } else {
                throw new InvalidArgumentException('Invalid order type.');
            }
            $stmt->execute([$id]);
            if ($stmt->rowCount() !== 1) throw new InvalidArgumentException('Only a draft order can be cancelled.');
            flash('Draft cancelled.');
            redirect($page);

        case 'delete_draft':
            $kind = (string)($_POST['kind'] ?? '');
            $id = post_int('order_id');
            if (!in_array($kind, ['purchase', 'sale'], true)) throw new InvalidArgumentException('Invalid order type.');
            $table = $kind === 'purchase' ? 'purchases' : 'sales';
            $key = $kind === 'purchase' ? 'purchase_id' : 'sale_id';
            $lineTable = $kind === 'purchase' ? 'purchase_items' : 'sale_items';
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT status FROM {$table} WHERE {$key}=? FOR UPDATE");
            $stmt->execute([$id]);
            $header = $stmt->fetch();
            if (!$header || $header['status'] !== 'draft') throw new InvalidArgumentException('Only draft orders can be deleted.');
            $pdo->prepare("DELETE FROM {$lineTable} WHERE {$key}=?")->execute([$id]);
            $pdo->prepare("DELETE FROM {$table} WHERE {$key}=?")->execute([$id]);
            $pdo->commit();
            flash('Draft order deleted.');
            redirect($kind === 'purchase' ? 'purchases' : 'sales');

        case 'duplicate_order':
            $kind = (string)($_POST['kind'] ?? '');
            $id = post_int('order_id');
            if (!in_array($kind, ['purchase', 'sale'], true)) throw new InvalidArgumentException('Invalid order type.');
            $pdo->beginTransaction();
            if ($kind === 'purchase') {
                $stmt = $pdo->prepare('SELECT supplier_id, notes FROM purchases WHERE purchase_id=?');
                $stmt->execute([$id]);
                $orig = $stmt->fetch();
                if (!$orig) throw new InvalidArgumentException('Order not found.');
                $pdo->prepare("INSERT INTO purchases(supplier_id,user_id,status,notes) VALUES(?,?,'draft',?)")
                    ->execute([$orig['supplier_id'], $userId, $orig['notes']]);
                $newId = (int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO purchase_items(purchase_id,product_id,quantity,unit_price) SELECT ?,product_id,quantity,unit_price FROM purchase_items WHERE purchase_id=?')
                    ->execute([$newId, $id]);
            } else {
                $stmt = $pdo->prepare('SELECT customer_id, notes FROM sales WHERE sale_id=?');
                $stmt->execute([$id]);
                $orig = $stmt->fetch();
                if (!$orig) throw new InvalidArgumentException('Order not found.');
                $pdo->prepare("INSERT INTO sales(customer_id,user_id,status,notes) VALUES(?,?,'draft',?)")
                    ->execute([$orig['customer_id'], $userId, $orig['notes']]);
                $newId = (int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO sale_items(sale_id,product_id,quantity,unit_price) SELECT ?,product_id,quantity,unit_price FROM sale_items WHERE sale_id=?')
                    ->execute([$newId, $id]);
            }
            $pdo->commit();
            flash('Order duplicated as a new draft.');
            redirect($kind . '-' . $newId);

        default:
            throw new InvalidArgumentException('Unknown operation.');
    }
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($exception instanceof PDOException) {
        error_log('Stock Management DB action failed: ' . $exception->getMessage());
        $message = str_contains($exception->getMessage(), 'Duplicate entry')
            ? 'That value already exists.'
            : 'The request could not be saved. Check the entered values and current order status.';
    } else {
        $message = $exception->getMessage();
    }
    flash($message, 'danger');
    $back = (string)($_POST['return_page'] ?? 'dashboard');
    if (!preg_match('/^(dashboard|products|categories|suppliers|customers|inventory|purchases|sales|transactions|reports|users|purchase-\d+|sale-\d+)$/', $back)) {
        $back = 'dashboard';
    }
    redirect($back);
}
