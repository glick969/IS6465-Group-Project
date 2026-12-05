# Kitten Factory midterm project

Kitten Factory is a front-end prototype for a ski manufacturing company. This combined group package contains Product Management, Raw Material Management, a home page, and a demonstration login page. HTML/CSS pages are saved with the PHP extension, with supplemental JavaScript for validation and temporary interactions. No database is connected.

## Run the project

<<<<<<< HEAD
In the course PHP-enabled environment (PHP 8 with the `pdo_sqlite` extension), open a terminal in this folder:
=======
In the course PHP-enabled environment, open a terminal in this folder:
>>>>>>> 45a02a37dac06c71aee4ae4df83edb284cd40e95

```sh
php -S localhost:8000 router.php
```

<<<<<<< HEAD
Open http://localhost:8000/index.php. The SQLite database is created automatically on the first page load; see [DB/README.md](DB/README.md) for the reset command and test accounts. Always include `router.php`: it blocks web access to the database file, SQL scripts, and helper code.

`preview.py` serves pages without running PHP, so it no longer works for this project.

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
| `assets/`, `images/` | Stylesheet, small scripts, and images |
| `docs/` | Use cases, activity diagrams, wireframes, use case model, and reflections |

## Pages and demonstrations

| Area | Start page | Who | Demonstration | Data |
|---|---|---|---|---|
| Home | index.php | Everyone | Navigate to the modules and the public catalog | Static |
| Login | security/login.php | Everyone | Test accounts below | Database |
| Customer catalog | products/catalog.php | Everyone | Active products and public fields only | Browser sample data |
| Products | products/index.php | Admin, Employee | Create, search/view, edit, and delete/inactivate products | Browser sample data |
| Raw materials | materials/index.php | Admin, Employee | Create, search/view, edit/adjust stock, and delete/inactivate materials | Database |
| Employees | employees/index.php | View: Admin, Employee. Add/edit/remove: Admin | Directory, training records, products responsible for; account created with the employee | Database |
| Admin start page | admin/index.php | Admin | Account, sales, employee, and low-stock summary | Database |
| User management | admin/users/index.php | Admin | Create, search/view, edit (role, status, password reset, unlock), and delete/disable accounts | Database |
| Sales report | admin/sales-report.php | Admin | Net sales by period and month; most and least popular products with responsible employees | Database (JOINs) |

Product examples: P1002 has no dependencies and can be deleted after confirmation; P1001 has transaction history and can be inactivated; P1003 has material requirements that block deletion. A product price update retains its ID. Product stock uses whole pairs; prices and manufacturing costs must be nonnegative.

Material examples: M2003 demonstrates stock adjustments and low-stock indicators. Production use cannot reduce stock below zero, checked again at the moment of saving. Every adjustment records its reason, amount, time, and the signed-in employee. Any adjustment, including an initial count or correction, is inventory history and prevents permanent deletion. M2006 has zero stock, no links, and no history, so it is the eligible deletion example. Units are locked when stock, any adjustment history, or product links exist; the server ignores attempts to change a locked unit.

User and employee examples: accounts linked to an employee or customer profile can be disabled but not deleted; you cannot change your own role, disable yourself, or delete yourself; there is always at least one active Admin. Employees with products, stock adjustments, or orders keep their record and have their sign-in disabled instead of being deleted. Disabled users are signed out on their next page load.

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

Product pages and the customer catalog still keep their edits in browser sessionStorage until they are rewired to the database. `materials/` is a working example of the database pattern to follow, with its shared rules in `helper/materials.php`.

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
| Activity diagrams (AD-P, AD-M, AD-U, AD-E, AD-R01) | docs/activity-diagrams/ (DOT, SVG, PNG) |
| Wireframes for products, materials, login, users, employees, and the sales report | docs/wireframes/ (SVG, PNG) |
| ERD and data dictionary | [ERD SVG](DB/ERD.svg), [ERD PNG](DB/ERD.png), [data dictionary](DB/data-dictionary.md) |
| Product requirements and business rules | docs/requirements/Product_Requirements_and_Business_Rules.docx |
| Team scope and artifact traceability | [Team traceability](docs/requirements/Team_Scope_and_Traceability.md) |
| Combined ethics and critical thinking reflection | [Team reflection](docs/reflection/Team_Reflection.md) |
| Current checks and remaining verification | [Verification record](docs/testing/verification.md) |

=======
Open http://localhost:8000/index.php. There is no build step, package installation, database setup, or external asset dependency. JavaScript must be enabled for interactive demonstrations.

If PHP is unavailable, `python3 preview.py` serves these HTML-only PHP pages for local preview; it does not execute PHP. Passing this preview is not evidence of a PHP runtime test.

## Pages and demonstrations

| Area | Start page | Demonstration |
|---|---|---|
| Home | index.php | Navigate to both modules and the public catalog |
| Login | security/login.php | Fictional employee, administrator, and customer accounts |
| Products | products/index.php | Create, search/view, edit, and delete/inactivate products |
| Customer catalog | products/catalog.php | Active products and public fields only |
| Raw materials | materials/index.php | Create, search/view, edit/adjust stock, and delete/inactivate materials |

Product examples: P1002 has no dependencies and can be deleted after confirmation; P1001 has transaction history and can be inactivated; P1003 has material requirements that block deletion. A product price update retains its ID. Product stock uses whole pairs; prices and manufacturing costs must be nonnegative.

Material examples: M2003 demonstrates stock adjustments and low-stock indicators. Production use cannot reduce stock below zero. Every adjustment records its reason, employee, amount, and time. Any adjustment, including an initial count or correction, is inventory history and prevents permanent deletion. M2006 has zero stock, no links, and no history, so it is the eligible deletion example. Units are locked when stock, any adjustment history, or product links exist.

Login uses the fictional accounts displayed on its page with the password `Workshop-2026`. Employee/admin demonstrations open Raw materials; customer demonstrations open the catalog. Incorrect credentials produce a general error; five failed attempts pause the form for 30 seconds. These behaviors are demonstrations, not real authentication or protection against attacks. Client-side SHA-256 is not the final application's password-storage design.

Temporary changes are stored in sessionStorage for the current tab. The reset controls restore sample records; counters can continue to avoid reusing IDs. Staff pages remain directly accessible. Do not enter real credentials or sensitive information.

## Submission documents

| Deliverable | Location |
|---|---|
| All diagrams and ERD in one visual index | [Design atlas](docs/design-atlas.html) |
| Overall use case model and login model | docs/use-case-model/ |
| Eight CRUD use case documents | docs/use-cases/UC-P01 through UC-P04 and UC-M01 through UC-M04 DOCX files |
| Eight activity diagrams | docs/activity-diagrams/ (DOT, SVG, PNG) |
| Product, material, and login wireframes | docs/wireframes/ (SVG, PNG) |
| ERD and data dictionary | [ERD SVG](DB/ERD.svg), [ERD PNG](DB/ERD.png), [data dictionary](DB/data-dictionary.md) |
| Product requirements and business rules | docs/requirements/Product_Requirements_and_Business_Rules.docx |
| Team scope and artifact traceability | [Team traceability](docs/requirements/Team_Scope_and_Traceability.md) |
| Combined ethics and critical thinking reflection | [Team reflection](docs/reflection/Team_Reflection.md) |
| Current checks and remaining verification | [Verification record](docs/testing/verification.md) |

>>>>>>> 45a02a37dac06c71aee4ae4df83edb284cd40e95
SVG files support zooming; PNGs are convenient for inclusion in documents. Open the design atlas in a browser to review both modules and the proposed data model. Orders, payments, shipping, and returns in the ERD describe later application scope and are not implemented pages in this midterm.

## Team contributions

- Product Management contributor (Member A): product pages and supporting documents, home page, shared styling, overall use case model, product requirements, and reflection contribution; combined documentation and atlas cleanup.
<<<<<<< HEAD
- Tyler Glick (Member B): login and security, raw material pages on the database, user management, employees, the sales report, their use cases, activity diagrams, and wireframes, the database schema and seed data, ERD/data dictionary, and reflection contribution.
=======
- Tyler Glick (Member B): login and raw material pages, material documents and diagrams, ERD/data dictionary, reflection contribution, and revised material history/unit rules.
>>>>>>> 45a02a37dac06c71aee4ae4df83edb284cd40e95
- Both members: review the shared design, explain the submitted work, record their actual contributions, and perform the final merged-project check. Author names and approvals should reflect actual student review.

## Verification status

The latest material history/unit rules passed isolated checks using the actual JavaScript functions. The package was also checked for file completeness, local page/asset links, JavaScript syntax, diagram XML, and use case content consistency. The updated Word requirements document was rendered and visually reviewed. Current merged browser results and screenshot evidence are included; historical Member A browser tests are labeled separately.

The planned full merged front-end browser pass is complete: 65 assertions passed, with 39 responsive checks and a clean 13-page console sweep. See docs/testing/Browser_Verification_Report.md. PHP-engine startup in the course environment remains a separate check because this computer has no PHP runtime. Database authorization and historical transaction persistence are future work, not requirements implemented by this front-end prototype. See the verification record for the limits of each check.

## Sources and AI assistance

Project context comes from the supplied Kitten Factory proposal, two IS6465 lectures, SAD requirements template, and pasted midterm instructions. The original SVG logo and ski illustration were created for this prototype.

AI assisted with drafting code, documentation, diagrams, and checks. Both students remain responsible for reviewing, understanding, and validating what they submit under course policy. No student sign-off, GitHub upload, or Canvas submission is implied by this package.
