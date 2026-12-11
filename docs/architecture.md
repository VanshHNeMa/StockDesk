# Database and application architecture

## Three-tier architecture

```mermaid
flowchart LR
  U[Admin or Staff browser] -->|HTML/CSS/Bootstrap; JavaScript/jQuery| P[PHP 8 application]
  P -->|AJAX/HTTP JSON| API[Authenticated PHP endpoints]
  P -->|PDO prepared statements| DB[(MySQL 8 / InnoDB)]
  API -->|PDO prepared statements| DB
  DB --> C[PK/FK/UNIQUE/CHECK constraints]
  DB --> T[Triggers and stored procedure]
  T --> I[Inventory current balance]
  T --> L[Immutable stock movement ledger]
```

## ER diagram

```mermaid
erDiagram
  USERS ||--o{ PURCHASES : records
  USERS ||--o{ SALES : processes
  USERS ||--o{ STOCK_TRANSACTIONS : records
  CATEGORIES ||--o{ PRODUCTS : groups
  PRODUCTS ||--|| INVENTORY : has_balance
  SUPPLIERS ||--o{ PURCHASES : supplies
  SUPPLIERS ||--o{ SUPPLIER_PRODUCTS : offers
  PRODUCTS ||--o{ SUPPLIER_PRODUCTS : sourced_from
  PURCHASES ||--|{ PURCHASE_ITEMS : contains
  PRODUCTS ||--o{ PURCHASE_ITEMS : purchased_as
  CUSTOMERS o|--o{ SALES : places
  SALES ||--|{ SALE_ITEMS : contains
  PRODUCTS ||--o{ SALE_ITEMS : sold_as
  PRODUCTS ||--o{ STOCK_TRANSACTIONS : moves
  PURCHASE_ITEMS o|--o{ STOCK_TRANSACTIONS : received_by
  SALE_ITEMS o|--o{ STOCK_TRANSACTIONS : sold_by
  STOCK_TRANSACTIONS o|--o| STOCK_TRANSACTIONS : reversed_by

  USERS {
    int user_id PK
    string full_name
    string email UK
    string password_hash
    enum role
    enum status
  }
  CATEGORIES {
    int category_id PK
    string category_name UK
    text description
    enum status
  }
  PRODUCTS {
    int product_id PK
    int category_id FK
    string sku UK
    string product_name
    decimal purchase_price
    decimal selling_price
    int minimum_stock
    enum status
  }
  SUPPLIERS {
    int supplier_id PK
    string supplier_name
    string email UK
    string phone
    enum status
  }
  SUPPLIER_PRODUCTS {
    int supplier_product_id PK
    int supplier_id FK
    int product_id FK
    decimal supplier_price
  }
  CUSTOMERS {
    int customer_id PK
    string customer_name
    string email UK
    string phone
    enum status
  }
  PURCHASES {
    bigint purchase_id PK
    int supplier_id FK
    int user_id FK
    datetime purchase_date
    enum status
  }
  PURCHASE_ITEMS {
    bigint purchase_item_id PK
    bigint purchase_id FK
    int product_id FK
    int quantity
    decimal unit_price
  }
  SALES {
    bigint sale_id PK
    int customer_id FK
    int user_id FK
    datetime sale_date
    enum status
  }
  SALE_ITEMS {
    bigint sale_item_id PK
    bigint sale_id FK
    int product_id FK
    int quantity
    decimal unit_price
  }
  INVENTORY {
    int inventory_id PK
    int product_id FK_UK
    bigint quantity
    timestamp updated_at
  }
  STOCK_TRANSACTIONS {
    bigint transaction_id PK
    int product_id FK
    int user_id FK
    bigint purchase_item_id FK
    bigint sale_item_id FK
    bigint reversal_of_transaction_id FK_UK
    enum transaction_type
    int quantity
    timestamp transaction_date
  }
```

## Key invariants

1. `inventory.quantity` never falls below zero.
2. Inventory is created at zero when a product is created.
3. Stock changes only when a `stock_transactions` row is inserted. The after-insert trigger applies the signed quantity to the one inventory balance.
4. Purchase and sale movements match the product, quantity, line item and draft order before posting. Purchases move to `received` and sales to `completed` only after all ledger inserts succeed.
5. Stock ledger rows cannot be edited or deleted. Correct a posted order with a compensating reversal of every movement in that order.
6. A purchase or sale may be posted once. The header row lock, status transition, and transaction make the operation all-or-nothing.
7. `purchase_items.unit_price` and `sale_items.unit_price` preserve transaction-time amounts. Header totals are calculated from line items.
8. Referential history is retained. Master data is deactivated instead of deleted.

## Application request path

1. Browser sends a form or AJAX request with a session cookie and CSRF token.
2. PHP validates fields, session and role; values are sent to PDO prepared statements.
3. MySQL constraints reject invalid relationships and values.
4. For stock posting, PHP starts a transaction, locks order and inventory rows in a stable order, inserts ledger movements, and changes order status.
5. The stock trigger applies balance effects. PHP commits only after all steps succeed; errors cause rollback and a safe user message.
6. JSON endpoints return data; the frontend inserts it with text-safe DOM operations.
