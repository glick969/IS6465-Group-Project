# Kitten Factory Final Application Design

Qingtian Shi and Tyler Glick

The workshop uses one database for ski specifications, retail prices, available pairs, and sales. Staff maintain product and customer data. Shoppers see active products and can check out against current inventory.

## Use Case Model

```mermaid
flowchart LR
    Staff["Admin or Employee"] --> Products["Manage products"]
    Staff --> Customers["Manage customer profiles"]
    Visitor["Visitor"] --> Catalog["Browse active skis"]
    Customer["Signed-in Customer"] --> Catalog
    Customer --> Shop["Manage cart and place order"]
    Shop --> Receipt["View own receipt"]
```

## Use Cases

| ID | Actor | Normal flow | Alternative flow |
|---|---|---|---|
| UC-P01 Create Product | Staff | Add ski specifications, prices, finished pairs, responsible employee, and status. Save and open the assigned product ID. | Invalid fields are shown before any insert. |
| UC-P02 Read Products | Staff or catalog visitor | Staff search by name or ID, filter by type or status, and open details. Visitors browse active products, prices, and stock. | Public pages omit manufacturing cost and the responsible employee. |
| UC-P03 Update Product | Staff | Edit the selected product and save under its original ID. | An inventory change since opening the form requires a fresh review. Previous orders keep their unit prices. |
| UC-P04 Remove Product | Staff | Confirm permanent deletion of an unlinked record. | Material links or order history prevent deletion. Inactivation removes the item from the catalog and keeps history. |
| UC-C01 Create Customer Profile | Staff | Select an unlinked Customer sign-in and save name, address, ZIP, and optional phone. | An admin creates an unlinked sign-in in User Management if needed. The app validates eligibility at save time. |
| UC-C02 Read Customer Profiles | Staff | Search by name or username and review the profile, account, and order count. | Non-staff users are denied access. |
| UC-C03 Update Customer Profile | Staff | Change contact information while retaining the customer and account IDs. | Invalid ZIP or state format shows field feedback. |
| UC-C04 Delete Customer Profile | Staff | Confirm deletion of a profile without orders. | Profiles with orders remain in the database. Sign-in accounts are managed separately. |
| UC-S01 Cart and Checkout | Customer with profile | Add items, update quantities, review prices, place a demo order, and view the receipt. | Changed price or inventory returns the customer to the cart. An unsuccessful transaction keeps the cart. A different customer cannot view the receipt. |

## Staff Activity Diagram

```mermaid
flowchart TD
    Directory["Open staff directory"] --> Choice{"Choose action"}
    Choice -->|Read| Details["Search or open details"]
    Choice -->|Create or edit| Validate{"Valid fields?"}
    Validate -->|Yes| Save["Save and open details"]
    Validate -->|No| Feedback["Show field feedback"]
    Choice -->|Remove| Dependencies{"Linked records?"}
    Dependencies -->|None| Remove["Confirm and delete"]
    Dependencies -->|Product links| Inactivate["Offer inactivation"]
    Dependencies -->|Customer orders| Keep["Keep profile"]
```

## Checkout Activity Diagram

```mermaid
flowchart TD
    Cart["Add or update cart items"] --> Review["Review total"]
    Review --> Confirm["Confirm demo order"]
    Confirm --> Check{"Stock and prices match?"}
    Check -->|No| Feedback["Return to cart with feedback"]
    Check -->|Yes| Transaction["Write order, lines, stock and payment"]
    Transaction --> Result{"Save succeeds?"}
    Result -->|Yes| Receipt["Clear cart and show receipt"]
    Result -->|No| Rollback["Roll back and keep cart"]
```

## Final Wireframes

![Directory, cart, and checkout wireframes](../wireframes/WF-Final-Customer-Checkout.svg)

| Screen | Header and main region | Controls and feedback |
|---|---|---|
| Products | Products → Search / Type / Status → Product table | Add, View, Edit, Remove. Table includes price, cost and stock. |
| Product form | Products → Add or Edit → Two-column specifications and inventory fields | Save, Cancel. Field feedback under invalid inputs. |
| Customers | Customers → Search → Name, username, location and action columns | Add, View, Edit, Remove. Details show contact information and order count. |
| Customer form | Customers → Add or Edit → Account selector on Add and contact fields | Save, Cancel. Account setup guidance when no eligible sign-in exists. |
| Catalog | Catalog → Type filter → Product cards with price and available pairs | Add to cart for eligible shoppers. Sold-out products show availability. |
| Cart and checkout | Cart → Item quantities and total → Order review → Receipt | Update, Remove, Review checkout, Place demo order. Stock and price changes appear above the table. |

## ERD and Data Integrity

The [existing ERD](../../DB/ERD.svg) already covers the final features. Customers link to users and orders. Orders link to order lines and payments, and every order line references a product. Products link to employees and product materials. The same SQLite schema and seed data support Tyler’s modules.

Checkout uses one SQLite transaction to recheck the reviewed price and stock, save historical unit prices, reduce inventory, and create a simulated payment when the order total is positive. The receipt joins orders, lines, and products and filters by the signed-in customer. Paid demo orders appear in the sales report.

## Ethics

The catalog keeps manufacturing costs and customer contact information in staff views. Checkout collects no card details and creates only a simulated payment. Inactivation and profile removal restrictions preserve order history. The checkout review gives the customer a chance to approve a changed price.
