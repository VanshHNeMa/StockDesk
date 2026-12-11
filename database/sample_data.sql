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
