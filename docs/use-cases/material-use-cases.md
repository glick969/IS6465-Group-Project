# Raw material use cases

## UC-M01 Create Raw Material

**objective** Create a complete record for a material used to build skis.

**event** The workshop starts using a new material or supplier part.

**actors** Employee or administrator

**pre** An employee or administrator is signed in. Customers and signed-out visitors cannot open the form.

**post** Success: a new material with a unique ID is stored in the database. A starting quantity above zero is logged as an initial count under the signed-in employee.

**failure** No record is created. Invalid values stay in the form for correction; cancelling leaves the database unchanged.

### Main flow

1. Actor: Open Raw materials and select Add material. System: Display the form and identify required and optional fields.
2. Actor: Enter name, description, unit, unit cost, starting quantity, reorder level, purchase date, and status. System: Present unit choices, amount hints, and the low-stock threshold explanation.
3. Actor: Select Add material. System: Validate fields and a unique name on the server. Save the material and log any starting quantity as an initial count in one transaction.
4. Actor: Review the new material. System: Display material details and a saved confirmation.

### Alternatives

- **A1 Invalid values** At step 3, show field errors (missing unit, negative cost or quantity, future purchase date) and keep entries; repeat step 3.
- **A2 Duplicate name** At step 3, name the existing record (for example M2001); the actor renames the material or cancels.
- **A3 Cancel** Before saving, Cancel returns to the list without creating a material.
- **A4 Save failure** Roll back the transaction, keep the form values, and explain that the material could not be saved.
- **A5 Wrong role or expired form** Signed-out visitors go to login; Customers get Access denied (403). An expired form token saves nothing.

Related: AD-M01. WF-M01 and WF-M01E. Page materials/create.php. Rules: proposal; DB/data-dictionary.md.

## UC-M02 Read Raw Materials

**objective** Find material records, stock levels, and costs, and identify materials that need reordering.

**event** An employee checks stock before production or purchasing.

**actors** Employee or administrator

**pre** An employee or administrator is signed in. Material records are loaded from the database.

**post** Matching records or a clear empty state are shown, and low-stock materials are flagged. No material data are changed.

**failure** An invalid or missing material ID produces a material-not-found message; the employee can return to the list.

### Main flow

1. Actor: Open Raw materials. System: Show material records with unit, unit cost, quantity on hand, reorder level, status, low-stock indicators, and summary counts.
2. Actor: Enter name/ID and optionally select stock level or status. System: Apply combined filters on the server and show the matching count or a no-results state.
3. Actor: Select View for a record. System: Show full details, a low-stock warning when it applies, linked products, and stock change history with the employee who recorded each change, newest first.
4. Actor: Return to Raw materials. System: Show the list so another record can be selected.

### Alternatives

- **A1 Low stock only** At step 2, choosing Low stock only lists active materials whose quantity on hand is at or below their reorder level.
- **A2 No matches** At step 2, show a no-results explanation and let the actor clear or change filters.
- **A3 Missing record** At step 3, show Material not found and a route back to Raw materials.
- **A4 Role enforcement** Customers get Access denied (403) and signed-out visitors go to the login page. Unit costs are only sent to staff pages.

Related: AD-M02. WF-M02 and WF-M02D. Pages materials/index.php and view.php. Rules: proposal; DB/data-dictionary.md.

## UC-M03 Update Raw Material

**objective** Keep material details current and log every stock change.

**event** A delivery arrives, material is used, a count is corrected, or cost changes.

**actors** Employee or administrator

**pre** A staff member is signed in and opens an existing material.

**post** Success: the same ID identifies the revised material in the database. Each stock change is logged with reason, amount, the signed-in employee, and time.

**failure** Invalid or cancelled changes leave the stored record unchanged. A change that would take stock below zero is rejected.

### Main flow

1. Actor: Select Edit for an existing material. System: Load current details. Show quantity on hand as read only; the ID is not editable.
2. Actor: Revise details, or choose a stock-change reason and amount. System: Show a live preview of the new quantity on hand. The signed-in employee is recorded automatically.
3. Actor: Select Save details or Record adjustment. System: Validate on the server. Save details under the same ID, or apply the signed change and log it in one transaction.
4. Actor: Review the revised material. System: Show details and stock history with a saved confirmation.

### Alternatives

- **A1 Invalid values** At step 3, keep entries and show field errors (duplicate name, negative cost or reorder level, missing reason, zero amount); repeat step 3.
- **A2 Stock below zero** Reject a subtraction larger than the quantity on hand. The check repeats at save time, so two people cannot overdraw the same stock.
- **A3 Unit locked** If the material has stock, stock history, or product links, the unit cannot be changed.
- **A4 Cancel** Return to details with stored values unchanged.
- **A5 Missing record or save failure** Show Material not found, or keep entries and report the failed save.

Related: AD-M03. WF-M03 and WF-M03A; validation follows WF-M01E. Page materials/edit.php. Rules: proposal; DB/data-dictionary.md.

## UC-M04 Delete or Inactivate Raw Material

**objective** Remove an unused material with zero stock, or retire a linked material while preserving its history.

**event** An employee identifies a duplicate, mistaken, or discontinued material.

**actors** Employee or administrator

**pre** An employee or administrator is signed in and opens an existing material.

**post** Success: an eligible record is deleted from the database, or the material remains with Inactive status. Cancelling or a blocked action leaves data unchanged.

**failure** Missing records show an error. Materials with product links, any stock history, or stock on hand cannot be permanently deleted.

### Main flow

1. Actor: Select Delete material or Review removal options from a material record. System: Display the material identity, stock on hand, product links, and history summary.
2. Actor: Review whether removal is eligible. System: For a record with zero stock, no product links, and no stock history, show Confirm delete and Cancel.
3. Actor: Select Confirm delete. System: Recheck the rules inside a database transaction and delete only an eligible record.
4. Actor: Review the result. System: Return to Raw materials with a removal confirmation.

### Alternatives

- **A1 Product links or history** At step 2, disable permanent deletion and offer Confirm mark inactive; an already inactive record needs no change. Any logged stock change counts as history.
- **A2 Stock on hand** With no links or history but stock above zero, disable deletion and offer Confirm mark inactive.
- **A3 Cancel** Before confirmation, return to details and preserve the material.
- **A4 Stale page** If links or history were added after the page loaded, the recheck rejects the delete and shows the current options.
- **A5 Wrong role or expired form** Signed-out visitors go to login; Customers get Access denied (403). An expired form token saves nothing.

Related: AD-M04. WF-M04, WF-M04H, and WF-M04S. Page materials/delete.php. Rules: proposal; DB/data-dictionary.md.
