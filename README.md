# StockDesk — DBMS Stock Management System

A PHP 8 / MySQL 8 inventory application inspired by **Odoo Inventory**. Built with HTML5, CSS3, Bootstrap 5, Bootstrap Icons, JavaScript, jQuery, AJAX, PDO prepared statements, InnoDB transactions, foreign keys, constraints, views, triggers, and a stored procedure.

## Features

- **Direct Access & Auth**: Open the application directly to browse the **Overview**, **Products**, and **Inventory** pages as a guest, then **Sign in** (`login.php`) or **Sign up** (`register.php`). The first registered user on a fresh install is promoted to `admin`; subsequent sign-ups default to `staff`.
- **Flexible Password Policy**: Minimum 6 characters (`MIN_PASSWORD_LENGTH` in `app/bootstrap.php`), password hashing (`password_hash`), server-side role checks, CSRF protection, and session regeneration.
- **Odoo-Style Inventory Operations**:
  - **Overview Dashboard**: Operations cards for *Incoming Purchases (To Receive)*, *Outgoing Sales (To Deliver)*, and *Low Stock Alerts*, plus KPI cards and a *Stock by Category* breakdown.
  - **Product Master**: List & Kanban views, live AJAX search, category/status/low-stock filters, cost & selling prices, supplier mappings (link/unlink), **Edit**, **Activate/Deactivate**, and **Safe Delete** (deletes unreferenced 0-stock products; blocks deletion with a clear message if order/ledger history exists).
  - **Forecasted Inventory**: Tracks **On Hand**, **Incoming** (draft purchases), **Reserved** (draft sales), and **Forecasted** stock (`On Hand + Incoming − Reserved`), plus quick stock adjustments with reason presets.
  - **Purchases & Sales Pipeline**: Status filter tabs (*All*, *Draft*, *Received/Completed*, *Cancelled*), order status stepper, **inline line-item editing & removal** on drafts, **Duplicate** order, **Delete Draft**, **Cancel Draft**, **Print** view, and Admin **Order Reversal** with compensating ledger entries.
  - **Categories, Suppliers, Customers & Users**: Full Create, Edit, Activate/Deactivate, Role Toggle (for users), and Safe Delete support.
  - **Immutable Stock Movement Ledger**: Filterable by movement type (`purchase_in`, `sale_out`, `adjustment_in`, `adjustment_out`, `reversal_in`, `reversal_out`).
  - **Reports & Export**: 11 built-in SQL reports with one-click **Export CSV** and **Print**.
  - **Theme & Accessibility**: Light/Dark theme switcher backed by CSS variables, 8px grid spacing, semantic HTML5 landmarks, and `prefers-reduced-motion` support.

## Requirements

- MySQL 8.0.29 or later (tested against MySQL 8.0.46) with InnoDB.
- PHP 8.1+ with PDO MySQL, `mbstring`, and sessions.
- Local web server (XAMPP/Apache) or PHP built-in server for development.

## Install Database in MySQL Workbench

Run these scripts in order on your local MySQL server (or run `database/install.sql` for the combined setup):

1. `database/schema.sql`
2. `database/triggers.sql`
3. `database/procedures.sql`
4. `database/sample_data.sql`

In Workbench, open each file with **File → Open SQL Script**, then execute. The schema script creates `stock_management_db` and its 12 tables without dropping existing data.

## Configure and Run Locally

1. Copy `.env.example` to `.env` in the project root and set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD`. Do not commit `.env`.
2. *(Optional)* Create an initial Admin via CLI (minimum 6 characters), or simply use **Sign up** in the browser on a fresh database:

   ```powershell
   $env:STOCK_ADMIN_PASSWORD = Read-Host 'Choose an initial Admin password' -AsSecureString | ConvertFrom-SecureString -AsPlainText
   php setup/create_admin.php 'Project Admin' admin@example.local
   Remove-Item Env:STOCK_ADMIN_PASSWORD
   ```

3. Start the application from the project root:

   ```powershell
   php -S 127.0.0.1:8000 -t public
   ```

4. Open `http://127.0.0.1:8000/` in your browser.

For XAMPP, configure `.env` and point the document root to `public/`. Keep `app/`, `config/`, `database/`, `setup/`, and `.env` outside the public web root.

## Operating Rules

- **Delete vs. Deactivate**: Products, categories, suppliers, customers, and users with no order/ledger history and zero stock can be **deleted permanently**. Records referenced by historical orders or stock movements are protected by foreign keys and should be **deactivated** instead.
- **Purchases**: Create a draft purchase, add products linked to that supplier (edit quantities/prices or remove lines while in draft), then click **Receive goods** to post stock.
- **Sales**: Create a draft sale (or walk-in sale), add active in-stock products, then click **Complete sale**. The app locks inventory rows in ascending product ID order and prevents negative stock.
- **Stock Adjustments & Reversals**: Admins can record adjustments (`Inventory → Stock adjustment`) or reverse completed/received orders, which always appends compensating rows to `stock_transactions`.

## Database Design

Uses the 12 core tables unchanged: `users`, `categories`, `products`, `suppliers`, `supplier_products`, `customers`, `purchases`, `purchase_items`, `sales`, `sale_items`, `inventory`, and `stock_transactions`, along with views `low_stock_products`, `inventory_valuation`, and `completed_sales_summary`.
