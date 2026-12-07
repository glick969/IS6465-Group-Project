# Customer use cases

## UC-C01 Create Customer Profile

**objective** Give a customer's sign-in account a profile with name, address, and phone so they can shop.

**event** A new customer registers and staff set up their profile.

**actors** Employee or administrator

**pre** An employee or administrator is signed in. A Customer sign-in without a profile exists (made in UC-U01).

**post** Success: a new customer profile is stored and linked to the chosen sign-in. That customer can now use the cart.

**failure** No profile is created. Entries stay in the form for correction.

### Main flow

1. Actor: Open Customers and select Add customer. System: Show the profile form with a list of Customer sign-ins that have no profile yet.
2. Actor: Choose the sign-in account and enter first and last name, street, city, state, ZIP, and optional phone. System: Show each field with its label and length limit.
3. Actor: Select Save customer. System: Validate on the server: required fields and lengths, a two-letter state, a 5-digit ZIP or ZIP+4, and a sign-in that still has no profile. Save the profile.
4. Actor: Review the new customer. System: Show customer details with a created confirmation.

### Alternatives

- **A1 Invalid values** At step 3, show field errors (for example a bad ZIP or state) and keep entries; repeat step 3.
- **A2 No free sign-in** If every Customer sign-in already has a profile, explain that one is needed. Admins get a link to create a Customer account; employees are told to ask an administrator.
- **A3 Account taken** If the chosen sign-in got a profile after the page loaded, nothing is saved and the actor reloads.
- **A4 Cancel** Return to Customers without creating a profile.
- **A5 Wrong role or expired form** Signed-out visitors go to login; Customers get Access denied (403). An expired form token saves nothing.

Related: AD-C01. WF-C01 and WF-C01E. Page customers/create.php. Rules: helper/customers.php.

## UC-C02 Read Customer Profiles

**objective** Find a customer and check their contact details, sign-in, and order count.

**event** Staff answer a customer question or prepare to update a profile.

**actors** Employee or administrator

**pre** An employee or administrator is signed in. Customer profiles are stored in the database.

**post** Matching customers or an empty list are shown. No data are changed.

**failure** An invalid or missing customer ID shows Customer not found and returns to Customers.

### Main flow

1. Actor: Open Customers. System: Show customers with name, username, and city and state, sorted by last name.
2. Actor: Search by name or username. System: Filter on the server and show the matching count.
3. Actor: Select View for a customer. System: Show the username and sign-in status, email, address, phone, and number of orders.
4. Actor: Return to Customers. System: Show the list so another customer can be selected.

### Alternatives

- **A1 No matches** At step 2, the count shows 0 customers; Clear resets the search.
- **A2 Missing record** At step 3, show Customer not found and return to Customers.
- **A3 Privacy** Customer contact details appear only on staff pages, never in the catalog or another customer's pages.
- **A4 Role enforcement** Customers get Access denied (403); signed-out visitors go to the login page.

Related: AD-C02. WF-C02 and WF-C02D. Pages customers/index.php and view.php. Rules: helper/customers.php.

## UC-C03 Update Customer Profile

**objective** Keep a customer's name, address, and phone current.

**event** A customer moves, changes their phone number, or corrects their name.

**actors** Employee or administrator

**pre** An employee or administrator is signed in and opens an existing customer.

**post** Success: the same customer ID and sign-in hold the revised contact details. Past orders are unchanged.

**failure** Invalid or cancelled changes leave the stored profile unchanged.

### Main flow

1. Actor: Select Edit for a customer. System: Load the current contact details. The linked sign-in cannot be changed here.
2. Actor: Revise name, street, city, state, ZIP, or phone. System: Show each field with its label and length limit.
3. Actor: Select Save customer. System: Validate as in UC-C01 and save under the same customer ID.
4. Actor: Review the customer. System: Show details with an updated confirmation.

### Alternatives

- **A1 Invalid values** At step 3, show field errors and keep entries; repeat step 3.
- **A2 Account changes** Username, email, password, and sign-in status are changed in user management (UC-U03).
- **A3 Save failure** If the update fails, keep entries and report that the customer could not be saved.
- **A4 Cancel or missing record** Cancel returns to Customers unchanged; a missing ID shows Customer not found.
- **A5 Wrong role or expired form** Signed-out visitors go to login; Customers get Access denied (403). An expired form token saves nothing.

Related: AD-C03. WF-C03; validation follows WF-C01E. Page customers/edit.php. Rules: helper/customers.php.

## UC-C04 Delete Customer Profile

**objective** Remove a customer profile that has no orders, while keeping order history intact.

**event** A profile was created by mistake or a customer with no orders asks to be removed.

**actors** Employee or administrator

**pre** An employee or administrator is signed in and opens an existing customer.

**post** Success: the profile is deleted and its sign-in account is kept for user management. Cancelling changes nothing.

**failure** Customers with orders cannot be deleted. Missing records show an error.

### Main flow

1. Actor: Select Remove from the list or Remove customer from details. System: Show the customer's name and whether they have order history.
2. Actor: Review whether deletion is allowed. System: For a customer with no orders, explain that the profile will be deleted and the sign-in kept, and show Confirm delete.
3. Actor: Select Confirm delete. System: Delete the profile only if the customer still has no orders.
4. Actor: Review the result. System: Return to Customers with a deleted confirmation.

### Alternatives

- **A1 Order history** Deletion is unavailable and the profile is kept; only Return to customer is offered.
- **A2 Order added** If an order was placed after the page loaded, the delete is refused with an explanation.
- **A3 Sign-in account** To stop the person signing in, disable their account in user management (UC-U04).
- **A4 Cancel** Return to customer leaves the profile unchanged.
- **A5 Wrong role or expired form** Signed-out visitors go to login; Customers get Access denied (403). An expired form token saves nothing.

Related: AD-C04. WF-C04 and WF-C04H. Page customers/delete.php. Rules: helper/customers.php.
