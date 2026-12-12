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

-- 1. Warehouse Team Accounts (Password for seeded accounts: Warehouse@123)
INSERT IGNORE INTO users(full_name, email, password_hash, role, status) VALUES
('Aarav Mehta (FC Ops Lead)', 'aarav.ops@fc-stockdesk.test', '$2y$12$5wDxhU2/x/Feep7ZTmRCWu0yj0p38MccCl1tlE9Pdpy2ANQvhvNwS', 'admin', 'active'),
('Priya Sharma (Inbound)', 'priya.inbound@fc-stockdesk.test', '$2y$12$5wDxhU2/x/Feep7ZTmRCWu0yj0p38MccCl1tlE9Pdpy2ANQvhvNwS', 'staff', 'active'),
('Rohan Kulkarni (Outbound)', 'rohan.outbound@fc-stockdesk.test', '$2y$12$5wDxhU2/x/Feep7ZTmRCWu0yj0p38MccCl1tlE9Pdpy2ANQvhvNwS', 'staff', 'active'),
('Neha Verma (Inventory Audit)', 'neha.audit@fc-stockdesk.test', '$2y$12$5wDxhU2/x/Feep7ZTmRCWu0yj0p38MccCl1tlE9Pdpy2ANQvhvNwS', 'staff', 'inactive');

-- 2. Categories (8 Fulfillment Center Categories)
INSERT IGNORE INTO categories(category_name, description, status) VALUES
('Electronics', 'Echo devices, Kindles, audio gear, and core consumer electronics', 'active'),
('Smart Home & IoT', 'Security cameras, smart plugs, connected lighting, and home automation', 'active'),
('Computer Peripherals', 'Monitors, webcams, keyboards, mice, SSDs, and USB-C docks', 'active'),
('Mobile & Power Accessories', 'GaN fast chargers, PD power banks, cables, and device stands', 'active'),
('Home & Kitchen Appliances', 'Air purifiers, electric kettles, and smart workspace lighting', 'active'),
('Office Supplies', 'Thermal shipping labels, packing tape, notebooks, and desk supplies', 'active'),
('Accessories', 'Small accessories, adapters, and everyday cables', 'active'),
('Warehouse & Packaging', 'Barcode scanners, FBA corrugated mailers, and fulfillment supplies', 'active');

-- 3. Suppliers (8 Amazon-style Vendors & Distributors)
INSERT IGNORE INTO suppliers(supplier_name, email, phone, address, status) VALUES
('Northstar Wholesale', 'northstar@example.test', '+91-90000-10001', 'Peenya Industrial Area, Bengaluru', 'active'),
('Metro Trade House', 'metro@example.test', '+91-90000-10002', 'Hebbal Industrial Estate, Mysuru', 'active'),
('Cloudtail India Distribution', 'vendor@cloudtail-dist.test', '+91-98450-31001', 'Amazon FC BLR8 Feeder Hub, Hoskote, Bengaluru', 'active'),
('Appario Retail Supply', 'supply@appario-retail.test', '+91-98201-42002', 'Bhiwandi Logistics Park, Thane, Maharashtra', 'active'),
('Anker & Belkin Direct', 'orders@anker-belkin.test', '+91-98111-53003', 'Nhava Sheva Port Depot, Navi Mumbai', 'active'),
('Logitech & HP Enterprise', 'b2b@logi-hp.test', '+91-98710-64004', 'Cyber Hub Sector 24, Gurugram', 'active'),
('Uline & Zebra Packaging', 'procurement@uline-zebra.test', '+91-97650-75005', 'Chakan MIDC Phase II, Pune', 'active'),
('EchoTech Smart Devices', 'wholesale@echotech-iot.test', '+91-99490-86006', 'HITEC Hardware Logistics Hub, Hyderabad', 'active');

-- 4. Customers (12 B2B, Marketplace & Darkstore Buyers)
INSERT INTO customers(customer_name, email, phone, address, status)
SELECT 'Walk-in Customer', NULL, NULL, NULL, 'active'
WHERE NOT EXISTS (SELECT 1 FROM customers WHERE customer_name = 'Walk-in Customer');

INSERT IGNORE INTO customers(customer_name, email, phone, address, status) VALUES
('Sample Business', 'buyer@example.test', '+91-90000-20001', 'Bengaluru', 'active'),
('Amazon Prime Fulfillment BLR4', 'inbound.blr4@prime-fc.test', '+91-80-4110-1001', 'Devanahalli Logistics Zone, Bengaluru', 'active'),
('Flipkart Seller Hub Mumbai', 'hub.bom@seller-ops.test', '+91-22-4090-2002', 'Kurla East Fulfillment Bay, Mumbai', 'active'),
('Reliance Digital Corporate', 'procure@reliancedigital.test', '+91-22-3555-3003', 'Navi Mumbai Corporate Park', 'active'),
('Croma Retail Procurement', 'orders@croma-supply.test', '+91-22-6767-4004', 'Worli Retail Center, Mumbai', 'active'),
('Blinkit Darkstore #12 Indiranagar', 'ds12.blr@blinkit-ops.test', '+91-80-4800-5005', '100ft Road Indiranagar, Bengaluru', 'active'),
('Zepto Hub Koramangala', 'hub.kora@zepto-ops.test', '+91-80-4910-6006', 'Koramangala 4th Block, Bengaluru', 'active'),
('Infosys Campus IT Store', 'itstore@infosys-campus.test', '+91-80-2852-7007', 'Electronics City Phase 1, Bengaluru', 'active'),
('Razorpay Workplace Ops', 'workplace@razorpay-ops.test', '+91-80-6112-8008', 'SJR Cyber, Hosur Road, Bengaluru', 'active'),
('CloudNine Co-working Spaces', 'facilities@cloudnine-hq.test', '+91-44-4200-9009', 'Guindy Tech Park, Chennai', 'active'),
('Apex Electronics Retail', 'sales@apexelectronics.test', '+91-40-2311-0010', 'Secunderabad Trade Arcade, Hyderabad', 'active');

-- 5. Products (26 Warehouse SKUs across 8 Categories)
INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'KB-001', 'Mechanical Keyboard', 'Wired full-size mechanical keyboard (Brown switches)', 850.00, 1199.00, 8, 'active' FROM categories c WHERE c.category_name = 'Electronics';
INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'MS-001', 'Wireless Mouse', '2.4 GHz ergonomic wireless optical mouse', 320.00, 499.00, 10, 'active' FROM categories c WHERE c.category_name = 'Electronics';
INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'CB-001', 'USB-C Cable', '1 metre braided USB-C 60W fast-charge cable', 110.00, 199.00, 15, 'active' FROM categories c WHERE c.category_name = 'Accessories';
INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'NB-001', 'A5 Notebook', 'Ruled hardcover notebook, 180 pages', 42.00, 75.00, 20, 'active' FROM categories c WHERE c.category_name = 'Office Supplies';

INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'AMZ-ECH-DOT5', 'Echo Dot (5th Gen) Smart Speaker', 'Compact smart speaker with Alexa & improved bass', 3150.00, 4999.00, 15, 'active' FROM categories c WHERE c.category_name = 'Electronics';
INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'AMZ-KDL-PW11', 'Kindle Paperwhite 16GB (6.8")', 'Glare-free 300 ppi e-reader with adjustable warm light', 9800.00, 13999.00, 10, 'active' FROM categories c WHERE c.category_name = 'Electronics';
INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'AMZ-FTV-4KMX', 'Fire TV Stick 4K Max', 'Wi-Fi 6E streaming stick with Alexa Voice Remote', 3600.00, 5499.00, 15, 'active' FROM categories c WHERE c.category_name = 'Electronics';
INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'AMZ-SNY-XM5', 'Sony WH-1000XM5 ANC Headphones', 'Wireless noise-canceling over-ear headphones (Black)', 21500.00, 29990.00, 6, 'active' FROM categories c WHERE c.category_name = 'Electronics';

INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'IOT-BLK-CAM2', 'Blink Indoor HD Security Camera', '1080p wireless smart security camera with motion alerts', 2100.00, 3499.00, 12, 'active' FROM categories c WHERE c.category_name = 'Smart Home & IoT';
INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'IOT-TPL-PLG4', 'TP-Link Tapo Smart Wi-Fi Plug (2-Pack)', '16A energy-monitoring smart plug compatible with Alexa', 1150.00, 1899.00, 20, 'active' FROM categories c WHERE c.category_name = 'Smart Home & IoT';
INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'IOT-PHL-HUE2', 'Philips Hue White & Color Smart Bulb', 'B22 9W smart LED bulb with Bluetooth & Zigbee', 1850.00, 2999.00, 12, 'active' FROM categories c WHERE c.category_name = 'Smart Home & IoT';

INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'CMP-DEL-27MON', 'Dell 27" IPS QHD USB-C Monitor', '2560x1440 ergonomic enterprise display with 65W PD', 18400.00, 24990.00, 5, 'active' FROM categories c WHERE c.category_name = 'Computer Peripherals';
INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'CMP-LOG-C920', 'Logitech C920s Pro HD Webcam', 'Full HD 1080p glass lens webcam with privacy shutter', 4200.00, 6495.00, 10, 'active' FROM categories c WHERE c.category_name = 'Computer Peripherals';
INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'CMP-ANK-HUB8', 'Anker 8-in-1 USB-C Docking Hub', '4K HDMI, 1Gbps Ethernet, SD/TF, and 100W PD pass-through', 2650.00, 4299.00, 12, 'active' FROM categories c WHERE c.category_name = 'Computer Peripherals';
INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'CMP-SAM-T71T', 'Samsung T7 1TB Portable NVMe SSD', '1050MB/s USB 3.2 Gen 2 external solid state drive', 6400.00, 8999.00, 8, 'active' FROM categories c WHERE c.category_name = 'Computer Peripherals';

INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'PWR-ANK-20K', 'Anker PowerCore 20,000mAh PD Bank', '20W USB-C PowerIQ fast-charging portable battery', 2300.00, 3799.00, 15, 'active' FROM categories c WHERE c.category_name = 'Mobile & Power Accessories';
INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'PWR-UGN-65W', 'UGREEN 65W 3-Port GaN Fast Charger', 'Dual USB-C + USB-A compact GaN travel wall adapter', 1750.00, 2899.00, 15, 'active' FROM categories c WHERE c.category_name = 'Mobile & Power Accessories';
INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'ACC-SPG-STD', 'Spigen Aluminum Laptop Stand', 'Foldable ventilated ergonomic riser for 13"-16" laptops', 1050.00, 1799.00, 12, 'active' FROM categories c WHERE c.category_name = 'Mobile & Power Accessories';

INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'HOM-DYS-AIR', 'Coway AirMega HEPA Air Purifier', 'True HEPA H13 purifier for rooms up to 355 sq ft', 9500.00, 14490.00, 6, 'active' FROM categories c WHERE c.category_name = 'Home & Kitchen Appliances';
INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'HOM-PHI-KTL', 'Philips Digital Electric Kettle 1.5L', 'Stainless steel keep-warm electric kettle (1800W)', 1350.00, 2195.00, 12, 'active' FROM categories c WHERE c.category_name = 'Home & Kitchen Appliances';
INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'HOM-MI-DESK', 'Mi Smart LED Desk Lamp 1S', 'Flicker-free CRI 90 study & workstation lamp', 1650.00, 2699.00, 10, 'active' FROM categories c WHERE c.category_name = 'Home & Kitchen Appliances';

INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'OFF-DYM-LBL', 'Dymo 4XL Thermal Shipping Labels (500)', '4x6 inch direct thermal FBA shipping label roll', 480.00, 799.00, 25, 'active' FROM categories c WHERE c.category_name = 'Office Supplies';
INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'OFF-3M-TAPE', 'Scotch Heavy-Duty Packing Tape (6-Pack)', '48mm x 65m high-tack acrylic carton sealing tape', 420.00, 699.00, 25, 'active' FROM categories c WHERE c.category_name = 'Office Supplies';

INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'WH-ZEB-SCN', 'Zebra DS2208 Handheld Barcode Scanner', 'Corded 1D/2D omni-directional warehouse barcode scanner', 5200.00, 7999.00, 6, 'active' FROM categories c WHERE c.category_name = 'Warehouse & Packaging';
INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'WH-COR-BOXM', 'Corrugated FBA Boxes 12x10x6 (25-Pack)', '5-ply heavy-duty kraft shipping cartons for outbound dispatch', 780.00, 1299.00, 20, 'active' FROM categories c WHERE c.category_name = 'Warehouse & Packaging';
INSERT IGNORE INTO products(category_id, sku, product_name, description, purchase_price, selling_price, minimum_stock, status)
SELECT c.category_id, 'WH-GEN1-RDR', 'Legacy Wired Barcode Reader (Gen 1)', 'Discontinued 1D laser scanner replaced by Zebra DS2208', 1900.00, 2499.00, 5, 'inactive' FROM categories c WHERE c.category_name = 'Warehouse & Packaging';

-- 6. Supplier-Product Mappings
INSERT INTO supplier_products(supplier_id, product_id, supplier_price)
SELECT s.supplier_id, p.product_id, p.purchase_price FROM suppliers s CROSS JOIN products p
WHERE s.supplier_name = 'Northstar Wholesale' AND p.sku IN ('KB-001','MS-001','CB-001','CMP-SAM-T71T')
ON DUPLICATE KEY UPDATE supplier_price = VALUES(supplier_price);

INSERT INTO supplier_products(supplier_id, product_id, supplier_price)
SELECT s.supplier_id, p.product_id, p.purchase_price FROM suppliers s CROSS JOIN products p
WHERE s.supplier_name = 'Metro Trade House' AND p.sku IN ('NB-001','CB-001','OFF-DYM-LBL','OFF-3M-TAPE')
ON DUPLICATE KEY UPDATE supplier_price = VALUES(supplier_price);

INSERT INTO supplier_products(supplier_id, product_id, supplier_price)
SELECT s.supplier_id, p.product_id, p.purchase_price FROM suppliers s CROSS JOIN products p
WHERE s.supplier_name = 'Cloudtail India Distribution' AND p.sku IN ('AMZ-ECH-DOT5','AMZ-KDL-PW11','AMZ-FTV-4KMX','AMZ-SNY-XM5','HOM-DYS-AIR','HOM-PHI-KTL')
ON DUPLICATE KEY UPDATE supplier_price = VALUES(supplier_price);

INSERT INTO supplier_products(supplier_id, product_id, supplier_price)
SELECT s.supplier_id, p.product_id, p.purchase_price FROM suppliers s CROSS JOIN products p
WHERE s.supplier_name = 'Appario Retail Supply' AND p.sku IN ('AMZ-ECH-DOT5','AMZ-FTV-4KMX','HOM-PHI-KTL','HOM-MI-DESK','CMP-SAM-T71T')
ON DUPLICATE KEY UPDATE supplier_price = VALUES(supplier_price);

INSERT INTO supplier_products(supplier_id, product_id, supplier_price)
SELECT s.supplier_id, p.product_id, p.purchase_price FROM suppliers s CROSS JOIN products p
WHERE s.supplier_name = 'Anker & Belkin Direct' AND p.sku IN ('PWR-ANK-20K','PWR-UGN-65W','CMP-ANK-HUB8','ACC-SPG-STD','CB-001')
ON DUPLICATE KEY UPDATE supplier_price = VALUES(supplier_price);

INSERT INTO supplier_products(supplier_id, product_id, supplier_price)
SELECT s.supplier_id, p.product_id, p.purchase_price FROM suppliers s CROSS JOIN products p
WHERE s.supplier_name = 'Logitech & HP Enterprise' AND p.sku IN ('CMP-DEL-27MON','CMP-LOG-C920','KB-001','MS-001')
ON DUPLICATE KEY UPDATE supplier_price = VALUES(supplier_price);

INSERT INTO supplier_products(supplier_id, product_id, supplier_price)
SELECT s.supplier_id, p.product_id, p.purchase_price FROM suppliers s CROSS JOIN products p
WHERE s.supplier_name = 'Uline & Zebra Packaging' AND p.sku IN ('WH-ZEB-SCN','WH-COR-BOXM','OFF-DYM-LBL','OFF-3M-TAPE')
ON DUPLICATE KEY UPDATE supplier_price = VALUES(supplier_price);

INSERT INTO supplier_products(supplier_id, product_id, supplier_price)
SELECT s.supplier_id, p.product_id, p.purchase_price FROM suppliers s CROSS JOIN products p
WHERE s.supplier_name = 'EchoTech Smart Devices' AND p.sku IN ('IOT-BLK-CAM2','IOT-TPL-PLG4','IOT-PHL-HUE2','HOM-MI-DESK')
ON DUPLICATE KEY UPDATE supplier_price = VALUES(supplier_price);

-- 7. Historical Purchases, Sales, Adjustments & Reversals (runs only when ledger is empty)
DROP PROCEDURE IF EXISTS seed_amazon_warehouse_orders;
DELIMITER $$
CREATE PROCEDURE seed_amazon_warehouse_orders()
BEGIN
  DECLARE v_tx_count INT DEFAULT 0;
  DECLARE v_admin_id INT UNSIGNED;
  DECLARE v_staff_id INT UNSIGNED;
  DECLARE v_staff2_id INT UNSIGNED;

  DECLARE v_sup_northstar INT UNSIGNED;
  DECLARE v_sup_metro INT UNSIGNED;
  DECLARE v_sup_cloudtail INT UNSIGNED;
  DECLARE v_sup_appario INT UNSIGNED;
  DECLARE v_sup_anker INT UNSIGNED;
  DECLARE v_sup_logi INT UNSIGNED;
  DECLARE v_sup_uline INT UNSIGNED;
  DECLARE v_sup_echotech INT UNSIGNED;

  DECLARE v_cust_amz INT UNSIGNED;
  DECLARE v_cust_flp INT UNSIGNED;
  DECLARE v_cust_rel INT UNSIGNED;
  DECLARE v_cust_croma INT UNSIGNED;
  DECLARE v_cust_blinkit INT UNSIGNED;
  DECLARE v_cust_zepto INT UNSIGNED;
  DECLARE v_cust_infy INT UNSIGNED;
  DECLARE v_cust_rzp INT UNSIGNED;
  DECLARE v_cust_c9 INT UNSIGNED;
  DECLARE v_cust_apex INT UNSIGNED;

  DECLARE v_po BIGINT UNSIGNED;
  DECLARE v_so BIGINT UNSIGNED;
  DECLARE v_tx BIGINT UNSIGNED;

  SELECT COUNT(*) INTO v_tx_count FROM stock_transactions;
  IF v_tx_count = 0 THEN
    SELECT user_id INTO v_admin_id FROM users WHERE role = 'admin' ORDER BY user_id ASC LIMIT 1;
    SELECT user_id INTO v_staff_id FROM users WHERE role = 'staff' ORDER BY user_id ASC LIMIT 1;
    SELECT user_id INTO v_staff2_id FROM users WHERE role = 'staff' AND status = 'active' ORDER BY user_id DESC LIMIT 1;
    IF v_staff_id IS NULL THEN SET v_staff_id = v_admin_id; END IF;
    IF v_staff2_id IS NULL THEN SET v_staff2_id = v_staff_id; END IF;

    SELECT supplier_id INTO v_sup_northstar FROM suppliers WHERE supplier_name = 'Northstar Wholesale' LIMIT 1;
    SELECT supplier_id INTO v_sup_metro FROM suppliers WHERE supplier_name = 'Metro Trade House' LIMIT 1;
    SELECT supplier_id INTO v_sup_cloudtail FROM suppliers WHERE supplier_name = 'Cloudtail India Distribution' LIMIT 1;
    SELECT supplier_id INTO v_sup_appario FROM suppliers WHERE supplier_name = 'Appario Retail Supply' LIMIT 1;
    SELECT supplier_id INTO v_sup_anker FROM suppliers WHERE supplier_name = 'Anker & Belkin Direct' LIMIT 1;
    SELECT supplier_id INTO v_sup_logi FROM suppliers WHERE supplier_name = 'Logitech & HP Enterprise' LIMIT 1;
    SELECT supplier_id INTO v_sup_uline FROM suppliers WHERE supplier_name = 'Uline & Zebra Packaging' LIMIT 1;
    SELECT supplier_id INTO v_sup_echotech FROM suppliers WHERE supplier_name = 'EchoTech Smart Devices' LIMIT 1;

    SELECT customer_id INTO v_cust_amz FROM customers WHERE customer_name = 'Amazon Prime Fulfillment BLR4' LIMIT 1;
    SELECT customer_id INTO v_cust_flp FROM customers WHERE customer_name = 'Flipkart Seller Hub Mumbai' LIMIT 1;
    SELECT customer_id INTO v_cust_rel FROM customers WHERE customer_name = 'Reliance Digital Corporate' LIMIT 1;
    SELECT customer_id INTO v_cust_croma FROM customers WHERE customer_name = 'Croma Retail Procurement' LIMIT 1;
    SELECT customer_id INTO v_cust_blinkit FROM customers WHERE customer_name = 'Blinkit Darkstore #12 Indiranagar' LIMIT 1;
    SELECT customer_id INTO v_cust_zepto FROM customers WHERE customer_name = 'Zepto Hub Koramangala' LIMIT 1;
    SELECT customer_id INTO v_cust_infy FROM customers WHERE customer_name = 'Infosys Campus IT Store' LIMIT 1;
    SELECT customer_id INTO v_cust_rzp FROM customers WHERE customer_name = 'Razorpay Workplace Ops' LIMIT 1;
    SELECT customer_id INTO v_cust_c9 FROM customers WHERE customer_name = 'CloudNine Co-working Spaces' LIMIT 1;
    SELECT customer_id INTO v_cust_apex FROM customers WHERE customer_name = 'Apex Electronics Retail' LIMIT 1;

    -- =========================================================================
    -- A. RECEIVED PURCHASE ORDERS (Spanning 5 months ago through recent days)
    -- =========================================================================

    -- PO 1 (-145 days): Cloudtail Electronics Opening Batch
    INSERT INTO purchases(supplier_id, user_id, purchase_date, status, notes)
    VALUES (v_sup_cloudtail, v_admin_id, DATE_SUB(NOW(), INTERVAL 145 DAY), 'draft', 'Q3 Inbound Pallet #BLR-01');
    SET v_po = LAST_INSERT_ID();
    INSERT INTO purchase_items(purchase_id, product_id, quantity, unit_price)
    SELECT v_po, product_id,
      CASE sku WHEN 'AMZ-ECH-DOT5' THEN 60 WHEN 'AMZ-KDL-PW11' THEN 25 WHEN 'AMZ-FTV-4KMX' THEN 70 WHEN 'AMZ-SNY-XM5' THEN 12 WHEN 'HOM-DYS-AIR' THEN 18 END,
      purchase_price
    FROM products WHERE sku IN ('AMZ-ECH-DOT5','AMZ-KDL-PW11','AMZ-FTV-4KMX','AMZ-SNY-XM5','HOM-DYS-AIR');
    INSERT INTO stock_transactions(product_id, user_id, purchase_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT pi.product_id, v_admin_id, pi.purchase_item_id, 'purchase_in', pi.quantity, DATE_SUB(NOW(), INTERVAL 144 DAY), CONCAT('PO #', v_po, ' received at Dock A')
    FROM purchase_items pi WHERE pi.purchase_id = v_po;
    UPDATE purchases SET status = 'received', received_at = DATE_SUB(NOW(), INTERVAL 144 DAY) WHERE purchase_id = v_po;

    -- PO 2 (-132 days): Logitech & Northstar Peripherals
    INSERT INTO purchases(supplier_id, user_id, purchase_date, status, notes)
    VALUES (v_sup_logi, v_admin_id, DATE_SUB(NOW(), INTERVAL 132 DAY), 'draft', 'Enterprise workstation peripherals batch');
    SET v_po = LAST_INSERT_ID();
    INSERT INTO purchase_items(purchase_id, product_id, quantity, unit_price)
    SELECT v_po, product_id,
      CASE sku WHEN 'CMP-DEL-27MON' THEN 12 WHEN 'CMP-LOG-C920' THEN 28 WHEN 'KB-001' THEN 35 WHEN 'MS-001' THEN 50 END,
      purchase_price
    FROM products WHERE sku IN ('CMP-DEL-27MON','CMP-LOG-C920','KB-001','MS-001');
    INSERT INTO stock_transactions(product_id, user_id, purchase_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT pi.product_id, v_staff_id, pi.purchase_item_id, 'purchase_in', pi.quantity, DATE_SUB(NOW(), INTERVAL 131 DAY), CONCAT('PO #', v_po, ' received at Dock B')
    FROM purchase_items pi WHERE pi.purchase_id = v_po;
    UPDATE purchases SET status = 'received', received_at = DATE_SUB(NOW(), INTERVAL 131 DAY) WHERE purchase_id = v_po;

    -- PO 3 (-118 days): Anker & Belkin Mobile Power
    INSERT INTO purchases(supplier_id, user_id, purchase_date, status, notes)
    VALUES (v_sup_anker, v_admin_id, DATE_SUB(NOW(), INTERVAL 118 DAY), 'draft', 'Power & docking accessories container');
    SET v_po = LAST_INSERT_ID();
    INSERT INTO purchase_items(purchase_id, product_id, quantity, unit_price)
    SELECT v_po, product_id,
      CASE sku WHEN 'PWR-ANK-20K' THEN 50 WHEN 'PWR-UGN-65W' THEN 60 WHEN 'CMP-ANK-HUB8' THEN 35 WHEN 'ACC-SPG-STD' THEN 35 WHEN 'CB-001' THEN 120 END,
      purchase_price
    FROM products WHERE sku IN ('PWR-ANK-20K','PWR-UGN-65W','CMP-ANK-HUB8','ACC-SPG-STD','CB-001');
    INSERT INTO stock_transactions(product_id, user_id, purchase_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT pi.product_id, v_staff_id, pi.purchase_item_id, 'purchase_in', pi.quantity, DATE_SUB(NOW(), INTERVAL 117 DAY), CONCAT('PO #', v_po, ' received')
    FROM purchase_items pi WHERE pi.purchase_id = v_po;
    UPDATE purchases SET status = 'received', received_at = DATE_SUB(NOW(), INTERVAL 117 DAY) WHERE purchase_id = v_po;

    -- PO 4 (-102 days): EchoTech Smart Home & Uline Packaging
    INSERT INTO purchases(supplier_id, user_id, purchase_date, status, notes)
    VALUES (v_sup_echotech, v_admin_id, DATE_SUB(NOW(), INTERVAL 102 DAY), 'draft', 'Smart Home & IoT replenishment');
    SET v_po = LAST_INSERT_ID();
    INSERT INTO purchase_items(purchase_id, product_id, quantity, unit_price)
    SELECT v_po, product_id,
      CASE sku WHEN 'IOT-BLK-CAM2' THEN 40 WHEN 'IOT-TPL-PLG4' THEN 80 WHEN 'IOT-PHL-HUE2' THEN 30 WHEN 'HOM-MI-DESK' THEN 25 END,
      purchase_price
    FROM products WHERE sku IN ('IOT-BLK-CAM2','IOT-TPL-PLG4','IOT-PHL-HUE2','HOM-MI-DESK');
    INSERT INTO stock_transactions(product_id, user_id, purchase_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT pi.product_id, v_admin_id, pi.purchase_item_id, 'purchase_in', pi.quantity, DATE_SUB(NOW(), INTERVAL 101 DAY), CONCAT('PO #', v_po, ' received')
    FROM purchase_items pi WHERE pi.purchase_id = v_po;
    UPDATE purchases SET status = 'received', received_at = DATE_SUB(NOW(), INTERVAL 101 DAY) WHERE purchase_id = v_po;

    -- PO 5 (-88 days): Uline & Zebra Warehouse Gear
    INSERT INTO purchases(supplier_id, user_id, purchase_date, status, notes)
    VALUES (v_sup_uline, v_staff_id, DATE_SUB(NOW(), INTERVAL 88 DAY), 'draft', 'FBA shipping cartons, labels & Zebra scanners');
    SET v_po = LAST_INSERT_ID();
    INSERT INTO purchase_items(purchase_id, product_id, quantity, unit_price)
    SELECT v_po, product_id,
      CASE sku WHEN 'WH-ZEB-SCN' THEN 14 WHEN 'WH-COR-BOXM' THEN 90 WHEN 'OFF-DYM-LBL' THEN 70 WHEN 'OFF-3M-TAPE' THEN 90 END,
      purchase_price
    FROM products WHERE sku IN ('WH-ZEB-SCN','WH-COR-BOXM','OFF-DYM-LBL','OFF-3M-TAPE');
    INSERT INTO stock_transactions(product_id, user_id, purchase_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT pi.product_id, v_staff_id, pi.purchase_item_id, 'purchase_in', pi.quantity, DATE_SUB(NOW(), INTERVAL 87 DAY), CONCAT('PO #', v_po, ' received')
    FROM purchase_items pi WHERE pi.purchase_id = v_po;
    UPDATE purchases SET status = 'received', received_at = DATE_SUB(NOW(), INTERVAL 87 DAY) WHERE purchase_id = v_po;

    -- PO 6 (-74 days): Metro Trade House & Northstar
    INSERT INTO purchases(supplier_id, user_id, purchase_date, status, notes)
    VALUES (v_sup_metro, v_admin_id, DATE_SUB(NOW(), INTERVAL 74 DAY), 'draft', 'Office supplies & shipping consumables');
    SET v_po = LAST_INSERT_ID();
    INSERT INTO purchase_items(purchase_id, product_id, quantity, unit_price)
    SELECT v_po, product_id,
      CASE sku WHEN 'NB-001' THEN 180 WHEN 'CB-001' THEN 80 WHEN 'OFF-DYM-LBL' THEN 50 WHEN 'OFF-3M-TAPE' THEN 70 END,
      purchase_price
    FROM products WHERE sku IN ('NB-001','CB-001','OFF-DYM-LBL','OFF-3M-TAPE');
    INSERT INTO stock_transactions(product_id, user_id, purchase_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT pi.product_id, v_admin_id, pi.purchase_item_id, 'purchase_in', pi.quantity, DATE_SUB(NOW(), INTERVAL 73 DAY), CONCAT('PO #', v_po, ' received')
    FROM purchase_items pi WHERE pi.purchase_id = v_po;
    UPDATE purchases SET status = 'received', received_at = DATE_SUB(NOW(), INTERVAL 73 DAY) WHERE purchase_id = v_po;

    -- PO 7 (-58 days): Appario Retail Restock
    INSERT INTO purchases(supplier_id, user_id, purchase_date, status, notes)
    VALUES (v_sup_appario, v_admin_id, DATE_SUB(NOW(), INTERVAL 58 DAY), 'draft', 'Monthly Echo, FireTV & SSD restock');
    SET v_po = LAST_INSERT_ID();
    INSERT INTO purchase_items(purchase_id, product_id, quantity, unit_price)
    SELECT v_po, product_id,
      CASE sku WHEN 'AMZ-ECH-DOT5' THEN 50 WHEN 'AMZ-FTV-4KMX' THEN 60 WHEN 'HOM-PHI-KTL' THEN 60 WHEN 'HOM-MI-DESK' THEN 25 WHEN 'CMP-SAM-T71T' THEN 24 END,
      purchase_price
    FROM products WHERE sku IN ('AMZ-ECH-DOT5','AMZ-FTV-4KMX','HOM-PHI-KTL','HOM-MI-DESK','CMP-SAM-T71T');
    INSERT INTO stock_transactions(product_id, user_id, purchase_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT pi.product_id, v_staff_id, pi.purchase_item_id, 'purchase_in', pi.quantity, DATE_SUB(NOW(), INTERVAL 57 DAY), CONCAT('PO #', v_po, ' received')
    FROM purchase_items pi WHERE pi.purchase_id = v_po;
    UPDATE purchases SET status = 'received', received_at = DATE_SUB(NOW(), INTERVAL 57 DAY) WHERE purchase_id = v_po;

    -- PO 8 (-40 days): Northstar Wholesale SSD & Keyboards
    INSERT INTO purchases(supplier_id, user_id, purchase_date, status, notes)
    VALUES (v_sup_northstar, v_staff_id, DATE_SUB(NOW(), INTERVAL 40 DAY), 'draft', 'Keyboard, mouse & NVMe SSD top-up');
    SET v_po = LAST_INSERT_ID();
    INSERT INTO purchase_items(purchase_id, product_id, quantity, unit_price)
    SELECT v_po, product_id,
      CASE sku WHEN 'KB-001' THEN 25 WHEN 'MS-001' THEN 40 WHEN 'CMP-SAM-T71T' THEN 16 END,
      purchase_price
    FROM products WHERE sku IN ('KB-001','MS-001','CMP-SAM-T71T');
    INSERT INTO stock_transactions(product_id, user_id, purchase_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT pi.product_id, v_staff_id, pi.purchase_item_id, 'purchase_in', pi.quantity, DATE_SUB(NOW(), INTERVAL 39 DAY), CONCAT('PO #', v_po, ' received')
    FROM purchase_items pi WHERE pi.purchase_id = v_po;
    UPDATE purchases SET status = 'received', received_at = DATE_SUB(NOW(), INTERVAL 39 DAY) WHERE purchase_id = v_po;

    -- PO 9 (-26 days): Anker & EchoTech Mid-Month Restock
    INSERT INTO purchases(supplier_id, user_id, purchase_date, status, notes)
    VALUES (v_sup_anker, v_admin_id, DATE_SUB(NOW(), INTERVAL 26 DAY), 'draft', 'Peak sale preparation: chargers & hubs');
    SET v_po = LAST_INSERT_ID();
    INSERT INTO purchase_items(purchase_id, product_id, quantity, unit_price)
    SELECT v_po, product_id,
      CASE sku WHEN 'PWR-ANK-20K' THEN 45 WHEN 'PWR-UGN-65W' THEN 50 WHEN 'CMP-ANK-HUB8' THEN 30 END,
      purchase_price
    FROM products WHERE sku IN ('PWR-ANK-20K','PWR-UGN-65W','CMP-ANK-HUB8');
    INSERT INTO stock_transactions(product_id, user_id, purchase_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT pi.product_id, v_admin_id, pi.purchase_item_id, 'purchase_in', pi.quantity, DATE_SUB(NOW(), INTERVAL 25 DAY), CONCAT('PO #', v_po, ' received')
    FROM purchase_items pi WHERE pi.purchase_id = v_po;
    UPDATE purchases SET status = 'received', received_at = DATE_SUB(NOW(), INTERVAL 25 DAY) WHERE purchase_id = v_po;

    -- PO 10 (-16 days): Cloudtail & Logitech Restock
    INSERT INTO purchases(supplier_id, user_id, purchase_date, status, notes)
    VALUES (v_sup_cloudtail, v_admin_id, DATE_SUB(NOW(), INTERVAL 16 DAY), 'draft', 'Kindle & Sony ANC mid-month restock');
    SET v_po = LAST_INSERT_ID();
    INSERT INTO purchase_items(purchase_id, product_id, quantity, unit_price)
    SELECT v_po, product_id,
      CASE sku WHEN 'AMZ-KDL-PW11' THEN 20 WHEN 'AMZ-SNY-XM5' THEN 12 END,
      purchase_price
    FROM products WHERE sku IN ('AMZ-KDL-PW11','AMZ-SNY-XM5');
    INSERT INTO stock_transactions(product_id, user_id, purchase_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT pi.product_id, v_staff_id, pi.purchase_item_id, 'purchase_in', pi.quantity, DATE_SUB(NOW(), INTERVAL 15 DAY), CONCAT('PO #', v_po, ' received')
    FROM purchase_items pi WHERE pi.purchase_id = v_po;
    UPDATE purchases SET status = 'received', received_at = DATE_SUB(NOW(), INTERVAL 15 DAY) WHERE purchase_id = v_po;

    -- PO 11 (-9 days): EchoTech, Logitech & Uline Recent Restock
    INSERT INTO purchases(supplier_id, user_id, purchase_date, status, notes)
    VALUES (v_sup_echotech, v_admin_id, DATE_SUB(NOW(), INTERVAL 9 DAY), 'draft', 'Smart plugs, cameras & bulbs restock');
    SET v_po = LAST_INSERT_ID();
    INSERT INTO purchase_items(purchase_id, product_id, quantity, unit_price)
    SELECT v_po, product_id,
      CASE sku WHEN 'IOT-BLK-CAM2' THEN 30 WHEN 'IOT-TPL-PLG4' THEN 60 WHEN 'IOT-PHL-HUE2' THEN 25 END,
      purchase_price
    FROM products WHERE sku IN ('IOT-BLK-CAM2','IOT-TPL-PLG4','IOT-PHL-HUE2');
    INSERT INTO stock_transactions(product_id, user_id, purchase_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT pi.product_id, v_staff_id, pi.purchase_item_id, 'purchase_in', pi.quantity, DATE_SUB(NOW(), INTERVAL 8 DAY), CONCAT('PO #', v_po, ' received')
    FROM purchase_items pi WHERE pi.purchase_id = v_po;
    UPDATE purchases SET status = 'received', received_at = DATE_SUB(NOW(), INTERVAL 8 DAY) WHERE purchase_id = v_po;

    INSERT INTO purchases(supplier_id, user_id, purchase_date, status, notes)
    VALUES (v_sup_logi, v_admin_id, DATE_SUB(NOW(), INTERVAL 7 DAY), 'draft', 'Monitors & webcams restock');
    SET v_po = LAST_INSERT_ID();
    INSERT INTO purchase_items(purchase_id, product_id, quantity, unit_price)
    SELECT v_po, product_id,
      CASE sku WHEN 'CMP-DEL-27MON' THEN 8 WHEN 'CMP-LOG-C920' THEN 20 END,
      purchase_price
    FROM products WHERE sku IN ('CMP-DEL-27MON','CMP-LOG-C920');
    INSERT INTO stock_transactions(product_id, user_id, purchase_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT pi.product_id, v_admin_id, pi.purchase_item_id, 'purchase_in', pi.quantity, DATE_SUB(NOW(), INTERVAL 6 DAY), CONCAT('PO #', v_po, ' received')
    FROM purchase_items pi WHERE pi.purchase_id = v_po;
    UPDATE purchases SET status = 'received', received_at = DATE_SUB(NOW(), INTERVAL 6 DAY) WHERE purchase_id = v_po;

    INSERT INTO purchases(supplier_id, user_id, purchase_date, status, notes)
    VALUES (v_sup_uline, v_staff_id, DATE_SUB(NOW(), INTERVAL 5 DAY), 'draft', 'Shipping cartons & Zebra scanners');
    SET v_po = LAST_INSERT_ID();
    INSERT INTO purchase_items(purchase_id, product_id, quantity, unit_price)
    SELECT v_po, product_id,
      CASE sku WHEN 'WH-ZEB-SCN' THEN 8 WHEN 'WH-COR-BOXM' THEN 60 END,
      purchase_price
    FROM products WHERE sku IN ('WH-ZEB-SCN','WH-COR-BOXM');
    INSERT INTO stock_transactions(product_id, user_id, purchase_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT pi.product_id, v_staff_id, pi.purchase_item_id, 'purchase_in', pi.quantity, DATE_SUB(NOW(), INTERVAL 4 DAY), CONCAT('PO #', v_po, ' received')
    FROM purchase_items pi WHERE pi.purchase_id = v_po;
    UPDATE purchases SET status = 'received', received_at = DATE_SUB(NOW(), INTERVAL 4 DAY) WHERE purchase_id = v_po;

    -- PO 14 (-18 days): Received PO subsequently REVERSED (demonstrates reversal_out)
    INSERT INTO purchases(supplier_id, user_id, purchase_date, status, notes)
    VALUES (v_sup_metro, v_admin_id, DATE_SUB(NOW(), INTERVAL 18 DAY), 'draft', 'Duplicate stationery pallet (reversed)');
    SET v_po = LAST_INSERT_ID();
    INSERT INTO purchase_items(purchase_id, product_id, quantity, unit_price)
    SELECT v_po, product_id, 10, purchase_price FROM products WHERE sku = 'NB-001';
    INSERT INTO stock_transactions(product_id, user_id, purchase_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT pi.product_id, v_admin_id, pi.purchase_item_id, 'purchase_in', pi.quantity, DATE_SUB(NOW(), INTERVAL 18 DAY), 'Purchase received'
    FROM purchase_items pi WHERE pi.purchase_id = v_po;
    SET v_tx = LAST_INSERT_ID();
    UPDATE purchases SET status = 'received', received_at = DATE_SUB(NOW(), INTERVAL 18 DAY) WHERE purchase_id = v_po;
    INSERT INTO stock_transactions(product_id, user_id, reversal_of_transaction_id, transaction_type, quantity, transaction_date, remarks)
    SELECT product_id, v_admin_id, v_tx, 'reversal_out', 10, DATE_SUB(NOW(), INTERVAL 17 DAY), 'Purchase cancellation reversal (duplicate pallet)'
    FROM products WHERE sku = 'NB-001';
    UPDATE purchases SET status = 'cancelled' WHERE purchase_id = v_po;

    -- =========================================================================
    -- B. COMPLETED SALES ORDERS (6 months -> 14 days -> Today)
    -- =========================================================================

    -- Sale 1 (-138 days): Amazon Prime BLR4
    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_amz, v_admin_id, DATE_SUB(NOW(), INTERVAL 138 DAY), 'draft', 'BLR4 Prime Day pre-stocking');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id, CASE sku WHEN 'AMZ-ECH-DOT5' THEN 18 WHEN 'AMZ-FTV-4KMX' THEN 22 WHEN 'AMZ-KDL-PW11' THEN 8 END, selling_price
    FROM products WHERE sku IN ('AMZ-ECH-DOT5','AMZ-FTV-4KMX','AMZ-KDL-PW11');
    INSERT INTO stock_transactions(product_id, user_id, sale_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT si.product_id, v_admin_id, si.sale_item_id, 'sale_out', si.quantity, DATE_SUB(NOW(), INTERVAL 138 DAY), CONCAT('Sale #', v_so, ' dispatched')
    FROM sale_items si WHERE si.sale_id = v_so;
    UPDATE sales SET status = 'completed', completed_at = DATE_SUB(NOW(), INTERVAL 138 DAY) WHERE sale_id = v_so;

    -- Sale 2 (-124 days): Infosys Campus IT Store
    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_infy, v_staff_id, DATE_SUB(NOW(), INTERVAL 124 DAY), 'draft', 'IT bay onboarding peripherals');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id, CASE sku WHEN 'CMP-DEL-27MON' THEN 4 WHEN 'CMP-LOG-C920' THEN 10 WHEN 'KB-001' THEN 14 WHEN 'MS-001' THEN 18 END, selling_price
    FROM products WHERE sku IN ('CMP-DEL-27MON','CMP-LOG-C920','KB-001','MS-001');
    INSERT INTO stock_transactions(product_id, user_id, sale_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT si.product_id, v_staff_id, si.sale_item_id, 'sale_out', si.quantity, DATE_SUB(NOW(), INTERVAL 124 DAY), CONCAT('Sale #', v_so, ' dispatched')
    FROM sale_items si WHERE si.sale_id = v_so;
    UPDATE sales SET status = 'completed', completed_at = DATE_SUB(NOW(), INTERVAL 124 DAY) WHERE sale_id = v_so;

    -- Sale 3 (-110 days): Reliance Digital Corporate (includes Air Purifier -> slow moving later)
    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_rel, v_admin_id, DATE_SUB(NOW(), INTERVAL 110 DAY), 'draft', 'Corporate lounge & audio order');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id, CASE sku WHEN 'AMZ-SNY-XM5' THEN 4 WHEN 'HOM-DYS-AIR' THEN 3 WHEN 'PWR-ANK-20K' THEN 14 END, selling_price
    FROM products WHERE sku IN ('AMZ-SNY-XM5','HOM-DYS-AIR','PWR-ANK-20K');
    INSERT INTO stock_transactions(product_id, user_id, sale_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT si.product_id, v_admin_id, si.sale_item_id, 'sale_out', si.quantity, DATE_SUB(NOW(), INTERVAL 110 DAY), CONCAT('Sale #', v_so, ' dispatched')
    FROM sale_items si WHERE si.sale_id = v_so;
    UPDATE sales SET status = 'completed', completed_at = DATE_SUB(NOW(), INTERVAL 110 DAY) WHERE sale_id = v_so;

    -- Sale 4 (-95 days): Razorpay Workplace Ops (includes Laptop Stand -> slow moving later)
    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_rzp, v_staff_id, DATE_SUB(NOW(), INTERVAL 95 DAY), 'draft', 'Workstation ergonomics & hubs');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id, CASE sku WHEN 'ACC-SPG-STD' THEN 8 WHEN 'CMP-ANK-HUB8' THEN 12 WHEN 'CB-001' THEN 35 WHEN 'NB-001' THEN 40 END, selling_price
    FROM products WHERE sku IN ('ACC-SPG-STD','CMP-ANK-HUB8','CB-001','NB-001');
    INSERT INTO stock_transactions(product_id, user_id, sale_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT si.product_id, v_staff_id, si.sale_item_id, 'sale_out', si.quantity, DATE_SUB(NOW(), INTERVAL 95 DAY), CONCAT('Sale #', v_so, ' dispatched')
    FROM sale_items si WHERE si.sale_id = v_so;
    UPDATE sales SET status = 'completed', completed_at = DATE_SUB(NOW(), INTERVAL 95 DAY) WHERE sale_id = v_so;

    -- Sale 5 (-80 days): Blinkit Darkstore #12
    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_blinkit, v_admin_id, DATE_SUB(NOW(), INTERVAL 80 DAY), 'draft', 'Darkstore IoT & fast-charge stock');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id, CASE sku WHEN 'IOT-BLK-CAM2' THEN 12 WHEN 'IOT-TPL-PLG4' THEN 25 WHEN 'PWR-UGN-65W' THEN 18 WHEN 'WH-COR-BOXM' THEN 25 END, selling_price
    FROM products WHERE sku IN ('IOT-BLK-CAM2','IOT-TPL-PLG4','PWR-UGN-65W','WH-COR-BOXM');
    INSERT INTO stock_transactions(product_id, user_id, sale_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT si.product_id, v_admin_id, si.sale_item_id, 'sale_out', si.quantity, DATE_SUB(NOW(), INTERVAL 80 DAY), CONCAT('Sale #', v_so, ' dispatched')
    FROM sale_items si WHERE si.sale_id = v_so;
    UPDATE sales SET status = 'completed', completed_at = DATE_SUB(NOW(), INTERVAL 80 DAY) WHERE sale_id = v_so;

    -- Sale 6 (-64 days): Flipkart Seller Hub Mumbai
    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_flp, v_staff_id, DATE_SUB(NOW(), INTERVAL 64 DAY), 'draft', 'Packing supplies & scanners bulk dispatch');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id, CASE sku WHEN 'OFF-DYM-LBL' THEN 35 WHEN 'OFF-3M-TAPE' THEN 40 WHEN 'WH-ZEB-SCN' THEN 6 WHEN 'WH-COR-BOXM' THEN 25 END, selling_price
    FROM products WHERE sku IN ('OFF-DYM-LBL','OFF-3M-TAPE','WH-ZEB-SCN','WH-COR-BOXM');
    INSERT INTO stock_transactions(product_id, user_id, sale_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT si.product_id, v_staff_id, si.sale_item_id, 'sale_out', si.quantity, DATE_SUB(NOW(), INTERVAL 64 DAY), CONCAT('Sale #', v_so, ' dispatched')
    FROM sale_items si WHERE si.sale_id = v_so;
    UPDATE sales SET status = 'completed', completed_at = DATE_SUB(NOW(), INTERVAL 64 DAY) WHERE sale_id = v_so;

    -- Sale 7 (-48 days): Croma Retail Procurement
    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_croma, v_admin_id, DATE_SUB(NOW(), INTERVAL 48 DAY), 'draft', 'Festival display stock replenishment');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id, CASE sku WHEN 'AMZ-ECH-DOT5' THEN 20 WHEN 'AMZ-FTV-4KMX' THEN 24 WHEN 'IOT-PHL-HUE2' THEN 10 WHEN 'HOM-PHI-KTL' THEN 12 END, selling_price
    FROM products WHERE sku IN ('AMZ-ECH-DOT5','AMZ-FTV-4KMX','IOT-PHL-HUE2','HOM-PHI-KTL');
    INSERT INTO stock_transactions(product_id, user_id, sale_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT si.product_id, v_admin_id, si.sale_item_id, 'sale_out', si.quantity, DATE_SUB(NOW(), INTERVAL 48 DAY), CONCAT('Sale #', v_so, ' dispatched')
    FROM sale_items si WHERE si.sale_id = v_so;
    UPDATE sales SET status = 'completed', completed_at = DATE_SUB(NOW(), INTERVAL 48 DAY) WHERE sale_id = v_so;

    -- Sale 8 (-34 days): CloudNine Co-working Spaces
    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_c9, v_staff2_id, DATE_SUB(NOW(), INTERVAL 34 DAY), 'draft', 'New Chennai floor setup');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id, CASE sku WHEN 'HOM-MI-DESK' THEN 14 WHEN 'KB-001' THEN 16 WHEN 'MS-001' THEN 18 WHEN 'NB-001' THEN 40 END, selling_price
    FROM products WHERE sku IN ('HOM-MI-DESK','KB-001','MS-001','NB-001');
    INSERT INTO stock_transactions(product_id, user_id, sale_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT si.product_id, v_staff2_id, si.sale_item_id, 'sale_out', si.quantity, DATE_SUB(NOW(), INTERVAL 34 DAY), CONCAT('Sale #', v_so, ' dispatched')
    FROM sale_items si WHERE si.sale_id = v_so;
    UPDATE sales SET status = 'completed', completed_at = DATE_SUB(NOW(), INTERVAL 34 DAY) WHERE sale_id = v_so;

    -- Sale 9 (-21 days): Amazon Prime BLR4
    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_amz, v_admin_id, DATE_SUB(NOW(), INTERVAL 21 DAY), 'draft', 'Express Prime Hub transfer');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id, CASE sku WHEN 'AMZ-KDL-PW11' THEN 14 WHEN 'AMZ-SNY-XM5' THEN 5 WHEN 'CMP-SAM-T71T' THEN 10 WHEN 'PWR-ANK-20K' THEN 20 END, selling_price
    FROM products WHERE sku IN ('AMZ-KDL-PW11','AMZ-SNY-XM5','CMP-SAM-T71T','PWR-ANK-20K');
    INSERT INTO stock_transactions(product_id, user_id, sale_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT si.product_id, v_admin_id, si.sale_item_id, 'sale_out', si.quantity, DATE_SUB(NOW(), INTERVAL 21 DAY), CONCAT('Sale #', v_so, ' dispatched')
    FROM sale_items si WHERE si.sale_id = v_so;
    UPDATE sales SET status = 'completed', completed_at = DATE_SUB(NOW(), INTERVAL 21 DAY) WHERE sale_id = v_so;

    -- Sale 10 (-13 days): Zepto Hub Koramangala
    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_zepto, v_staff_id, DATE_SUB(NOW(), INTERVAL 13 DAY), 'draft', '10-min delivery inventory replenish');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id, CASE sku WHEN 'CB-001' THEN 45 WHEN 'PWR-UGN-65W' THEN 24 WHEN 'IOT-TPL-PLG4' THEN 30 END, selling_price
    FROM products WHERE sku IN ('CB-001','PWR-UGN-65W','IOT-TPL-PLG4');
    INSERT INTO stock_transactions(product_id, user_id, sale_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT si.product_id, v_staff_id, si.sale_item_id, 'sale_out', si.quantity, DATE_SUB(NOW(), INTERVAL 13 DAY), CONCAT('Sale #', v_so, ' dispatched')
    FROM sale_items si WHERE si.sale_id = v_so;
    UPDATE sales SET status = 'completed', completed_at = DATE_SUB(NOW(), INTERVAL 13 DAY) WHERE sale_id = v_so;

    -- Sale 11 (-10 days): Apex Electronics Retail
    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_apex, v_admin_id, DATE_SUB(NOW(), INTERVAL 10 DAY), 'draft', 'Regional electronics distributor order');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id, CASE sku WHEN 'CMP-LOG-C920' THEN 15 WHEN 'CMP-ANK-HUB8' THEN 15 WHEN 'AMZ-ECH-DOT5' THEN 16 END, selling_price
    FROM products WHERE sku IN ('CMP-LOG-C920','CMP-ANK-HUB8','AMZ-ECH-DOT5');
    INSERT INTO stock_transactions(product_id, user_id, sale_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT si.product_id, v_admin_id, si.sale_item_id, 'sale_out', si.quantity, DATE_SUB(NOW(), INTERVAL 10 DAY), CONCAT('Sale #', v_so, ' dispatched')
    FROM sale_items si WHERE si.sale_id = v_so;
    UPDATE sales SET status = 'completed', completed_at = DATE_SUB(NOW(), INTERVAL 10 DAY) WHERE sale_id = v_so;

    -- Sale 12 (-8 days): Blinkit Darkstore #12
    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_blinkit, v_staff_id, DATE_SUB(NOW(), INTERVAL 8 DAY), 'draft', 'Smart lighting & kitchen restock');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id, CASE sku WHEN 'IOT-PHL-HUE2' THEN 12 WHEN 'HOM-PHI-KTL' THEN 14 WHEN 'OFF-DYM-LBL' THEN 32 END, selling_price
    FROM products WHERE sku IN ('IOT-PHL-HUE2','HOM-PHI-KTL','OFF-DYM-LBL');
    INSERT INTO stock_transactions(product_id, user_id, sale_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT si.product_id, v_staff_id, si.sale_item_id, 'sale_out', si.quantity, DATE_SUB(NOW(), INTERVAL 8 DAY), CONCAT('Sale #', v_so, ' dispatched')
    FROM sale_items si WHERE si.sale_id = v_so;
    UPDATE sales SET status = 'completed', completed_at = DATE_SUB(NOW(), INTERVAL 8 DAY) WHERE sale_id = v_so;

    -- Sale 13 (-6 days): Infosys Campus IT Store (Staff shift sale)
    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_infy, v_staff_id, DATE_SUB(NOW(), INTERVAL 6 DAY), 'draft', 'IT hardware batch dispatch');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id, CASE sku WHEN 'CMP-DEL-27MON' THEN 4 WHEN 'CMP-SAM-T71T' THEN 8 WHEN 'KB-001' THEN 12 END, selling_price
    FROM products WHERE sku IN ('CMP-DEL-27MON','CMP-SAM-T71T','KB-001');
    INSERT INTO stock_transactions(product_id, user_id, sale_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT si.product_id, v_staff_id, si.sale_item_id, 'sale_out', si.quantity, DATE_SUB(NOW(), INTERVAL 6 DAY), CONCAT('Sale #', v_so, ' dispatched')
    FROM sale_items si WHERE si.sale_id = v_so;
    UPDATE sales SET status = 'completed', completed_at = DATE_SUB(NOW(), INTERVAL 6 DAY) WHERE sale_id = v_so;

    -- Sale 14 (-5 days): Flipkart Seller Hub Mumbai
    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_flp, v_admin_id, DATE_SUB(NOW(), INTERVAL 5 DAY), 'draft', 'Warehouse packaging & scanner replenishment');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id, CASE sku WHEN 'WH-ZEB-SCN' THEN 8 WHEN 'WH-COR-BOXM' THEN 28 WHEN 'OFF-3M-TAPE' THEN 35 END, selling_price
    FROM products WHERE sku IN ('WH-ZEB-SCN','WH-COR-BOXM','OFF-3M-TAPE');
    INSERT INTO stock_transactions(product_id, user_id, sale_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT si.product_id, v_admin_id, si.sale_item_id, 'sale_out', si.quantity, DATE_SUB(NOW(), INTERVAL 5 DAY), CONCAT('Sale #', v_so, ' dispatched')
    FROM sale_items si WHERE si.sale_id = v_so;
    UPDATE sales SET status = 'completed', completed_at = DATE_SUB(NOW(), INTERVAL 5 DAY) WHERE sale_id = v_so;

    -- Sale 15 (-4 days): Amazon Prime BLR4 (Staff shift sale)
    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_amz, v_staff_id, DATE_SUB(NOW(), INTERVAL 4 DAY), 'draft', 'Prime fulfillment same-day stock');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id, CASE sku WHEN 'AMZ-ECH-DOT5' THEN 14 WHEN 'AMZ-FTV-4KMX' THEN 26 WHEN 'IOT-BLK-CAM2' THEN 16 END, selling_price
    FROM products WHERE sku IN ('AMZ-ECH-DOT5','AMZ-FTV-4KMX','IOT-BLK-CAM2');
    INSERT INTO stock_transactions(product_id, user_id, sale_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT si.product_id, v_staff_id, si.sale_item_id, 'sale_out', si.quantity, DATE_SUB(NOW(), INTERVAL 4 DAY), CONCAT('Sale #', v_so, ' dispatched')
    FROM sale_items si WHERE si.sale_id = v_so;
    UPDATE sales SET status = 'completed', completed_at = DATE_SUB(NOW(), INTERVAL 4 DAY) WHERE sale_id = v_so;

    -- Sale 16 (-3 days): Razorpay Workplace Ops (Staff shift sale)
    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_rzp, v_staff_id, DATE_SUB(NOW(), INTERVAL 3 DAY), 'draft', 'New joiner kits & cables');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id, CASE sku WHEN 'PWR-ANK-20K' THEN 16 WHEN 'CB-001' THEN 35 WHEN 'NB-001' THEN 25 WHEN 'MS-001' THEN 14 END, selling_price
    FROM products WHERE sku IN ('PWR-ANK-20K','CB-001','NB-001','MS-001');
    INSERT INTO stock_transactions(product_id, user_id, sale_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT si.product_id, v_staff_id, si.sale_item_id, 'sale_out', si.quantity, DATE_SUB(NOW(), INTERVAL 3 DAY), CONCAT('Sale #', v_so, ' dispatched')
    FROM sale_items si WHERE si.sale_id = v_so;
    UPDATE sales SET status = 'completed', completed_at = DATE_SUB(NOW(), INTERVAL 3 DAY) WHERE sale_id = v_so;

    -- Sale 17 (-2 days): Reliance Digital Corporate
    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_rel, v_admin_id, DATE_SUB(NOW(), INTERVAL 2 DAY), 'draft', 'Audio & Kindle store allocation');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id, CASE sku WHEN 'AMZ-KDL-PW11' THEN 11 WHEN 'AMZ-SNY-XM5' THEN 3 WHEN 'CMP-LOG-C920' THEN 10 END, selling_price
    FROM products WHERE sku IN ('AMZ-KDL-PW11','AMZ-SNY-XM5','CMP-LOG-C920');
    INSERT INTO stock_transactions(product_id, user_id, sale_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT si.product_id, v_admin_id, si.sale_item_id, 'sale_out', si.quantity, DATE_SUB(NOW(), INTERVAL 2 DAY), CONCAT('Sale #', v_so, ' dispatched')
    FROM sale_items si WHERE si.sale_id = v_so;
    UPDATE sales SET status = 'completed', completed_at = DATE_SUB(NOW(), INTERVAL 2 DAY) WHERE sale_id = v_so;

    -- Sale 18 (-1 day): Zepto Hub Koramangala (Staff shift sale)
    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_zepto, v_staff_id, DATE_SUB(NOW(), INTERVAL 1 DAY), 'draft', 'Quick-commerce replenishment');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id, CASE sku WHEN 'PWR-UGN-65W' THEN 20 WHEN 'IOT-TPL-PLG4' THEN 25 WHEN 'HOM-MI-DESK' THEN 10 WHEN 'OFF-DYM-LBL' THEN 20 END, selling_price
    FROM products WHERE sku IN ('PWR-UGN-65W','IOT-TPL-PLG4','HOM-MI-DESK','OFF-DYM-LBL');
    INSERT INTO stock_transactions(product_id, user_id, sale_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT si.product_id, v_staff_id, si.sale_item_id, 'sale_out', si.quantity, DATE_SUB(NOW(), INTERVAL 1 DAY), CONCAT('Sale #', v_so, ' dispatched')
    FROM sale_items si WHERE si.sale_id = v_so;
    UPDATE sales SET status = 'completed', completed_at = DATE_SUB(NOW(), INTERVAL 1 DAY) WHERE sale_id = v_so;

    -- Sale 19 (Today - Staff shift sale): Croma Retail Procurement
    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_croma, v_staff_id, NOW(), 'draft', 'Today morning express dispatch');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id, CASE sku WHEN 'AMZ-ECH-DOT5' THEN 10 WHEN 'AMZ-FTV-4KMX' THEN 12 WHEN 'PWR-ANK-20K' THEN 14 WHEN 'CB-001' THEN 20 END, selling_price
    FROM products WHERE sku IN ('AMZ-ECH-DOT5','AMZ-FTV-4KMX','PWR-ANK-20K','CB-001');
    INSERT INTO stock_transactions(product_id, user_id, sale_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT si.product_id, v_staff_id, si.sale_item_id, 'sale_out', si.quantity, NOW(), CONCAT('Sale #', v_so, ' dispatched')
    FROM sale_items si WHERE si.sale_id = v_so;
    UPDATE sales SET status = 'completed', completed_at = NOW() WHERE sale_id = v_so;

    -- Sale 20 (Today - Admin & Low-stock trigger items): Walk-in / Blinkit
    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_blinkit, v_admin_id, NOW(), 'draft', 'Today afternoon replenishment');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id,
      CASE sku WHEN 'KB-001' THEN 12 WHEN 'AMZ-KDL-PW11' THEN 5 WHEN 'CMP-LOG-C920' THEN 5 WHEN 'OFF-DYM-LBL' THEN 15 WHEN 'WH-ZEB-SCN' THEN 5 WHEN 'CMP-ANK-HUB8' THEN 15 WHEN 'CMP-SAM-T71T' THEN 7 WHEN 'IOT-BLK-CAM2' THEN 16 WHEN 'HOM-PHI-KTL' THEN 10 WHEN 'OFF-3M-TAPE' THEN 30 WHEN 'WH-COR-BOXM' THEN 20 WHEN 'MS-001' THEN 12 WHEN 'CB-001' THEN 10 WHEN 'NB-001' THEN 15 WHEN 'PWR-UGN-65W' THEN 14 WHEN 'IOT-TPL-PLG4' THEN 15 WHEN 'IOT-PHL-HUE2' THEN 9 WHEN 'CMP-DEL-27MON' THEN 3 WHEN 'AMZ-SNY-XM5' THEN 2 WHEN 'HOM-MI-DESK' THEN 5 END,
      selling_price
    FROM products WHERE sku IN ('KB-001','AMZ-KDL-PW11','CMP-LOG-C920','OFF-DYM-LBL','WH-ZEB-SCN','CMP-ANK-HUB8','CMP-SAM-T71T','IOT-BLK-CAM2','HOM-PHI-KTL','OFF-3M-TAPE','WH-COR-BOXM','MS-001','CB-001','NB-001','PWR-UGN-65W','IOT-TPL-PLG4','IOT-PHL-HUE2','CMP-DEL-27MON','AMZ-SNY-XM5','HOM-MI-DESK');
    INSERT INTO stock_transactions(product_id, user_id, sale_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT si.product_id, v_admin_id, si.sale_item_id, 'sale_out', si.quantity, NOW(), CONCAT('Sale #', v_so, ' dispatched')
    FROM sale_items si WHERE si.sale_id = v_so;
    UPDATE sales SET status = 'completed', completed_at = NOW() WHERE sale_id = v_so;

    -- Sale 21 (-11 days): Completed Sale subsequently REVERSED (demonstrates reversal_in)
    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_apex, v_admin_id, DATE_SUB(NOW(), INTERVAL 11 DAY), 'draft', 'Cancelled corporate quote (reversed)');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id, 4, selling_price FROM products WHERE sku = 'IOT-BLK-CAM2';
    INSERT INTO stock_transactions(product_id, user_id, sale_item_id, transaction_type, quantity, transaction_date, remarks)
    SELECT si.product_id, v_admin_id, si.sale_item_id, 'sale_out', si.quantity, DATE_SUB(NOW(), INTERVAL 11 DAY), 'Sale completed'
    FROM sale_items si WHERE si.sale_id = v_so;
    SET v_tx = LAST_INSERT_ID();
    UPDATE sales SET status = 'completed', completed_at = DATE_SUB(NOW(), INTERVAL 11 DAY) WHERE sale_id = v_so;
    INSERT INTO stock_transactions(product_id, user_id, reversal_of_transaction_id, transaction_type, quantity, transaction_date, remarks)
    SELECT product_id, v_admin_id, v_tx, 'reversal_in', 4, DATE_SUB(NOW(), INTERVAL 10 DAY), 'Sale cancellation reversal (customer rescheduled)'
    FROM products WHERE sku = 'IOT-BLK-CAM2';
    UPDATE sales SET status = 'cancelled' WHERE sale_id = v_so;

    -- =========================================================================
    -- C. AUDITED STOCK ADJUSTMENTS (adjustment_in & adjustment_out)
    -- =========================================================================
    INSERT INTO stock_transactions(product_id, user_id, transaction_type, quantity, transaction_date, remarks)
    SELECT product_id, v_admin_id, 'adjustment_in', 10, DATE_SUB(NOW(), INTERVAL 7 DAY), 'Cycle count correction: found spare box bundle in Rack C-04'
    FROM products WHERE sku = 'WH-COR-BOXM';

    INSERT INTO stock_transactions(product_id, user_id, transaction_type, quantity, transaction_date, remarks)
    SELECT product_id, v_admin_id, 'adjustment_out', 3, DATE_SUB(NOW(), INTERVAL 3 DAY), 'Damaged / transit crushed units written off during QC'
    FROM products WHERE sku = 'CB-001';

    -- =========================================================================
    -- D. OPEN DRAFT ORDERS (Incoming Purchases & Reserved Sales for Forecast)
    -- =========================================================================
    INSERT INTO purchases(supplier_id, user_id, purchase_date, status, notes)
    VALUES (v_sup_cloudtail, v_admin_id, NOW(), 'draft', 'Urgent replenishment PO for low-stock Kindle & Keyboards');
    SET v_po = LAST_INSERT_ID();
    INSERT INTO purchase_items(purchase_id, product_id, quantity, unit_price)
    SELECT v_po, product_id, CASE sku WHEN 'AMZ-KDL-PW11' THEN 25 WHEN 'AMZ-ECH-DOT5' THEN 30 END, purchase_price
    FROM products WHERE sku IN ('AMZ-KDL-PW11','AMZ-ECH-DOT5');

    INSERT INTO purchases(supplier_id, user_id, purchase_date, status, notes)
    VALUES (v_sup_uline, v_staff_id, NOW(), 'draft', 'Thermal labels & Zebra scanner inbound shipment');
    SET v_po = LAST_INSERT_ID();
    INSERT INTO purchase_items(purchase_id, product_id, quantity, unit_price)
    SELECT v_po, product_id, CASE sku WHEN 'OFF-DYM-LBL' THEN 60 WHEN 'WH-ZEB-SCN' THEN 10 END, purchase_price
    FROM products WHERE sku IN ('OFF-DYM-LBL','WH-ZEB-SCN');

    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_amz, v_staff_id, NOW(), 'draft', 'Awaiting Dock C pickup (Prime BLR4)');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id, CASE sku WHEN 'AMZ-FTV-4KMX' THEN 8 WHEN 'PWR-ANK-20K' THEN 6 END, selling_price
    FROM products WHERE sku IN ('AMZ-FTV-4KMX','PWR-ANK-20K');

    INSERT INTO sales(customer_id, user_id, sale_date, status, notes)
    VALUES (v_cust_infy, v_admin_id, NOW(), 'draft', 'Reserved for Monday IT store dispatch');
    SET v_so = LAST_INSERT_ID();
    INSERT INTO sale_items(sale_id, product_id, quantity, unit_price)
    SELECT v_so, product_id, CASE sku WHEN 'CMP-DEL-27MON' THEN 2 WHEN 'MS-001' THEN 5 END, selling_price
    FROM products WHERE sku IN ('CMP-DEL-27MON','MS-001');

  END IF;
END$$
DELIMITER ;
CALL seed_amazon_warehouse_orders();
DROP PROCEDURE IF EXISTS seed_amazon_warehouse_orders;
