# Database

The app uses a SQLite database through PHP's PDO. The database file (`DB/kitten_factory.sqlite`) is built automatically from `schema.sql` and `seed.sql` the first time a page needs it, so a fresh clone works with no setup step. The file is in `.gitignore`, so each teammate has their own local copy and nobody's test data causes merge conflicts.

| File | Purpose |
|---|---|
| `schema.sql` | 13 tables with primary keys, foreign keys, `CHECK` rules, `UNIQUE` rules, and indexes |
| `seed.sql` | Fictional sample data: 414 rows, about 32 per table on average |
| `generate_seed.py` | Script that writes `seed.sql` (run `python3 DB/generate_seed.py DB/seed.sql`, then reset the database) |
| `init_db.php` | Command-line script that builds or rebuilds the database and prints row counts |
| `ERD.svg` / `ERD.png` / `ERD.dot` | Entity relationship diagram (crow's foot notation) |
| `data-dictionary.md` | Tables, columns, rules, relationships, and changes from the suggested course ERD |

## Commands

```sh
php DB/init_db.php           # create the database if it does not exist
php DB/init_db.php --reset   # delete it and rebuild it with fresh seed data
```

Reset whenever `schema.sql` or `seed.sql` changes, or to clear test edits before a demo.

## Rows per table

| Table | Rows | Table | Rows |
|---|---|---|---|
| users | 32 | orders | 30 |
| customers | 21 | order_lines | 55 |
| employees | 11 | payments | 28 |
| employee_training | 22 | shipments | 26 |
| products | 20 | returns | 8 |
| raw_materials | 20 | product_materials | 90 |
| inventory_adjustments | 51 | **Total** | **414** |

## Test accounts

| Username | Password | Role |
|---|---|---|
| bsmith | mysecret | Admin |
| pjones | acrobat | Customer |
| amorgan | Workshop-2026 | Employee |
| srivera | Workshop-2026 | Admin |
| jlee | Workshop-2026 | Customer |
| sames | Workshop-2026 | Customer (Disabled: cannot sign in) |

Every account can also sign in with its email address. All other seeded staff and customers use `Workshop-2026`. Passwords are stored only as `password_hash()` values.

## Sample records kept from the midterm

IDs continue the midterm numbering, so the earlier documents and demos still match: products start at 1001 (shown as P1001) and raw materials at 2001 (shown as M2001).

- P1001 has sales history, P1002 has no sales and no material links, P1003 has material links but no sales, P1004 is inactive with sales history.
- M2001 to M2003 are linked to products and have stock history. M2004 has stock but no history. M2005 is inactive. M2006 has no stock, links, or history (the eligible-deletion example).
- Every material's stock equals the sum of its adjustment history, except M2004, which is kept as a legacy record with no history.
- Every payment equals its order's line total, and returns only point to delivered orders.
- Orders run from December 2025 to November 2026, so the sales report has data for every recent month. pjones has three orders for order-history demos.

## Web access

The database file, SQL scripts, and `init_db.php` must never be downloadable. `DB/.htaccess` blocks them on Apache, and `router.php` blocks them on PHP's built-in server. Always start the built-in server with the router:

```sh
php -S localhost:8000 router.php
```
