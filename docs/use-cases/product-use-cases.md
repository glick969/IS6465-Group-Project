# Product use cases

## UC-P01 Create Product

**objective** Create a complete record for a ski model the workshop sells.

**event** The workshop designs a new ski or starts selling a new size.

**actors** Employee or administrator

**pre** An employee or administrator is signed in.

**post** Success: a new product with the next ID (for example P1021) is stored in the database. An Active product appears in the customer catalog.

**failure** No product is created. Invalid values stay in the form for correction; cancelling leaves the database unchanged.

### Main flow

1. Actor: Open Products and select Add product. System: Show the product form with ski type, construction, responsible employee, and status choices.
2. Actor: Enter the specifications, prices, finished pairs, responsible employee, and status. System: Show each field with its label and unit.
3. Actor: Select Save product. System: Validate on the server: name required, listed type and construction, positive whole length, prices of zero or more with up to two decimals, whole pairs, and an existing employee. Save the product.
4. Actor: Review the new product. System: Show product details with a created confirmation.

### Alternatives

- **A1 Invalid values** At step 3, show field errors (for example a negative price or a missing employee) and keep entries; repeat step 3.
- **A2 Save failure** If the insert fails, keep entries and report that the product could not be saved.
- **A3 Cancel** Return to Products without creating a product.
- **A4 Inactive status** A product saved as Inactive is stored but stays out of the customer catalog.
- **A5 Wrong role or expired form** Signed-out visitors go to login; Customers get Access denied (403). An expired form token saves nothing.

Related: AD-P01. WF-P01 and WF-P01E. Page products/create.php. Rules: helper/products.php.

## UC-P02 Read Products

**objective** Find product records for staff, and show customers the skis they can buy.

**event** Staff check prices and stock, or a shopper browses the catalog.

**actors** Employee or administrator; customer or visitor for the catalog

**pre** Products are stored in the database. The staff list needs an employee or administrator to be signed in.

**post** Matching products or a clear empty state are shown. No data are changed.

**failure** An invalid or missing product ID shows Product not found and returns to Products.

### Main flow

1. Actor: Open Products. System: Show every product with ID, name, specifications, selling price, manufacturing cost, pairs, and status.
2. Actor: Search by name or ID (for example P1001), and optionally filter by ski type or status. System: Apply combined filters on the server and show the matching count.
3. Actor: Select View for a product. System: Show specifications, selling price, manufacturing cost, finished pairs, responsible employee, and status.
4. Actor: Open the customer catalog. System: Show only Active products with specifications, selling price, and pairs available or Sold out, filterable by type.

### Alternatives

- **A1 No matches** At step 2, the list is empty and the count shows 0 products; Clear resets the filters.
- **A2 Missing record** At step 3, show Product not found and return to Products.
- **A3 Public fields only** The catalog never shows manufacturing cost, the responsible employee, or Inactive products.
- **A4 Role enforcement** Customers get Access denied (403) on staff product pages; signed-out visitors go to login. Anyone can open the catalog.

Related: AD-P02. WF-P02, WF-P02D, and WF-P02C. Pages products/index.php, view.php, and catalog.php. Rules: helper/products.php.

## UC-P03 Update Product

**objective** Keep a product's specifications, prices, stock, and status current under the same ID.

**event** A price changes, finished pairs are counted, or a product is retired.

**actors** Employee or administrator

**pre** An employee or administrator is signed in and opens an existing product.

**post** Success: the same product ID holds the revised values. Earlier orders keep the price charged at the time of sale.

**failure** Invalid or cancelled changes leave the stored product unchanged.

### Main flow

1. Actor: Select Edit for a product. System: Load the current values into the product form. The ID is not editable.
2. Actor: Revise any field, including price, finished pairs, or status. System: Remember the finished pairs shown when the form was opened.
3. Actor: Select Save product. System: Validate as in UC-P01, then save only if finished pairs have not changed since the form was opened.
4. Actor: Review the revised product. System: Show details with an updated confirmation.

### Alternatives

- **A1 Invalid values** At step 3, show field errors and keep entries; repeat step 3.
- **A2 Stock changed** If a sale changed finished pairs after the form opened, nothing is saved and the actor is asked to review the current values.
- **A3 Set Inactive** Saving with Inactive status removes the product from the catalog and keeps its history.
- **A4 Cancel or missing record** Cancel returns to Products unchanged; a missing ID shows Product not found.
- **A5 Wrong role or expired form** Signed-out visitors go to login; Customers get Access denied (403). An expired form token saves nothing.

Related: AD-P03. WF-P03; validation follows WF-P01E. Page products/edit.php. Rules: helper/products.php.

## UC-P04 Delete or Inactivate Product

**objective** Remove an unused product, or retire a product with history so its records stay intact.

**event** A product was entered by mistake or the workshop stops making it.

**actors** Employee or administrator

**pre** An employee or administrator is signed in and opens an existing product.

**post** Success: an eligible product is deleted, or the product remains with Inactive status. Cancelling changes nothing.

**failure** Missing records show an error. Products with order history or material requirements cannot be permanently deleted.

### Main flow

1. Actor: Select Remove from the list or Remove product from details. System: Show the product name and whether it has order history or material requirements.
2. Actor: Review whether deletion is allowed. System: For a product with no orders and no material requirements, show Confirm delete.
3. Actor: Select Confirm delete. System: Delete only if the product still has no orders and no material requirements.
4. Actor: Review the result. System: Return to Products with a deleted confirmation.

### Alternatives

- **A1 Order history or materials** Deletion is unavailable; offer Confirm mark inactive, which hides the product from the catalog. An already inactive product needs no change.
- **A2 Dependency added** If an order or material link was added after the page loaded, the delete is refused and the current options are shown.
- **A3 Cancel** Return to product leaves it unchanged.
- **A4 Missing record** Show Product not found and return to Products.
- **A5 Wrong role or expired form** Signed-out visitors go to login; Customers get Access denied (403). An expired form token saves nothing.

Related: AD-P04. WF-P04, WF-P04B, and WF-P04H. Page products/delete.php. Rules: helper/products.php.
