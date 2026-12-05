# Employee use cases

## UC-E01 Create Employee

**objective** Add a staff member and their sign-in account in one step.

**event** The workshop hires someone.

**actors** Administrator

**pre** An administrator is signed in.

**post** Success: a new employee with the next ID (for example E12) and a linked Admin or Employee account are stored together. The employee can sign in with the temporary password.

**failure** Nothing is saved if any value is invalid or either insert fails.

### Main flow

1. Actor: Open Employees and select Add employee. System: Show employee fields and sign-in account fields; the hire date defaults to today.
2. Actor: Enter first and last name, position, hire date, username, work email, role, and password twice. System: Show format hints and suggest a username pattern.
3. Actor: Select Add employee. System: Validate both parts on the server: names, position, hire date not in the future, unique username and email, staff role, and password rules. Save the account and employee in one transaction.
4. Actor: Review the new employee. System: Show employee details with a confirmation naming the new ID and username.

### Alternatives

- **A1 Invalid values** At step 3, show field errors for both parts and keep entries except passwords; repeat step 3.
- **A2 Duplicate username or email** At step 3, identify the conflict; the actor changes it or cancels.
- **A3 Customer role** Rejected. Employees must be Admin or Employee; customer accounts are managed separately.
- **A4 Save failure or cancel** A failed insert rolls back both records and keeps entries. Cancel returns to Employees with nothing saved.
- **A5 Wrong role or expired form** Signed-out visitors go to login; other roles get Access denied (403). An expired form token saves nothing.

Related: AD-E01. WF-E01; validation follows WF-U01E. Page employees/create.php. Rules: helper/employees.php.

## UC-E02 Read Employees

**objective** Look up staff, their positions, training, and the products they are responsible for.

**event** Staff need to know who handles a product or whether someone is trained for a task.

**actors** Employee or administrator

**pre** An employee or administrator is signed in. Employee records are loaded from the database.

**post** Matching employees or a clear empty state are shown. No data are changed.

**failure** An invalid or missing employee ID shows Employee not found with a link back to Employees.

### Main flow

1. Actor: Open Employees. System: Show the directory with name and ID, position, hire date, role, training count, and product count.
2. Actor: Search by name or position, and optionally filter by role. System: Apply combined filters on the server and show the matching count or a no-results state.
3. Actor: Select View for an employee. System: Show details with length of service, training records (newest first), products they are responsible for, and counts of stock adjustments and orders.
4. Actor: Return to Employees. System: Show the directory so another employee can be selected.

### Alternatives

- **A1 No matches** At step 2, show No matching employees and a Clear filters link.
- **A2 Missing record** At step 3, show Employee not found and a route back to Employees.
- **A3 Employee or Admin view** Employees see the directory and details only. Admins also see the username, email, Edit and Remove links, and removal options.
- **A4 Role enforcement** Customers get Access denied (403); signed-out visitors go to the login page.

Related: AD-E02. WF-E02 and WF-E02D. Pages employees/index.php and view.php. Rules: helper/employees.php.

## UC-E03 Update Employee

**objective** Keep employee details current and record completed training.

**event** An employee changes position, a hire date needs correcting, or someone finishes training.

**actors** Administrator

**pre** An administrator is signed in and opens an existing employee.

**post** Success: the same employee ID holds the revised details, or a new training record is stored. Account changes (role, email, password, status) are made in UC-U03.

**failure** Invalid or cancelled changes leave the stored employee unchanged.

### Main flow

1. Actor: Select Edit or add training for an employee. System: Load the details form, a training form, and an account summary that links to user management.
2. Actor: Revise name, position, or hire date, or enter a training name and completion date. System: Suggest common training courses.
3. Actor: Select Save details or Add training. System: Validate on the server: names and position required, hire date not in the future; training name required, completed between the hire date and today. Save.
4. Actor: Review the employee. System: Show details and training records with a saved confirmation.

### Alternatives

- **A1 Invalid details** At step 3, show field errors and keep entries; repeat step 3.
- **A2 Invalid training date** A completion date before the hire date or in the future is rejected with the allowed range.
- **A3 Account change** Role, email, password, and sign-in status are not on this page; a link opens UC-U03.
- **A4 Cancel or missing record** Cancel returns to details unchanged; a missing ID shows Employee not found.
- **A5 Wrong role or expired form** Signed-out visitors go to login; other roles get Access denied (403). An expired form token saves nothing.

Related: AD-E03. WF-E03; validation follows WF-U01E. Page employees/edit.php. Rules: helper/employees.php.

## UC-E04 Delete Employee or Disable Sign-in

**objective** Remove an employee entered by mistake, or stop a departed employee from signing in while keeping their work history.

**event** An employee leaves, or a record was entered by mistake.

**actors** Administrator

**pre** An administrator is signed in and opens an existing employee.

**post** Success: an eligible employee is deleted with their training records and sign-in account, or the employee record stays and the sign-in is disabled. Cancelling or a blocked action changes nothing.

**failure** Employees with products, stock adjustments, or orders cannot be deleted. Your own record and the only active Admin are blocked.

### Main flow

1. Actor: Select Remove from the directory, or Review removal options from employee details. System: Show name, ID, position, role, sign-in status, and a work history summary.
2. Actor: Review whether deletion is allowed. System: For an employee with no products, stock adjustments, or orders, show Confirm delete and Cancel and say how many training records will be removed.
3. Actor: Select Confirm delete. System: Recheck the rule inside a transaction, then delete the training records, employee, and sign-in account.
4. Actor: Review the result. System: Return to Employees with a deleted confirmation.

### Alternatives

- **A1 Work history** Deletion is unavailable; offer Confirm disable sign-in. An already disabled sign-in needs no change.
- **A2 Own record or last active Admin** Both actions are blocked with an explanation; only Cancel is offered.
- **A3 Cancel** Return to employee details with nothing changed.
- **A4 Stale page** If work history was added after the page loaded, the recheck rejects the delete and shows the current options.
- **A5 Wrong role or expired form** Signed-out visitors go to login; other roles get Access denied (403). An expired form token saves nothing.

Related: AD-E04. WF-E04 and WF-E04H. Page employees/delete.php. Rules: helper/employees.php.
