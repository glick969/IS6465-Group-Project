# Qingtian Shi Final Demo and Peer Review

## Setup

Run php DB/init_db.php and php -S localhost:8000 router.php from the project root. Use a fresh database for the team recording. Sign in as bsmith for staff tasks and pjones for checkout. The fictional passwords are listed in DB/README.md. Before recording, make an unlinked Customer account using Admin → Manage users → Add user.

## Recording Script and Actions

**0:00–0:30 · Introduction**
“Hi, I’m Qingtian Shi. I’ll show Product Management, Customer Management, and checkout. These features let the workshop manage inventory and customers in the same system shoppers use to order skis.”

**0:30–1:45 · Products**
“I’m signed in as an administrator. I’ll create a ski with a price, a cost, and finished stock, then find it and update its price. I can delete this unused ski after confirming. When a ski has been sold or has material requirements, I can inactivate it to preserve the linked records.”
Create, search, open, edit and delete the test ski. Open the removal page for P1001 to show the inactivation option.

**1:45–3:00 · Customers**
“I’ll link a test account to a new customer profile, find it in the directory, and edit the city. This profile has no orders and can be deleted. A profile with orders is protected so the workshop can retain its sales history.”
Use the unlinked Customer account, then open an existing customer with orders to show the removal restriction.

**3:00–4:35 · Checkout**
“I’m now signed in as a shopper. The catalog shows active ski models and available stock. I’ll add a ski to the cart, change the quantity, and confirm the order. The order stores the unit price and reduces stock. This is a simulated payment, so the page never asks for card details.”
Show the receipt, check stock in the staff window, and open the sales report with a date range that includes today.

**4:35–5:20 · Code organization**
“The pages reuse shared authentication and role checks. Our prepared SQL statements handle the data. Checkout saves the order, payment and stock changes together. The receipt query matches both the order and the signed-in customer.”
Show helper/auth.php, helper/shop.php, and shop/order.php.

## Peer Review Rows

| ID | Review action |
|---|---|
| UC-P01 | Add a valid product and verify it appears after reload. |
| UC-P02 | Search and filter the product directory and compare the public catalog. |
| UC-P03 | Edit price and verify the saved value and unchanged product ID. |
| UC-P04 | Delete an unused product and show a linked product’s inactivation option. |
| UC-C01 | Link an unlinked Customer account to a new profile. |
| UC-C02 | Search the directory and verify the profile displays saved data. |
| UC-C03 | Edit city and verify that it persists after reload. |
| UC-C04 | Delete a profile without orders and verify a linked profile is retained. |
| UC-S01 | Add, update and remove cart items, purchase an available product, and verify receipt, stock, sale, and ownership. |

Transfer the eight CRUD rows to the official team checklist. The peer group records its own pass results and comments.

## Local Verification

The PHP server and actual SQLite app were exercised through HTTP requests with separate cookie sessions. Verified seeded logins, staff route denial for customers, the public catalog, both CRUD sets, invalid price and ZIP feedback, linked records, stock-limit checks, cart updates, changed checkout price, receipt ownership, repeated checkout submission, and the existing sales report. SQLite inspection confirmed the purchase quantity, historical unit price, simulated payment, stock deduction, and foreign-key integrity. The course recording and peer-group review are collaborative items.
