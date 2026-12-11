-- Stock Management System | MySQL 8.0+ | InnoDB
-- Safe to re-run: this script creates the database if it does not exist and
-- creates tables only if absent. It does not drop or overwrite existing data.
CREATE DATABASE IF NOT EXISTS stock_management_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE stock_management_db;

CREATE TABLE IF NOT EXISTS users (
  user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
  category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(100) NOT NULL UNIQUE,
  description TEXT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
  product_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  sku VARCHAR(50) NOT NULL UNIQUE,
  product_name VARCHAR(150) NOT NULL,
  description TEXT NULL,
  purchase_price DECIMAL(12,2) NOT NULL,
  selling_price DECIMAL(12,2) NOT NULL,
  minimum_stock INT UNSIGNED NOT NULL DEFAULT 5,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_products_purchase_price CHECK (purchase_price >= 0),
  CONSTRAINT chk_products_selling_price CHECK (selling_price >= 0),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(category_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_products_name (product_name),
  INDEX idx_products_category_status (category_id, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS suppliers (
  supplier_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  supplier_name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NULL UNIQUE,
  phone VARCHAR(30) NULL,
  address TEXT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS supplier_products (
  supplier_product_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  supplier_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  supplier_price DECIMAL(12,2) NOT NULL,
  CONSTRAINT uq_supplier_product UNIQUE (supplier_id, product_id),
  CONSTRAINT chk_supplier_price CHECK (supplier_price >= 0),
  CONSTRAINT fk_sp_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(supplier_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_sp_product FOREIGN KEY (product_id) REFERENCES products(product_id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customers (
  customer_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NULL UNIQUE,
  phone VARCHAR(30) NULL,
  address TEXT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS purchases (
  purchase_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  supplier_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  purchase_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status ENUM('draft','received','cancelled') NOT NULL DEFAULT 'draft',
  notes TEXT NULL,
  received_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_purchases_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(supplier_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_purchases_user FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_purchases_date_status (purchase_date, status),
  INDEX idx_purchases_supplier_date (supplier_id, purchase_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS purchase_items (
  purchase_item_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  purchase_id BIGINT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  unit_price DECIMAL(12,2) NOT NULL,
  CONSTRAINT uq_purchase_product UNIQUE (purchase_id, product_id),
  CONSTRAINT chk_purchase_item_quantity CHECK (quantity > 0),
  CONSTRAINT chk_purchase_item_price CHECK (unit_price >= 0),
  CONSTRAINT fk_purchase_items_purchase FOREIGN KEY (purchase_id) REFERENCES purchases(purchase_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_purchase_items_product FOREIGN KEY (product_id) REFERENCES products(product_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_purchase_items_product (product_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sales (
  sale_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NULL,
  user_id INT UNSIGNED NOT NULL,
  sale_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status ENUM('draft','completed','cancelled') NOT NULL DEFAULT 'draft',
  notes TEXT NULL,
  completed_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sales_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_sales_user FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_sales_date_status (sale_date, status),
  INDEX idx_sales_customer_date (customer_id, sale_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sale_items (
  sale_item_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sale_id BIGINT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  unit_price DECIMAL(12,2) NOT NULL,
  CONSTRAINT uq_sale_product UNIQUE (sale_id, product_id),
  CONSTRAINT chk_sale_item_quantity CHECK (quantity > 0),
  CONSTRAINT chk_sale_item_price CHECK (unit_price >= 0),
  CONSTRAINT fk_sale_items_sale FOREIGN KEY (sale_id) REFERENCES sales(sale_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_sale_items_product FOREIGN KEY (product_id) REFERENCES products(product_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_sale_items_product (product_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS inventory (
  inventory_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL UNIQUE,
  quantity BIGINT NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_inventory_quantity CHECK (quantity >= 0),
  CONSTRAINT fk_inventory_product FOREIGN KEY (product_id) REFERENCES products(product_id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS stock_transactions (
  transaction_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  purchase_item_id BIGINT UNSIGNED NULL,
  sale_item_id BIGINT UNSIGNED NULL,
  reversal_of_transaction_id BIGINT UNSIGNED NULL UNIQUE,
  transaction_type ENUM('purchase_in','sale_out','adjustment_in','adjustment_out','reversal_in','reversal_out') NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  transaction_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  remarks VARCHAR(255) NULL,
  CONSTRAINT chk_stock_tx_quantity CHECK (quantity > 0),
  CONSTRAINT fk_stock_tx_product FOREIGN KEY (product_id) REFERENCES products(product_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_stock_tx_user FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_stock_tx_purchase_item FOREIGN KEY (purchase_item_id) REFERENCES purchase_items(purchase_item_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_stock_tx_sale_item FOREIGN KEY (sale_item_id) REFERENCES sale_items(sale_item_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_stock_tx_reversal FOREIGN KEY (reversal_of_transaction_id) REFERENCES stock_transactions(transaction_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_stock_tx_product_date (product_id, transaction_date),
  INDEX idx_stock_tx_user_date (user_id, transaction_date),
  INDEX idx_stock_tx_type_date (transaction_type, transaction_date)
) ENGINE=InnoDB;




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



USE stock_management_db;
DELIMITER $$
DROP PROCEDURE IF EXISTS adjust_stock$$
CREATE PROCEDURE adjust_stock(
  IN p_product_id INT UNSIGNED,
  IN p_user_id INT UNSIGNED,
  IN p_quantity INT UNSIGNED,
  IN p_direction VARCHAR(20),
  IN p_reason VARCHAR(255)
)
BEGIN
  IF p_quantity IS NULL OR p_quantity = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Adjustment quantity must be greater than zero';
  END IF;
  IF p_direction NOT IN ('adjustment_in','adjustment_out') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Adjustment direction is invalid';
  END IF;
  IF p_reason IS NULL OR CHAR_LENGTH(TRIM(p_reason)) < 3 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A reason is required for stock adjustments';
  END IF;
  INSERT INTO stock_transactions(product_id,user_id,transaction_type,quantity,remarks)
  VALUES(p_product_id,p_user_id,p_direction,p_quantity,TRIM(p_reason));
END$$
DELIMITER ;


USE stock_management_db;

INSERT IGNORE INTO categories(category_name,description) VALUES
('Electronics','Computer and electronic accessories'),
('Office Supplies','Everyday office products'),
('Accessories','Small accessories and peripherals');

INSERT IGNORE INTO suppliers(supplier_name,email,phone,address) VALUES
('Northstar Wholesale','northstar@example.test','+91-90000-10001','Bengaluru'),
('Metro Trade House','metro@example.test','+91-90000-10002','Mysuru');

INSERT IGNORE INTO customers(customer_name,email,phone,address) VALUES
('Walk-in Customer',NULL,NULL,NULL),
('Sample Business','buyer@example.test','+91-90000-20001','Bengaluru');

INSERT IGNORE INTO products(category_id,sku,product_name,description,purchase_price,selling_price,minimum_stock)
SELECT c.category_id,'KB-001','Mechanical Keyboard','Wired full-size keyboard',850.00,1199.00,8 FROM categories c WHERE c.category_name='Electronics';
INSERT IGNORE INTO products(category_id,sku,product_name,description,purchase_price,selling_price,minimum_stock)
SELECT c.category_id,'MS-001','Wireless Mouse','2.4 GHz wireless mouse',320.00,499.00,10 FROM categories c WHERE c.category_name='Electronics';
INSERT IGNORE INTO products(category_id,sku,product_name,description,purchase_price,selling_price,minimum_stock)
SELECT c.category_id,'CB-001','USB-C Cable','1 metre USB-C cable',110.00,199.00,15 FROM categories c WHERE c.category_name='Accessories';
INSERT IGNORE INTO products(category_id,sku,product_name,description,purchase_price,selling_price,minimum_stock)
SELECT c.category_id,'NB-001','A5 Notebook','Ruled notebook, 180 pages',42.00,75.00,20 FROM categories c WHERE c.category_name='Office Supplies';

INSERT INTO supplier_products(supplier_id,product_id,supplier_price)
SELECT s.supplier_id,p.product_id,p.purchase_price FROM suppliers s CROSS JOIN products p
WHERE s.supplier_name='Northstar Wholesale' AND p.sku IN ('KB-001','MS-001','CB-001')
ON DUPLICATE KEY UPDATE supplier_price=VALUES(supplier_price);
INSERT INTO supplier_products(supplier_id,product_id,supplier_price)
SELECT s.supplier_id,p.product_id,p.purchase_price FROM suppliers s CROSS JOIN products p
WHERE s.supplier_name='Metro Trade House' AND p.sku IN ('NB-001','CB-001')
ON DUPLICATE KEY UPDATE supplier_price=VALUES(supplier_price);

-- Starting quantities are zero. Create a draft purchase in the application and receive it
-- so opening stock is entered through the same auditable stock movement workflow.
