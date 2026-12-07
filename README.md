# Kitten Factory final project

# Kitten Factory final project

Kitten Factory is a web application for a small carbon ski workshop. Staff manage products, raw materials, employees, customers, and user accounts, and customers buy skis from the same system. All pages are PHP backed by a SQLite database, with server-side login and role checks. All data are fictional.

## Business objectives

The project proposal set three goals for the workshop, and the final project adds a fourth:

| Objective | How the application meets it |
|---|---|
| Keep product information accurate | Product CRUD keeps specifications, prices, costs, and finished stock in one database, and the customer catalog reads the same live data. |
| Track inventory | Raw material CRUD logs every stock change with a reason and the signed-in employee, flags materials at or below their reorder level, and never lets stock go below zero. |
| Support production planning | The sales report shows net sales by month and the most and least popular products, each with its responsible employee. |
| Sell skis to customers | The cart and checkout place orders against current stock and prices, and every sale lowers stock and appears in the sales report. |

Employees and user management support all four by tying records to real people and limiting each role to the information it needs.

## Run the project

In the course PHP-enabled environment (PHP 8.1+ with the `pdo_sqlite` and `mbstring` extensions), open a terminal in this folder:

```sh
php -S localhost:8000 router.php
```

Open http://localhost:8000/index.php. The SQLite database is created automatically on the first page load; see [DB/README.md](DB/README.md) for the reset command and test accounts. Always include `router.php`: it blocks web access to the database file, SQL scripts, and helper code.

## Folder layout

| Folder | Contents |
|---|---|
| `security/` | Login, logout, and the unauthorized (403) page |
| `helper/` | Shared PHP: database connection, sessions and roles, page layout, and the business rules for each module (not web pages; blocked from direct access) |
| `DB/` | Schema, seed data and its generator, init script, ERD, and data dictionary |
| `admin/` | Admin start page and sales report; `admin/users/` holds user management |
| `employees/` | Employee CRUD |
| `materials/` | Raw material CRUD |
| `products/` | Product CRUD and the public customer catalog |
| `customers/` | Customer profile CRUD |
| `shop/` | Shopping cart, checkout, and order receipt |
| `assets/`, `images/` | Stylesheet, two small scripts (stock-change preview and password show/hide), and images |
| `docs/` | Use cases, activity diagrams, wireframes, use case model, requirements, testing records, and reflections |

## Pages and demonstrations

| Area | Start page | Who | Demonstration | Data |
|---|---|---|---|---|
| Home | index.php | Everyone | Navigate to the modules and the public catalog | Static |
| Login | security/login.php | Everyone | Test accounts below | Database |
| Customer catalog | products/catalog.php | Everyone | Active products and public fields only | Database |
| Products | products/index.php | Admin, Employee | Create, search/view, edit, and delete/inactivate products | Database |
| Customers | customers/index.php | Admin, Employee | Customer profile CRUD | Database |
| Checkout | shop/cart.php | Customer with profile | Place a simulated order | Database and session cart |
| Raw materials | materials/index.php | Admin, Employee | Create, search/view, edit/adjust stock, and delete/inactivate materials | Database |
| Employees | employees/index.php | View: Admin, Employee. Add/edit/remove: Admin | Directory, training records, products responsible for; account created with the employee | Database |
| Admin start page | admin/index.php | Admin | Account, sales, employee, and low-stock summary | Database |
| User management | admin/users/index.php | Admin | Create, search/view, edit (role, status, password reset, unlock), and delete/disable accounts | Database |
| Sales report | admin/sales-report.php | Admin | Net sales by period and month; most and least popular products with responsible employees | Database (JOINs) |

Product examples: P1002 has no dependencies and can be deleted after confirmation; P1001 has transaction history and can be inactivated; P1003 has material requirements that block deletion. A product price update retains its ID. Product stock uses whole pairs; prices and manufacturing costs must be nonnegative.

Material examples: M2003 demonstrates stock adjustments and low-stock indicators. Production use cannot reduce stock below zero, checked again at the moment of saving. Every adjustment records its reason, amount, time, and the signed-in employee. Any adjustment, including an initial count or correction, is inventory history and prevents permanent deletion. M2006 has zero stock, no links, and no history, so it is the eligible deletion example. Units are locked when stock, any adjustment history, or product links exist; the server ignores attempts to change a locked unit.

User and employee examples: accounts linked to an employee or customer profile can be disabled but not deleted; you cannot change your own role, disable yourself, or delete yourself; there is always at least one active Admin. Employees with products, stock adjustments, or orders keep their record and have their sign-in disabled instead of being deleted. Disabled users are signed out on their next page load.

Customer and checkout examples: customer profiles are linked to a Customer sign-in, and profiles with orders cannot be deleted. Sign in as pjones to add skis to the cart and place a simulated order; the order lowers stock, keeps the price charged, and appears in the sales report. A customer can only open their own receipts.

Sales report rules: sales count Paid, Shipped, and Delivered orders by order date at the price on each order line; refunds count returns by return date; net sales = gross − refunds; popularity ranks by net pairs sold (sold − returned), then revenue.

## Database, login, and roles

| Piece | Where | What it does |
|---|---|---|
| Database | `DB/schema.sql`, `DB/seed.sql` | 13 tables, 414 fictional rows; built automatically into `DB/kitten_factory.sqlite` |
| Connection | `helper/db.php` | `db()` returns a shared PDO connection with foreign keys on and exceptions for errors |
| Login | `security/login.php` | Username or email plus password; `password_verify()`; input sanitization; CSRF token; general error message; 5 failed attempts pause sign-in for 30 seconds |
| Session | `helper/auth.php` | Hardened session cookie (HttpOnly, SameSite); new session ID at sign-in; account re-checked on every request; sign-out after 30 idle minutes |
| Logout | `security/logout.php` | POST with CSRF token; clears the session, expires the cookie, and calls `session_destroy()` |
| Roles | `helper/auth.php` | Admin, Employee, Customer. `require_role()` guards every staff page; others see `security/unauthorized.php` (HTTP 403) |

Test accounts: **bsmith / mysecret** (Admin), **pjones / acrobat** (Customer), **amorgan / Workshop-2026** (Employee). Admins land on the Admin start page, employees on Raw materials, and customers on the catalog.

See the [final product, customer, and checkout design](docs/requirements/Qingtian_Final_Design.md) and the [demo and review steps](docs/testing/Qingtian_Final_Demo.md).

### Building a database page

Start every new page with the guard for its roles, use prepared statements for every query, and escape every value you print:

```php
<?php
require_once __DIR__ . '/../helper/layout.php';
$user = require_role(['Admin', 'Employee']);           // or require_login() for any signed-in user

$stmt = db()->prepare('SELECT material_id, material_name FROM raw_materials WHERE status = ?');
$stmt->execute(['Active']);
$materials = $stmt->fetchAll();

page_start('Raw materials', 'Raw materials');          // header and role-aware navigation
foreach ($materials as $m) {
    echo '<p>' . h($m['material_name']) . '</p>';      // h() escapes output
}
page_end('Raw Material Management');
```

Forms that change data must include `<?= csrf_field() ?>` and check `csrf_valid()` before saving. Use `clean_text()` for text input and `redirect()` after a successful save.

## Submission documents

| Deliverable | Location |
|---|---|
| All diagrams and ERD in one visual index | [Design atlas](docs/design-atlas.html) |
| Overall use case model and login model | docs/use-case-model/ |
| CRUD use case documents | docs/use-cases/: products UC-P01 to P04, raw materials UC-M01 to M04, user management UC-U01 to U04, employees UC-E01 to E04 (DOCX, plus a markdown copy per module) |
| Interactive use case: sales report | docs/use-cases/UC-R01_View_Sales_Report.docx |
| Customer CRUD use cases (UC-C01 to C04) | [Final product, customer, and checkout design](docs/requirements/Qingtian_Final_Design.md) |
| Interactive use case: cart and checkout (UC-S01) | [Final product, customer, and checkout design](docs/requirements/Qingtian_Final_Design.md); demo steps in [Qingtian_Final_Demo.md](docs/testing/Qingtian_Final_Demo.md) |
| Activity diagrams (AD-P, AD-M, AD-U, AD-E, AD-R01) | docs/activity-diagrams/ (DOT, SVG, PNG); customer and checkout flows in the [final design](docs/requirements/Qingtian_Final_Design.md) |
| Wireframes for products, materials, login, users, employees, and the sales report | docs/wireframes/ (SVG, PNG); customer and checkout screens in docs/wireframes/WF-Final-Customer-Checkout.svg |
| ERD and data dictionary | [ERD SVG](DB/ERD.svg), [ERD PNG](DB/ERD.png), [data dictionary](DB/data-dictionary.md) |
| Product requirements and business rules (written for the midterm) | docs/requirements/Product_Requirements_and_Business_Rules.docx |
| Team scope and artifact traceability | [Team traceability](docs/requirements/Team_Scope_and_Traceability.md) |
| Business objectives | [Business objectives](#business-objectives) above |
| Combined ethics and critical thinking reflection | [Team reflection](docs/reflection/Team_Reflection.md) |
| CRUD checklist (blank, and checked by another group) | docs/testing/ |
| Final demo and testing steps | [Qingtian_Final_Demo.md](docs/testing/Qingtian_Final_Demo.md); the other files in docs/testing/ are midterm browser checks kept for history |

## Team contributions

- Qingtian Shi: database-backed Product and Customer CRUD, catalog, cart, checkout, and their final documentation.
- Tyler Glick: login and security, raw material pages on the database, user management, employees, the sales report, their use cases, activity diagrams, and wireframes, the database schema and seed data, ERD/data dictionary, and reflection contribution.
- Both members: shared design review, the final merged-project check, and the presentation.

## Sources and AI assistance

Project context comes from the supplied Kitten Factory proposal, two IS6465 lectures, SAD requirements template, and the course project instructions. The original SVG logo and ski illustration were created for this project.

AI assisted with drafting code, documentation, diagrams, and checks.