USE stock_management_db;
DELIMITER $$
DROP TRIGGER IF EXISTS trg_products_create_inventory$$
CREATE TRIGGER trg_products_create_inventory
AFTER INSERT ON products FOR EACH ROW
BEGIN
  INSERT INTO inventory(product_id, quantity) VALUES (NEW.product_id, 0);
END$$

DROP TRIGGER IF EXISTS trg_stock_transactions_validate$$
CREATE TRIGGER trg_stock_transactions_validate
BEFORE INSERT ON stock_transactions FOR EACH ROW
BEGIN
  DECLARE v_stock BIGINT DEFAULT NULL;
  DECLARE v_product INT UNSIGNED DEFAULT NULL;
  DECLARE v_qty INT UNSIGNED DEFAULT NULL;
  DECLARE v_status VARCHAR(20) DEFAULT NULL;
  DECLARE v_original_type VARCHAR(30) DEFAULT NULL;

  SELECT quantity INTO v_stock FROM inventory WHERE product_id = NEW.product_id FOR UPDATE;
  IF v_stock IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Inventory record does not exist';
  END IF;

  IF NEW.transaction_type = 'purchase_in' THEN
    SELECT pi.product_id, pi.quantity, pu.status INTO v_product, v_qty, v_status
    FROM purchase_items pi JOIN purchases pu ON pu.purchase_id = pi.purchase_id
    WHERE pi.purchase_item_id = NEW.purchase_item_id;
    IF v_product IS NULL OR v_product <> NEW.product_id OR v_qty <> NEW.quantity OR v_status <> 'draft' THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Purchase movement must match a draft purchase line';
    END IF;
  ELSEIF NEW.transaction_type = 'sale_out' THEN
    SELECT si.product_id, si.quantity, sa.status INTO v_product, v_qty, v_status
    FROM sale_items si JOIN sales sa ON sa.sale_id = si.sale_id
    WHERE si.sale_item_id = NEW.sale_item_id;
    IF v_product IS NULL OR v_product <> NEW.product_id OR v_qty <> NEW.quantity OR v_status <> 'draft' THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Sale movement must match a draft sale line';
    END IF;
  ELSEIF NEW.transaction_type IN ('adjustment_in','adjustment_out') THEN
    IF NEW.purchase_item_id IS NOT NULL OR NEW.sale_item_id IS NOT NULL OR NEW.reversal_of_transaction_id IS NOT NULL THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Adjustments cannot reference an order line';
    END IF;
  ELSEIF NEW.transaction_type IN ('reversal_in','reversal_out') THEN
    SELECT product_id, transaction_type, quantity INTO v_product, v_original_type, v_qty
    FROM stock_transactions WHERE transaction_id = NEW.reversal_of_transaction_id;
    IF v_product IS NULL OR v_product <> NEW.product_id OR v_qty <> NEW.quantity THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Reversal must match the original product and quantity';
    END IF;
    IF (v_original_type IN ('purchase_in','adjustment_in','reversal_in') AND NEW.transaction_type <> 'reversal_out') OR
       (v_original_type IN ('sale_out','adjustment_out','reversal_out') AND NEW.transaction_type <> 'reversal_in') THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Reversal direction does not offset the original movement';
    END IF;
  ELSE
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid stock movement type';
  END IF;

  IF NEW.transaction_type IN ('sale_out','adjustment_out','reversal_out') AND v_stock < NEW.quantity THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insufficient stock available';
  END IF;
END$$

DROP TRIGGER IF EXISTS trg_stock_transactions_apply$$
CREATE TRIGGER trg_stock_transactions_apply
AFTER INSERT ON stock_transactions FOR EACH ROW
BEGIN
  IF NEW.transaction_type IN ('purchase_in','adjustment_in','reversal_in') THEN
    UPDATE inventory SET quantity = quantity + NEW.quantity WHERE product_id = NEW.product_id;
  ELSE
    UPDATE inventory SET quantity = quantity - NEW.quantity WHERE product_id = NEW.product_id;
  END IF;
END$$

DROP TRIGGER IF EXISTS trg_stock_transactions_immutable_update$$
CREATE TRIGGER trg_stock_transactions_immutable_update
BEFORE UPDATE ON stock_transactions FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stock ledger rows are immutable; add a reversal movement';
END$$

DROP TRIGGER IF EXISTS trg_stock_transactions_immutable_delete$$
CREATE TRIGGER trg_stock_transactions_immutable_delete
BEFORE DELETE ON stock_transactions FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stock ledger rows cannot be deleted';
END$$

DELIMITER ;

CREATE OR REPLACE VIEW low_stock_products AS
SELECT p.product_id, p.sku, p.product_name, c.category_name, i.quantity, p.minimum_stock
FROM products p JOIN categories c ON c.category_id = p.category_id
JOIN inventory i ON i.product_id = p.product_id
WHERE p.status = 'active' AND i.quantity <= p.minimum_stock;

CREATE OR REPLACE VIEW inventory_valuation AS
SELECT p.product_id, p.sku, p.product_name, i.quantity, p.purchase_price,
       CAST(i.quantity * p.purchase_price AS DECIMAL(18,2)) AS stock_value
FROM products p JOIN inventory i ON i.product_id = p.product_id
WHERE p.status = 'active';

CREATE OR REPLACE VIEW completed_sales_summary AS
SELECT s.sale_id, s.sale_date, s.customer_id, s.user_id,
       SUM(si.quantity * si.unit_price) AS total_amount
FROM sales s JOIN sale_items si ON si.sale_id = s.sale_id
WHERE s.status = 'completed'
GROUP BY s.sale_id, s.sale_date, s.customer_id, s.user_id;

