# StockDesk — Complete Function Reference & Real-World User Guide

This guide explains **every page, backend action, helper function, API endpoint, database trigger/procedure, and UI feature** in StockDesk, followed by a **step-by-step real-world store walkthrough**.

---

## Part 1: Real-World Walkthrough (End-to-End Example)

Imagine you run **TechHub Store**, a small electronics & accessories shop. Here is how you use StockDesk from Day 1:

### Step 1: Open the App & Create Your Admin Account
1. Start the server (`php -S 127.0.0.1:8000 -t public`) and open `http://127.0.0.1:8000/`.
2. The **Overview Dashboard** opens directly in **Guest preview mode**—you can inspect live stock levels, product catalogue, and inventory forecasts without logging in.
3. Click **Sign up** in the top-right bar (`register.php`), enter your name, email, and a password (minimum **6 characters**).
   * *Note:* On a fresh database with no existing users, the first registered user is automatically assigned the **Admin** role; subsequent sign-ups default to **Staff**.

### Step 2: Set Up Categories & Suppliers (Admin)
1. Use the **+ Quick create** menu in the topbar → **New Category**.
   * Create `Keyboards & Peripherals` and `Cables & Adapters`.
2. Open **+ Quick create** → **New Supplier**.
   * Add `Apex Electronics Pvt Ltd` with their email and phone.

### Step 3: Add a Product & Link Its Supplier (Admin)
1. Go to **Products** (`index.php?page=products`).
2. Fill in the **Add product** form:
   * **Product name:** `Mechanical Keyboard RGB`
   * **SKU:** `KB-101`
   * **Category:** `Keyboards & Peripherals`
   * **Cost price:** `1800.00` | **Selling price:** `2499.00`
   * **Minimum stock:** `5`
   * **Link supplier:** `Apex Electronics Pvt Ltd` | **Supplier price:** `1750.00`
3. Click **Add product**.
   * Behind the scenes, MySQL trigger `trg_products_create_inventory` automatically creates an `inventory` row with `quantity = 0`, and links `Apex Electronics Pvt Ltd` in `supplier_products`.
   * *Tip:* If you made a mistake and haven't recorded any orders or stock movements yet, click **Delete** to remove the product permanently. Once a product has order/movement history, use **Deactivate** to archive it safely.

### Step 4: Buy Stock from Your Supplier (Purchase Workflow)
1. Go to **Purchases** (`index.php?page=purchases`), select `Apex Electronics Pvt Ltd`, and click **Create draft**.
2. On the Purchase Order page (`purchase-<id>`), select `KB-101 - Mechanical Keyboard RGB`, enter **Quantity:** `20`, and **Unit price:** `1750.00` (auto-filled from `supplier_products`), then click **Add line**.
3. Notice on the **Inventory** page (`index.php?page=inventory`) that `KB-101` now shows **On hand: 0**, **Incoming: +20**, **Forecasted: 20**.
4. Need to change the quantity before receiving? Edit the quantity inline right in the draft table and click **Update** (or click **Remove** to delete the line).
5. When the shipment arrives at your shop, click **Receive goods**.
   * StockDesk atomically inserts a `purchase_in` row into `stock_transactions`, updates `inventory.quantity` to `20`, and marks the purchase `received`.

### Step 5: Handle Damaged or Opening Stock (Inventory Adjustment)
1. Suppose 1 keyboard arrives with a cracked keycap during inspection.
2. Go to **Inventory** → **Stock adjustment**, select `KB-101`, choose **Remove stock (−)**, enter **Quantity:** `1`, pick/type **Reason:** `Damaged / expired goods`, and click **Record adjustment**.
3. Stored procedure `adjust_stock` validates the reason and quantity, inserts an `adjustment_out` ledger row, and reduces `On hand` to `19`.

### Step 6: Sell to a Customer (Sales Workflow)
1. Go to **Customers** and add `Rohan Sharma` (or leave as `Walk-in customer`).
2. Go to **Sales** (`index.php?page=sales`), choose `Rohan Sharma`, and click **Create draft sale**.
3. Add `KB-101` with **Quantity:** `2` (selling price `2499.00` auto-fills).
   * On **Inventory**, `KB-101` now shows **On hand: 19**, **Reserved: −2**, **Forecasted: 17**.
4. Click **Complete sale**. StockDesk locks the inventory row (`FOR UPDATE`), verifies `19 >= 2`, inserts a `sale_out` ledger entry, deducts stock to `17`, and marks the sale `completed`.
5. Click **Print** to print a clean customer receipt, or **Duplicate** to repeat the same order later.

### Step 7: Fix a Mistake After Posting (Order Reversal)
* If `Rohan Sharma`'s sale was entered in error after completion, an **Admin** can open the order and click **Reverse entire order**.
* StockDesk does **not** delete history—instead it inserts a `reversal_in` compensating row in `stock_transactions`, restores stock to `19`, and marks the sale `cancelled`.

### Step 8: Daily Monitoring with `Ctrl + K`, Notifications & Drawer
* Press **`Ctrl + K`** (or click the topbar search box) from any page to jump to any product, customer, supplier, order, or transaction.
* Click the **Bell icon** in the topbar to see low-stock alerts, draft purchases waiting receipt, draft deliveries, and recent adjustments.
* Click any **Product name** anywhere in the app to open the **Product Detail Drawer** showing live stock, suppliers, purchase history, and movement timeline.
* Go to **Reports** (`index.php?page=reports`) to view all 11 SQL reports and click **Export CSV** or **Print**.

---

## Part 2: Core Helper Functions ([app/bootstrap.php](file:///c:/Users/hp/Documents/Codex/2026-11-29/analyse-whole-file-and-extract-whole/outputs/stock-management-system/app/bootstrap.php))

| Function / Constant | Signature & Purpose |
| :--- | :--- |
| `MIN_PASSWORD_LENGTH` | Constant set to `6`. Enforced across user creation, CLI admin setup, and `register.php`. |
| `e(mixed $value): string` | Escapes output with `htmlspecialchars(..., ENT_QUOTES \| ENT_SUBSTITUTE, 'UTF-8')` to prevent XSS. |
| `redirect(string $page = 'dashboard'): never` | Redirects via `Location: index.php?page=...` and terminates execution. |
| `current_user(): ?array` | Returns the logged-in user array from `$_SESSION['user']` or `null` for guests. |
| `require_login(): void` | Redirects guests to `login.php` if `current_user()` is `null`. |
| `require_role(string ...$roles): void` | Calls `require_login()`, then returns HTTP `403` if the user's `role` is not in `$roles`. |
| `is_admin(): bool` | Returns `true` when the logged-in user's role is `'admin'`. |
| `csrf_token(): string` | Lazily generates and returns a 64-char hex CSRF token in `$_SESSION['csrf']`. |
| `csrf_field(): string` | Outputs `<input type="hidden" name="csrf" value="...">` for HTML forms. |
| `verify_csrf(): void` | Compares `$_POST['csrf']` against `$_SESSION['csrf']` using `hash_equals()`; exits with `419` on mismatch. |
| `flash(string $message, string $type = 'success'): void` | Stores a one-time alert message in `$_SESSION['flash']`. |
| `take_flash(): ?array` | Reads and clears `$_SESSION['flash']` so alerts display once. |
| `post_string(string $key, int $max = 255, bool $required = true): string` | Trims `$_POST[$key]`, validates non-empty (if required) and max length, or throws `InvalidArgumentException`. |
| `post_int(string $key, int $min = 1): int` | Validates integer input >= `$min`, or throws `InvalidArgumentException`. |
| `post_money(string $key, float $min = 0): string` | Validates currency format (`^\d{1,10}(\.\d{1,2})?$`) >= `$min` and formats to 2 decimals. |

---

## Part 3: Backend POST Actions ([app/actions.php](file:///c:/Users/hp/Documents/Codex/2026-11-29/analyse-whole-file-and-extract-whole/outputs/stock-management-system/app/actions.php))

All forms submit via `POST` to [public/actions.php](file:///c:/Users/hp/Documents/Codex/2026-11-29/analyse-whole-file-and-extract-whole/outputs/stock-management-system/public/actions.php), which requires login + CSRF verification and dispatches by `$_POST['action']`:

### Products & Supplier Mappings (Admin)
* **`save_product`**: Inserts or updates a product in `products`. If `supplier_id > 0`, upserts the supplier price in `supplier_products`.
* **`unlink_supplier_product`**: Deletes a specific `(product_id, supplier_id)` mapping from `supplier_products`.
* **`toggle_product`**: Flips `products.status` between `'active'` and `'inactive'`.
* **`delete_product`**: Inside a transaction, locks `inventory` (`FOR UPDATE`), verifies `quantity == 0` and zero references in `purchase_items`, `sale_items`, and `stock_transactions`. Deletes `supplier_products`, `inventory`, and `products` if unreferenced; otherwise throws a clear message suggesting deactivation.

### Categories, Suppliers & Customers
* **`save_category` / `toggle_category` / `delete_category`** *(Admin)*: Create/update categories, toggle active status, or delete if no products reference the category.
* **`save_supplier` / `toggle_supplier` / `delete_supplier`** *(Admin)*: Create/update suppliers (validating email), toggle active status, or delete if no `purchases` reference the supplier (also cleans up `supplier_products`).
* **`save_customer` / `toggle_customer` / `delete_customer`** *(All logged-in users)*: Create/update customers, toggle active status, or delete if no `sales` reference the customer.

### User Management (Admin)
* **`create_user`**: Validates unique email, hashes password (`PASSWORD_DEFAULT`), enforces `MIN_PASSWORD_LENGTH`, and inserts into `users`.
* **`toggle_user`**: Activates/deactivates a user (blocks self-deactivation).
* **`toggle_user_role`**: Switches a user between `'admin'` and `'staff'` (blocks changing own role).
* **`delete_user`**: Deletes a user only if they have no rows in `purchases`, `sales`, or `stock_transactions` (blocks self-deletion).

### Purchase Orders (All logged-in users)
* **`create_purchase`**: Creates a `'draft'` header in `purchases` for an active supplier and redirects to `purchase-<id>`.
* **`add_purchase_item`**: Verifies the purchase is `'draft'` and the product is linked in `supplier_products`. Inserts into `purchase_items` or increments quantity if the product is already on the draft (`ON DUPLICATE KEY UPDATE`).
* **`update_purchase_item`**: Updates `quantity` and `unit_price` of an existing line while the purchase is `'draft'`.
* **`remove_purchase_item`**: Deletes a line from `purchase_items` while the purchase is `'draft'`.
* **`receive_purchase`**: Locks the purchase header and all line items (`FOR UPDATE`), inserts `'purchase_in'` rows into `stock_transactions` (trigger updates `inventory`), and sets `purchases.status = 'received'`, `received_at = NOW()`.

### Sales Orders (All logged-in users)
* **`create_sale`**: Creates a `'draft'` header in `sales` (supports Walk-in `customer_id = NULL` or an active customer) and redirects to `sale-<id>`.
* **`add_sale_item`**: Verifies the sale is `'draft'` and product is `'active'`. Uses submitted `unit_price` or defaults to `products.selling_price`. Merges duplicate lines via `ON DUPLICATE KEY UPDATE`.
* **`update_sale_item` / `remove_sale_item`**: Edits quantity/price or deletes a line on a `'draft'` sale.
* **`complete_sale`**: Locks the sale header and `inventory` rows in ascending `product_id` order (`FOR UPDATE`) to prevent deadlocks, checks `available >= quantity` for every item, inserts `'sale_out'` rows into `stock_transactions`, and sets `sales.status = 'completed'`, `completed_at = NOW()`.

### Adjustments, Reversals & Draft Lifecycle
* **`adjust_stock`** *(Admin)*: Calls MySQL stored procedure `CALL adjust_stock(product_id, user_id, quantity, direction, remarks)` and drains rowsets with `$stmt->nextRowset()` + `$stmt->closeCursor()`.
* **`reverse_order`** *(Admin)*: Reverses a `'received'` purchase or `'completed'` sale inside a transaction by inserting compensating `'reversal_out'` or `'reversal_in'` rows linked via `reversal_of_transaction_id`, then sets status to `'cancelled'`.
* **`cancel_draft`**: Marks a `'draft'` purchase or sale as `'cancelled'`.
* **`delete_draft`**: Permanently deletes a `'draft'` order and its line items inside a transaction.
* **`duplicate_order`**: Clones any purchase or sale (header + line items) into a fresh `'draft'` order and opens it.

---

## Part 4: Pages, Auth & JSON APIs

| File / Route | Access | Purpose |
| :--- | :--- | :--- |
| [public/index.php](file:///c:/Users/hp/Documents/Codex/2026-11-29/analyse-whole-file-and-extract-whole/outputs/stock-management-system/public/index.php) | Mixed | Main router. `dashboard`, `products`, and `inventory` are open to guests; `customers`, `purchases`, `sales`, `transactions`, `purchase-<id>`, `sale-<id>` require login; `categories`, `suppliers`, `reports`, `users` require `admin`. Also loads Notification Center alerts and Dashboard chart data. |
| [public/login.php](file:///c:/Users/hp/Documents/Codex/2026-11-29/analyse-whole-file-and-extract-whole/outputs/stock-management-system/public/login.php) | Public | Email/password sign-in with `password_verify()`, session ID regeneration, CSRF regeneration, and password visibility toggle. |
| [public/register.php](file:///c:/Users/hp/Documents/Codex/2026-11-29/analyse-whole-file-and-extract-whole/outputs/stock-management-system/public/register.php) | Public | Self-service Sign Up. Validates name, unique email, password >= 6 chars, and confirmation; promotes first user on an empty `users` table to `admin` (otherwise `staff`) and auto-logs in. |
| [public/logout.php](file:///c:/Users/hp/Documents/Codex/2026-11-29/analyse-whole-file-and-extract-whole/outputs/stock-management-system/public/logout.php) | POST | Verifies CSRF, clears session cookie, destroys session, and redirects to `login.php`. |
| [public/api/products.php](file:///c:/Users/hp/Documents/Codex/2026-11-29/analyse-whole-file-and-extract-whole/outputs/stock-management-system/public/api/products.php) | Public | JSON search endpoint for the Products table (`q`, `cat`, `status`), returning matching products and `can_edit`. |
| [public/api/search.php](file:///c:/Users/hp/Documents/Codex/2026-11-29/analyse-whole-file-and-extract-whole/outputs/stock-management-system/public/api/search.php) | Mixed | Global search API for the `Ctrl + K` Command Palette. Searches Products (public), Customers/Sales/Purchases/Transactions (logged-in), and Suppliers (admin). |
| [public/api/product_detail.php](file:///c:/Users/hp/Documents/Codex/2026-11-29/analyse-whole-file-and-extract-whole/outputs/stock-management-system/public/api/product_detail.php) | Mixed | Returns full product metadata, live/incoming/reserved stock, linked suppliers, plus recent purchases and stock movement timeline (when logged in) for the Product Detail Drawer. |

---

## Part 5: Database Triggers, Views & Stored Procedure

* **Triggers ([database/triggers.sql](file:///c:/Users/hp/Documents/Codex/2026-11-29/analyse-whole-file-and-extract-whole/outputs/stock-management-system/database/triggers.sql)):**
  * `trg_products_create_inventory` (`AFTER INSERT ON products`): Auto-creates an `inventory` row with `quantity = 0`.
  * `trg_stock_transactions_validate` (`BEFORE INSERT ON stock_transactions`): Locks `inventory` (`FOR UPDATE`), validates draft order lines or reversal directions, and blocks negative stock.
  * `trg_stock_transactions_apply` (`AFTER INSERT ON stock_transactions`): Increments or decrements `inventory.quantity` based on `transaction_type`.
  * `trg_stock_transactions_immutable_update` & `trg_stock_transactions_immutable_delete`: Prevents `UPDATE` or `DELETE` on `stock_transactions` so the ledger remains tamper-proof.
* **Stored Procedure ([database/procedures.sql](file:///c:/Users/hp/Documents/Codex/2026-11-29/analyse-whole-file-and-extract-whole/outputs/stock-management-system/database/procedures.sql)):**
  * `adjust_stock(p_product_id, p_user_id, p_quantity, p_direction, p_reason)`: Validates positive quantity, direction (`adjustment_in`/`adjustment_out`), and reason (>= 3 chars) before inserting into `stock_transactions`.
* **Views:** `low_stock_products`, `inventory_valuation`, `completed_sales_summary`.

---

## Part 6: Frontend JavaScript Modules ([public/assets/app.js](file:///c:/Users/hp/Documents/Codex/2026-11-29/analyse-whole-file-and-extract-whole/outputs/stock-management-system/public/assets/app.js))

* **Theme Switcher**: Persists `light` / `dark` in `localStorage` (`stockdesk-theme`) and toggles `data-theme` on `<html>`.
* **Command Palette (`Ctrl + K` / `Cmd + K`)**: Keyboard-accessible global search modal querying `api/search.php`.
* **Product Detail Drawer (`openProductDrawer`)**: Fetches `api/product_detail.php?id=...` when clicking any `.product-link` or selecting a product from `Ctrl + K`.
* **Notification Center**: Toggles `#notif-panel` on bell click and closes on outside click.
* **List / Kanban View Toggle**: Persists `stockdesk-product-view` (`list` or `kanban`) in `localStorage`.
* **Confirmation & Export**: Intercepts `form[data-confirm]` with `window.confirm()`, and exports `#report-table` to `.csv` via `#export-csv-btn`.
* **Live Product Search & Form Helpers**: Debounced `#product-search` updating `#product-rows` via `api/products.php`, auto-filling `unit_price` on product selection in orders, and toggling `supplier_price` required state.
