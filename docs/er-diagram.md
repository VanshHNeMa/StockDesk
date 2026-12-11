# Stock Management System - ER Diagram

This entity-relationship diagram reflects the MySQL 8.0 schema in
[`database/schema.sql`](../database/schema.sql).

## Chen ER Diagram

```mermaid
flowchart TD
  %% Entity rectangles, relationship diamonds, and attribute ovals use Chen notation.
   classDef entity fill:#eaf2ff,stroke:#1d4ed8,stroke-width:2px,color:#000000
  classDef relationship fill:#fff4cc,stroke:#a16207,stroke-width:2px,color:#000000
  classDef attribute fill:#ffffff,stroke:#64748b,stroke-width:1px,color:#000000

  USERS[USERS]:::entity
  CATEGORIES[CATEGORIES]:::entity
  PRODUCTS[PRODUCTS]:::entity
  SUPPLIERS[SUPPLIERS]:::entity
  SUPPLIER_PRODUCTS[SUPPLIER_PRODUCTS]:::entity
  CUSTOMERS[CUSTOMERS]:::entity
  PURCHASES[PURCHASES]:::entity
  PURCHASE_ITEMS[PURCHASE_ITEMS]:::entity
  SALES[SALES]:::entity
  SALE_ITEMS[SALE_ITEMS]:::entity
  INVENTORY[INVENTORY]:::entity
  STOCK_TRANSACTIONS[STOCK_TRANSACTIONS]:::entity

  R_USER_PURCHASE{records}:::relationship
  R_USER_SALE{processes}:::relationship
  R_USER_STOCK{records}:::relationship
  R_CATEGORY_PRODUCT{contains}:::relationship
  R_SUPPLIER_OFFER{offers}:::relationship
  R_PRODUCT_OFFER{is offered by}:::relationship
  R_SUPPLIER_PURCHASE{supplies}:::relationship
  R_CUSTOMER_SALE{places}:::relationship
  R_PRODUCT_INVENTORY{has balance}:::relationship
  R_PURCHASE_ITEM{contains}:::relationship
  R_PRODUCT_PURCHASE{appears in}:::relationship
  R_SALE_ITEM{contains}:::relationship
  R_PRODUCT_SALE{appears in}:::relationship
  R_PURCHASE_MOVEMENT{creates movement}:::relationship
  R_SALE_MOVEMENT{creates movement}:::relationship
  R_PRODUCT_MOVEMENT{has movement}:::relationship
  R_REVERSAL{reverses}:::relationship

  USERS ---|1| R_USER_PURCHASE
  R_USER_PURCHASE ---|0..N| PURCHASES
  USERS ---|1| R_USER_SALE
  R_USER_SALE ---|0..N| SALES
  USERS ---|1| R_USER_STOCK
  R_USER_STOCK ---|0..N| STOCK_TRANSACTIONS

  CATEGORIES ---|1| R_CATEGORY_PRODUCT
  R_CATEGORY_PRODUCT ---|0..N| PRODUCTS
  SUPPLIERS ---|1| R_SUPPLIER_OFFER
  R_SUPPLIER_OFFER ---|0..N| SUPPLIER_PRODUCTS
  PRODUCTS ---|1| R_PRODUCT_OFFER
  R_PRODUCT_OFFER ---|0..N| SUPPLIER_PRODUCTS
  SUPPLIERS ---|1| R_SUPPLIER_PURCHASE
  R_SUPPLIER_PURCHASE ---|0..N| PURCHASES
  CUSTOMERS ---|0..1| R_CUSTOMER_SALE
  R_CUSTOMER_SALE ---|0..N| SALES

  PRODUCTS ---|1| R_PRODUCT_INVENTORY
  R_PRODUCT_INVENTORY ---|1| INVENTORY
  PURCHASES ---|1| R_PURCHASE_ITEM
  R_PURCHASE_ITEM ---|0..N| PURCHASE_ITEMS
  PRODUCTS ---|1| R_PRODUCT_PURCHASE
  R_PRODUCT_PURCHASE ---|0..N| PURCHASE_ITEMS
  SALES ---|1| R_SALE_ITEM
  R_SALE_ITEM ---|0..N| SALE_ITEMS
  PRODUCTS ---|1| R_PRODUCT_SALE
  R_PRODUCT_SALE ---|0..N| SALE_ITEMS

  PURCHASE_ITEMS ---|0..N| R_PURCHASE_MOVEMENT
  R_PURCHASE_MOVEMENT ---|0..1| STOCK_TRANSACTIONS
  SALE_ITEMS ---|0..N| R_SALE_MOVEMENT
  R_SALE_MOVEMENT ---|0..1| STOCK_TRANSACTIONS
  PRODUCTS ---|1| R_PRODUCT_MOVEMENT
  R_PRODUCT_MOVEMENT ---|0..N| STOCK_TRANSACTIONS
  STOCK_TRANSACTIONS ---|0..1| R_REVERSAL
  R_REVERSAL ---|0..1| STOCK_TRANSACTIONS

  U_ID(["user_id (PK)"]):::attribute
  U_NAME(["full_name"]):::attribute
  U_EMAIL(["email (UK)"]):::attribute
  U_PASSWORD(["password_hash"]):::attribute
  U_ROLE(["role"]):::attribute
  U_STATUS(["status"]):::attribute
  U_CREATED(["created_at"]):::attribute
  U_UPDATED(["updated_at"]):::attribute
  USERS --- U_ID
  USERS --- U_NAME
  USERS --- U_EMAIL
  USERS --- U_PASSWORD
  USERS --- U_ROLE
  USERS --- U_STATUS
  USERS --- U_CREATED
  USERS --- U_UPDATED

  C_ID(["category_id (PK)"]):::attribute
  C_NAME(["category_name (UK)"]):::attribute
  C_DESCRIPTION(["description"]):::attribute
  C_STATUS(["status"]):::attribute
  C_CREATED(["created_at"]):::attribute
  CATEGORIES --- C_ID
  CATEGORIES --- C_NAME
  CATEGORIES --- C_DESCRIPTION
  CATEGORIES --- C_STATUS
  CATEGORIES --- C_CREATED

  P_ID(["product_id (PK)"]):::attribute
  P_CATEGORY(["category_id (FK)"]):::attribute
  P_SKU(["sku (UK)"]):::attribute
  P_NAME(["product_name"]):::attribute
  P_DESCRIPTION(["description"]):::attribute
  P_PURCHASE_PRICE(["purchase_price"]):::attribute
  P_SELLING_PRICE(["selling_price"]):::attribute
  P_MINIMUM_STOCK(["minimum_stock"]):::attribute
  P_STATUS(["status"]):::attribute
  P_CREATED(["created_at"]):::attribute
  P_UPDATED(["updated_at"]):::attribute
  PRODUCTS --- P_ID
  PRODUCTS --- P_CATEGORY
  PRODUCTS --- P_SKU
  PRODUCTS --- P_NAME
  PRODUCTS --- P_DESCRIPTION
  PRODUCTS --- P_PURCHASE_PRICE
  PRODUCTS --- P_SELLING_PRICE
  PRODUCTS --- P_MINIMUM_STOCK
  PRODUCTS --- P_STATUS
  PRODUCTS --- P_CREATED
  PRODUCTS --- P_UPDATED

  SU_ID(["supplier_id (PK)"]):::attribute
  SU_NAME(["supplier_name"]):::attribute
  SU_EMAIL(["email (UK)"]):::attribute
  SU_PHONE(["phone"]):::attribute
  SU_ADDRESS(["address"]):::attribute
  SU_STATUS(["status"]):::attribute
  SU_CREATED(["created_at"]):::attribute
  SUPPLIERS --- SU_ID
  SUPPLIERS --- SU_NAME
  SUPPLIERS --- SU_EMAIL
  SUPPLIERS --- SU_PHONE
  SUPPLIERS --- SU_ADDRESS
  SUPPLIERS --- SU_STATUS
  SUPPLIERS --- SU_CREATED

  SP_ID(["supplier_product_id (PK)"]):::attribute
  SP_SUPPLIER(["supplier_id (FK)"]):::attribute
  SP_PRODUCT(["product_id (FK)"]):::attribute
  SP_PRICE(["supplier_price"]):::attribute
  SUPPLIER_PRODUCTS --- SP_ID
  SUPPLIER_PRODUCTS --- SP_SUPPLIER
  SUPPLIER_PRODUCTS --- SP_PRODUCT
  SUPPLIER_PRODUCTS --- SP_PRICE

  CU_ID(["customer_id (PK)"]):::attribute
  CU_NAME(["customer_name"]):::attribute
  CU_EMAIL(["email (UK)"]):::attribute
  CU_PHONE(["phone"]):::attribute
  CU_ADDRESS(["address"]):::attribute
  CU_STATUS(["status"]):::attribute
  CU_CREATED(["created_at"]):::attribute
  CUSTOMERS --- CU_ID
  CUSTOMERS --- CU_NAME
  CUSTOMERS --- CU_EMAIL
  CUSTOMERS --- CU_PHONE
  CUSTOMERS --- CU_ADDRESS
  CUSTOMERS --- CU_STATUS
  CUSTOMERS --- CU_CREATED

  PU_ID(["purchase_id (PK)"]):::attribute
  PU_SUPPLIER(["supplier_id (FK)"]):::attribute
  PU_USER(["user_id (FK)"]):::attribute
  PU_DATE(["purchase_date"]):::attribute
  PU_STATUS(["status"]):::attribute
  PU_NOTES(["notes"]):::attribute
  PU_RECEIVED(["received_at"]):::attribute
  PU_CREATED(["created_at"]):::attribute
  PURCHASES --- PU_ID
  PURCHASES --- PU_SUPPLIER
  PURCHASES --- PU_USER
  PURCHASES --- PU_DATE
  PURCHASES --- PU_STATUS
  PURCHASES --- PU_NOTES
  PURCHASES --- PU_RECEIVED
  PURCHASES --- PU_CREATED

  PI_ID(["purchase_item_id (PK)"]):::attribute
  PI_PURCHASE(["purchase_id (FK)"]):::attribute
  PI_PRODUCT(["product_id (FK)"]):::attribute
  PI_QUANTITY(["quantity"]):::attribute
  PI_PRICE(["unit_price"]):::attribute
  PURCHASE_ITEMS --- PI_ID
  PURCHASE_ITEMS --- PI_PURCHASE
  PURCHASE_ITEMS --- PI_PRODUCT
  PURCHASE_ITEMS --- PI_QUANTITY
  PURCHASE_ITEMS --- PI_PRICE

  SA_ID(["sale_id (PK)"]):::attribute
  SA_CUSTOMER(["customer_id (FK, nullable)"]):::attribute
  SA_USER(["user_id (FK)"]):::attribute
  SA_DATE(["sale_date"]):::attribute
  SA_STATUS(["status"]):::attribute
  SA_NOTES(["notes"]):::attribute
  SA_COMPLETED(["completed_at"]):::attribute
  SA_CREATED(["created_at"]):::attribute
  SALES --- SA_ID
  SALES --- SA_CUSTOMER
  SALES --- SA_USER
  SALES --- SA_DATE
  SALES --- SA_STATUS
  SALES --- SA_NOTES
  SALES --- SA_COMPLETED
  SALES --- SA_CREATED

  SI_ID(["sale_item_id (PK)"]):::attribute
  SI_SALE(["sale_id (FK)"]):::attribute
  SI_PRODUCT(["product_id (FK)"]):::attribute
  SI_QUANTITY(["quantity"]):::attribute
  SI_PRICE(["unit_price"]):::attribute
  SALE_ITEMS --- SI_ID
  SALE_ITEMS --- SI_SALE
  SALE_ITEMS --- SI_PRODUCT
  SALE_ITEMS --- SI_QUANTITY
  SALE_ITEMS --- SI_PRICE

  I_ID(["inventory_id (PK)"]):::attribute
  I_PRODUCT(["product_id (FK, UK)"]):::attribute
  I_QUANTITY(["quantity"]):::attribute
  I_UPDATED(["updated_at"]):::attribute
  INVENTORY --- I_ID
  INVENTORY --- I_PRODUCT
  INVENTORY --- I_QUANTITY
  INVENTORY --- I_UPDATED

  ST_ID(["transaction_id (PK)"]):::attribute
  ST_PRODUCT(["product_id (FK)"]):::attribute
  ST_USER(["user_id (FK)"]):::attribute
  ST_PURCHASE_ITEM(["purchase_item_id (FK, nullable)"]):::attribute
  ST_SALE_ITEM(["sale_item_id (FK, nullable)"]):::attribute
  ST_REVERSAL(["reversal_of_transaction_id (FK, UK, nullable)"]):::attribute
  ST_TYPE(["transaction_type"]):::attribute
  ST_QUANTITY(["quantity"]):::attribute
  ST_DATE(["transaction_date"]):::attribute
  ST_REMARKS(["remarks"]):::attribute
  STOCK_TRANSACTIONS --- ST_ID
  STOCK_TRANSACTIONS --- ST_PRODUCT
  STOCK_TRANSACTIONS --- ST_USER
  STOCK_TRANSACTIONS --- ST_PURCHASE_ITEM
  STOCK_TRANSACTIONS --- ST_SALE_ITEM
  STOCK_TRANSACTIONS --- ST_REVERSAL
  STOCK_TRANSACTIONS --- ST_TYPE
  STOCK_TRANSACTIONS --- ST_QUANTITY
  STOCK_TRANSACTIONS --- ST_DATE
  STOCK_TRANSACTIONS --- ST_REMARKS
```

In the diagram, rectangles are entities, diamonds are relationships, and ovals
are attributes. `PK` means primary key, `FK` means foreign key, and `UK` means
unique key. Relationship-end labels show minimum-to-maximum cardinality.

## Compact Chen ER Diagram (Report Version)

This simplified view keeps the main entities and relationships while omitting
attributes and line-item entities to fit a smaller report space.

```mermaid
flowchart LR
   classDef entity fill:#eaf2ff,stroke:#1d4ed8,stroke-width:1px,font-size:10px,color:#000000,font-weight:bold
  classDef relationship fill:#fff4cc,stroke:#a16207,stroke-width:1px,font-size:9px,color:#000000,font-weight:bold

  USERS[USERS]:::entity
  CATEGORIES[CATEGORIES]:::entity
  PRODUCTS[PRODUCTS]:::entity
  SUPPLIERS[SUPPLIERS]:::entity
  CUSTOMERS[CUSTOMERS]:::entity
  PURCHASES[PURCHASES]:::entity
  SALES[SALES]:::entity
  INVENTORY[INVENTORY]:::entity
  STOCK_TRANSACTIONS[STOCK TRANSACTIONS]:::entity

  R_GROUPS{groups}:::relationship
  R_OFFERS{offers}:::relationship
  R_SUPPLIES{supplies}:::relationship
  R_RECORDS_PURCHASE{records}:::relationship
  R_CONTAINS_PURCHASE{contains}:::relationship
  R_PLACES{places}:::relationship
  R_PROCESSES_SALE{processes}:::relationship
  R_CONTAINS_SALE{contains}:::relationship
  R_HAS_INVENTORY{has balance}:::relationship
  R_RECORDS_MOVEMENT{records}:::relationship
  R_PRODUCT_MOVEMENT{moves}:::relationship
  R_REVERSES{reverses}:::relationship

  CATEGORIES ---|1| R_GROUPS
  R_GROUPS ---|0..N| PRODUCTS
  SUPPLIERS ---|0..N| R_OFFERS
  R_OFFERS ---|0..N| PRODUCTS
  SUPPLIERS ---|1| R_SUPPLIES
  R_SUPPLIES ---|0..N| PURCHASES
  USERS ---|1| R_RECORDS_PURCHASE
  R_RECORDS_PURCHASE ---|0..N| PURCHASES
  PURCHASES ---|0..N| R_CONTAINS_PURCHASE
  R_CONTAINS_PURCHASE ---|0..N| PRODUCTS
  CUSTOMERS ---|0..1| R_PLACES
  R_PLACES ---|0..N| SALES
  USERS ---|1| R_PROCESSES_SALE
  R_PROCESSES_SALE ---|0..N| SALES
  SALES ---|0..N| R_CONTAINS_SALE
  R_CONTAINS_SALE ---|0..N| PRODUCTS
  PRODUCTS ---|1| R_HAS_INVENTORY
  R_HAS_INVENTORY ---|1| INVENTORY
  USERS ---|1| R_RECORDS_MOVEMENT
  R_RECORDS_MOVEMENT ---|0..N| STOCK_TRANSACTIONS
  PRODUCTS ---|1| R_PRODUCT_MOVEMENT
  R_PRODUCT_MOVEMENT ---|0..N| STOCK_TRANSACTIONS
  STOCK_TRANSACTIONS ---|0..1| R_REVERSES
  R_REVERSES ---|0..1| STOCK_TRANSACTIONS
```

In this compact view, supplier-product and order-line tables are represented by
their relationships; see the detailed diagram above for those entities.

## Cardinality Summary

| Parent | Relationship | Child |
|---|---|---|
| Category | 1 to many | Product |
| Supplier | 1 to many | Purchase |
| Supplier | many to many | Product, through `supplier_products` |
| Customer | 0 or many sales | Sale |
| Product | 1 to 1 | Inventory balance |
| Purchase | 1 to many | Purchase item |
| Sale | 1 to many | Sale item |
| Product | 1 to many | Purchase item |
| Product | 1 to many | Sale item |
| Purchase item or sale item | 0 or many | Stock transaction |
| Stock transaction | 0 or 1 | Reversal stock transaction |

## Important Constraints

- `supplier_products` enforces one unique supplier-product pair.
- Each purchase and sale can contain a product only once per order.
- `inventory.product_id` is unique, so every product has at most one balance row.
- `stock_transactions.reversal_of_transaction_id` is unique, so a transaction can be reversed at most once.
- `sales.customer_id` is nullable for walk-in or unspecified customers.
- Stock transactions are immutable in application behavior and include optional references to purchase or sale items.
- A stock transaction is linked to a product and the user who recorded it.
