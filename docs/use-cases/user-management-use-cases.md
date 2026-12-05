# User management use cases

## UC-U01 Create User Account

**objective** Give a person a sign-in account with the right role.

**event** A new staff member or customer needs access and an administrator sets up the account.

**actors** Administrator

**pre** An administrator is signed in.

**post** Success: a new account with a unique username and email is stored, with the password saved only as a one-way hash. An Active account can sign in right away.

**failure** No account is created. Entries other than the passwords stay in the form for correction.

### Main flow

1. Actor: Open Admin, then Users, and select Add user. System: Show the account form and what each role can do.
2. Actor: Enter username, email, role, status, temporary password, and confirmation. System: Show format hints for the username and password.
3. Actor: Select Create account. System: Validate on the server: unique username and email, valid role, password of 8 to 128 characters that is not the username, and matching confirmation. Hash the password and save the account.
4. Actor: Review the new account. System: Show the account details with a created confirmation.

### Alternatives

- **A1 Invalid values** At step 3, show field errors (username format, email format, short password, password same as username, confirmation mismatch). Keep entries except passwords; repeat step 3.
- **A2 Duplicate username or email** At step 3, say the username is taken or another account uses the email; the actor changes it or cancels.
- **A3 Staff member** To add a staff member with an employee record, use Add employee (UC-E01), which creates both together.
- **A4 Cancel** Return to Users without creating an account.
- **A5 Wrong role or expired form** Signed-out visitors go to login; other roles get Access denied (403). An expired form token saves nothing.

Related: AD-U01. WF-U01 and WF-U01E. Page admin/users/create.php. Rules: helper/users.php.

## UC-U02 Read User Accounts

**objective** Find accounts and check their role, status, linked profile, and sign-in activity.

**event** An administrator reviews who has access or looks up an account before changing it.

**actors** Administrator

**pre** An administrator is signed in. Accounts are loaded from the database.

**post** Matching accounts or a clear empty state are shown. No data are changed, and password hashes are never displayed.

**failure** An invalid or missing user ID shows User not found with a link back to Users.

### Main flow

1. Actor: Open Admin, then Users. System: Show accounts with username, linked name, email, role, status, last sign-in, and counts by role.
2. Actor: Search by username, name, or email, and optionally filter by role or status. System: Apply combined filters on the server and show the matching count or a no-results state.
3. Actor: Select View for an account. System: Show account details, recent failed sign-ins, any sign-in pause, the linked employee or customer profile, and the removal option that applies.
4. Actor: Return to Users. System: Show the list so another account can be selected.

### Alternatives

- **A1 No matches** At step 2, show No matching accounts and a Clear filters link.
- **A2 Sign-in paused** An account paused after 5 failed sign-ins shows a Sign-in paused badge in the list and details.
- **A3 Missing record** At step 3, show User not found and a route back to Users.
- **A4 Role enforcement** Employees and Customers get Access denied (403); signed-out visitors go to the login page.

Related: AD-U02. WF-U02 and WF-U02D. Pages admin/users/index.php and view.php. Rules: helper/users.php.

## UC-U03 Update User Account

**objective** Keep account details, role, and status current, reset a forgotten password, and clear a sign-in pause.

**event** A person changes jobs, leaves, forgets a password, or is locked out after failed sign-ins.

**actors** Administrator

**pre** An administrator is signed in and opens an existing account.

**post** Success: the same user ID holds the revised values. A new password is stored only as a hash. A disabled account is signed out on its next page load.

**failure** Invalid or cancelled changes leave the stored account unchanged.

### Main flow

1. Actor: Select Edit for an account. System: Load username, email, role, and status, and show whether the account is linked to an employee or customer profile.
2. Actor: Change details, role, or status. Optionally enter a new password or tick the box to clear failed sign-ins. System: Show the account safeguards beside the form.
3. Actor: Select Save account. System: Validate on the server, including the safeguards in A2 to A4. Save, hash any new password, and reset failed sign-ins if the box was ticked.
4. Actor: Review the account. System: Show details with a saved confirmation, noting when a new password was set.

### Alternatives

- **A1 Invalid values** Field errors follow UC-U01. Blank password fields keep the current password.
- **A2 Own account** An administrator cannot change their own role or disable their own account.
- **A3 Last active Admin** Demoting or disabling the only active Admin is rejected until another account is an active Admin.
- **A4 Linked profile** An account linked to an employee stays Admin or Employee; one linked to a customer stays Customer.
- **A5 Cancel or missing record** Cancel returns to details unchanged; a missing ID shows User not found.

Related: AD-U03. WF-U03; validation follows WF-U01E. Page admin/users/edit.php. Rules: helper/users.php.

## UC-U04 Delete or Disable User Account

**objective** Remove an unused account, or stop a linked account from signing in while keeping its records.

**event** A person leaves, a customer closes their account, or an account was created by mistake.

**actors** Administrator

**pre** An administrator is signed in and opens an existing account.

**post** Success: an eligible account is deleted, or it remains with Disabled status and can no longer sign in. Cancelling or a blocked action leaves data unchanged.

**failure** Missing records show an error. Linked accounts, your own account, and the only active Admin cannot be deleted.

### Main flow

1. Actor: Select Remove from the list, or Review removal options from account details. System: Show username, role, email, status, linked profile, and the removal rule that applies.
2. Actor: Review whether deletion is allowed. System: For an account with no linked employee or customer profile that is not your own and not the last active Admin, show Confirm delete and Cancel.
3. Actor: Select Confirm delete. System: Recheck the rule inside a database transaction and delete only an eligible account.
4. Actor: Review the result. System: Return to Users with a deleted confirmation.

### Alternatives

- **A1 Linked profile** Deletion is unavailable; offer Confirm disable. An already disabled account needs no change.
- **A2 Own account or last active Admin** Both actions are blocked with an explanation; only Cancel is offered.
- **A3 Cancel** Return to account details with the account unchanged.
- **A4 Stale page** If the account changed after the page loaded, the recheck rejects the action and shows the current options.
- **A5 Wrong role or expired form** Signed-out visitors go to login; other roles get Access denied (403). An expired form token saves nothing.

Related: AD-U04. WF-U04 and WF-U04D. Page admin/users/delete.php. Rules: helper/users.php.
