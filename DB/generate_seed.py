"""Usage: python3 DB/generate_seed.py DB/seed.sql   (needs PHP on the PATH for password_hash)
Generate DB/seed.sql for Kitten Factory. Deterministic (fixed random seed).
Keeps the midterm sample records (P1001-P1004, M2001-M2006, E01, E02) so docs and demos still match.
All people, emails, addresses, and phone numbers are fictional."""
import random, subprocess, sys
from datetime import date, datetime, timedelta

random.seed(6465)
OUT = sys.argv[1]
DEMO_PASSWORD = "Workshop-2026"


def php_hash(pw):
    # PHP's own password_hash(), so password_verify() matches exactly.
    return subprocess.run(["php", "-r", "echo password_hash($argv[1], PASSWORD_DEFAULT);", pw],
                          capture_output=True, text=True, check=True).stdout


def q(v):
    if v is None:
        return "NULL"
    if isinstance(v, (int, float)):
        return repr(round(v, 2)) if isinstance(v, float) else str(v)
    return "'" + str(v).replace("'", "''") + "'"


rows = {}
def add(table, cols, values):
    rows.setdefault(table, (cols, []))[1].append(values)


# ---------- Employees and staff accounts ----------
staff = [  # (first, last, position, hire_date, role, email)
    ("Alex", "Morgan", "Production Lead", "2020-03-02", "Employee", "employee@kittenfactory.test"),
    ("Sam", "Rivera", "Workshop Manager", "2019-06-17", "Admin", "admin@kittenfactory.test"),
    ("Taylor", "Brooks", "Operations Director", "2019-01-07", "Admin", "taylor.brooks@kittenfactory.test"),
    ("Jamie", "Chen", "Layup Technician", "2021-09-13", "Employee", "jamie.chen@kittenfactory.test"),
    ("Riley", "Patel", "Press Operator", "2022-01-10", "Employee", "riley.patel@kittenfactory.test"),
    ("Casey", "Nguyen", "Finishing Technician", "2022-05-23", "Employee", "casey.nguyen@kittenfactory.test"),
    ("Morgan", "Ellis", "Quality Inspector", "2021-11-01", "Employee", "morgan.ellis@kittenfactory.test"),
    ("Drew", "Holloway", "Inventory Coordinator", "2023-02-06", "Employee", "drew.holloway@kittenfactory.test"),
    ("Avery", "Santos", "Customer Service Rep", "2023-08-14", "Employee", "avery.santos@kittenfactory.test"),
    ("Quinn", "Larsen", "Base Grinder", "2024-04-01", "Employee", "quinn.larsen@kittenfactory.test"),
    ("Bob", "Smith", "Systems Administrator", "2024-08-19", "Admin", "bsmith@kittenfactory.test"),
]
# Course test accounts: username -> password. Everyone else uses DEMO_PASSWORD.
TEST_PASSWORDS = {"bsmith": "mysecret", "pjones": "acrobat"}
def username_for(first, last):
    return (first[0] + last).lower()
user_id = 0
for i, (first, last, pos, hired, role, email) in enumerate(staff, 1):
    user_id += 1
    uname = username_for(first, last)
    add("users", ["user_id", "username", "email", "password_hash", "role", "status", "created_at"],
        [user_id, uname, email, php_hash(TEST_PASSWORDS.get(uname, DEMO_PASSWORD)), role, "Active", f"{hired} 08:00:00"])
    add("employees", ["employee_id", "user_id", "first_name", "last_name", "position", "hire_date"],
        [i, user_id, first, last, pos, hired])

# ---------- Customers ----------
customers = [
    ("Jordan", "Lee", "customer@kittenfactory.test"), ("Harper", "Quinn", None), ("Elliot", "Ward", None),
    ("Sydney", "Park", None), ("Reese", "Calder", None), ("Logan", "Tate", None), ("Peyton", "Hale", None),
    ("Cameron", "Ortiz", None), ("Rowan", "Fischer", None), ("Blake", "Moreno", None), ("Emerson", "Vance", None),
    ("Finley", "Shaw", None), ("Hayden", "Ruiz", None), ("Kendall", "Price", None), ("Marley", "Dunn", None),
    ("Parker", "Wolfe", None), ("Sawyer", "Lopez", None), ("Teagan", "Ramsey", None), ("Dakota", "Byrne", None),
    ("Skyler", "Ames", None), ("Pat", "Jones", "pjones@example.com"),
]
cities = [("Salt Lake City", "84101"), ("Park City", "84060"), ("Ogden", "84401"), ("Provo", "84601"),
          ("Sandy", "84070"), ("Logan", "84321"), ("Heber City", "84032"), ("Alta", "84092"),
          ("Draper", "84020"), ("Bountiful", "84010")]
streets = ["Wasatch Blvd", "Powder Ln", "Canyon Rd", "Snowbird Way", "Brighton Loop", "Alpine Dr",
           "Summit Ave", "Cottonwood St", "Pine Ridge Rd", "Glacier Ct"]
for i, (first, last, email) in enumerate(customers, 1):
    user_id += 1
    email = email or f"{first.lower()}.{last.lower()}@example.com"
    status = "Disabled" if i == 20 else "Active"          # one disabled account for login testing
    uname = username_for(first, last)
    add("users", ["user_id", "username", "email", "password_hash", "role", "status", "created_at"],
        [user_id, uname, email, php_hash(TEST_PASSWORDS.get(uname, DEMO_PASSWORD)), "Customer", status, f"2025-{(i % 12) + 1:02d}-{(i % 27) + 1:02d} 12:00:00"])
    city, zipc = cities[i % len(cities)]
    add("customers", ["customer_id", "user_id", "first_name", "last_name", "street", "city", "state", "zip", "phone"],
        [i, user_id, first, last, f"{100 + i * 37} {streets[i % len(streets)]}", city, "UT", zipc, f"801-555-{1000 + i * 13:04d}"])

# ---------- Training ----------
courses = ["Carbon layup safety", "Hydraulic press operation", "Epoxy handling and PPE", "Base grinding",
           "Quality inspection standards", "Inventory adjustment procedures"]
t = 0
for emp in range(1, len(staff) + 1):
    for c in random.sample(courses, 2):
        t += 1
        d = date(2024, 1, 15) + timedelta(days=random.randint(0, 600))
        add("employee_training", ["training_id", "employee_id", "training_name", "completed_date"], [t, emp, c, d.isoformat()])

# ---------- Products (P1001-P1004 match the midterm sample data) ----------
products = [  # name, type, size, makeup, price, cost, qty, employee, status
    ("Alpine Powder 180", "Powder", 180, "Hybrid", 849, 410, 5, 1, "Active"),
    ("Workshop Park 172", "Park", 172, "Hybrid", 629, 295, 8, 2, "Active"),
    ("Ridgeline Touring 178", "Touring", 178, "Full carbon", 1099, 530, 0, 1, "Active"),
    ("Archive Powder 184", "Powder", 184, "Full carbon", 899, 450, 2, 2, "Inactive"),
    ("Wasatch Powder 188", "Powder", 188, "Full carbon", 1049, 505, 6, 4, "Active"),
    ("Cottonwood Powder 176", "Powder", 176, "Hybrid", 799, 380, 9, 5, "Active"),
    ("Deep Day Powder 192", "Powder", 192, "Full carbon", 1149, 560, 3, 4, "Active"),
    ("Halfpipe Park 165", "Park", 165, "Hybrid", 579, 270, 11, 6, "Active"),
    ("Rail Garden Park 158", "Park", 158, "Hybrid", 549, 255, 7, 6, "Active"),
    ("Jib Street Park 168", "Park", 168, "Full carbon", 749, 350, 4, 5, "Active"),
    ("Slopestyle Park 176", "Park", 176, "Full carbon", 799, 375, 5, 4, "Active"),
    ("Skin Track Touring 170", "Touring", 170, "Full carbon", 999, 480, 6, 1, "Active"),
    ("Summit Touring 184", "Touring", 184, "Full carbon", 1199, 575, 2, 1, "Active"),
    ("Backcountry Touring 175", "Touring", 175, "Hybrid", 899, 420, 8, 10, "Active"),
    ("Hut Trip Touring 167", "Touring", 167, "Hybrid", 849, 400, 5, 10, "Active"),
    ("Couloir Touring 181", "Touring", 181, "Full carbon", 1149, 550, 1, 4, "Active"),
    ("Groomer Hybrid 172", "Park", 172, "Hybrid", 649, 300, 12, 5, "Active"),
    ("Storm Chaser Powder 184", "Powder", 184, "Hybrid", 899, 430, 4, 6, "Active"),
    ("Legacy Park 162", "Park", 162, "Hybrid", 499, 240, 0, 2, "Inactive"),
    ("Team Rider Powder 186", "Powder", 186, "Full carbon", 1099, 520, 3, 4, "Active"),
]
prod_ids = []
for i, (name, typ, size, mk, price, cost, qty, emp, st) in enumerate(products):
    pid = 1001 + i
    prod_ids.append(pid)
    add("products", ["product_id", "responsible_employee_id", "product_name", "ski_type", "size_cm",
                     "construction_makeup", "selling_price", "manufacturing_cost", "finished_quantity", "status"],
        [pid, emp, name, typ, size, mk, price, cost, qty, st])
price_of = {1001 + i: p[4] for i, p in enumerate(products)}

# ---------- Raw materials (M2001-M2006 match the midterm sample data) ----------
materials = [  # name, description, unit, cost, qty, reorder, last purchase, status
    ("Carbon fiber fabric", "Twill-weave carbon cloth used in full carbon and hybrid lay-ups.", "sq m", 28.5, 74, 20, "2026-10-14", "Active"),
    ("Paulownia wood core", "Pre-shaped lightweight core blank for hybrid skis.", "each", 42, 18, 20, "2026-10-02", "Active"),
    ("Epoxy resin", "Two-part laminating resin.", "L", 19.75, 4, 8, "2026-09-18", "Active"),
    ("P-Tex base material", "Sintered base sheet, black.", "sq m", 15, 12, 5, None, "Active"),
    ("ABS sidewall strip", "Discontinued sidewall material replaced by a newer supplier part.", "m", 3.1, 0, 0, "2026-06-30", "Inactive"),
    ("Carbon fabric - old entry", "Created by mistake; never received or used.", "sq m", 28.5, 0, 0, None, "Active"),
    ("Unidirectional carbon tape", "Stringer tape for torsional stiffness.", "m", 6.4, 140, 40, "2026-10-20", "Active"),
    ("Poplar wood core", "Durable core blank for park skis.", "each", 36, 22, 10, "2026-09-29", "Active"),
    ("Ash stringer", "Hardwood stringer laminated into hybrid cores.", "each", 9.5, 30, 15, "2026-09-08", "Active"),
    ("Epoxy hardener", "Matched hardener for laminating resin.", "L", 17.25, 6, 8, "2026-09-18", "Active"),
    ("Steel edge", "Hardened steel edge, pre-bent.", "m", 4.8, 210, 60, "2026-10-11", "Active"),
    ("Nylon topsheet", "Printable nylon topsheet film.", "sq m", 11, 38, 12, "2026-08-27", "Active"),
    ("UHMW sidewall", "Replacement sidewall material.", "m", 3.6, 96, 30, "2026-10-05", "Active"),
    ("Rubber damping strip", "Vibration-damping rubber over the edges.", "m", 1.9, 150, 50, "2026-07-30", "Active"),
    ("Sintered graphite base", "Premium fast base for touring and powder skis.", "sq m", 24, 9, 6, "2026-08-15", "Active"),
    ("Brass binding inserts", "Threaded inserts for binding mounts.", "each", 0.85, 400, 120, "2026-10-01", "Active"),
    ("Release film", "Perforated release film for the press.", "sq m", 2.2, 55, 25, "2026-09-12", "Active"),
    ("Peel ply", "Nylon peel ply for clean bonding surfaces.", "sq m", 3.4, 18, 20, "2026-08-02", "Active"),
    ("Tip spacer ABS", "Tip and tail spacer blanks.", "each", 1.6, 80, 30, "2026-07-21", "Active"),
    ("Topsheet ink", "UV-cured ink for topsheet graphics.", "L", 54, 3, 2, "2026-06-18", "Active"),
]
for i, (name, desc, unit, cost, qty, reorder, last, st) in enumerate(materials):
    add("raw_materials", ["material_id", "material_name", "description", "unit_of_measure", "unit_cost",
                          "quantity_on_hand", "reorder_level", "last_purchase_date", "status"],
        [2001 + i, name, desc, unit, cost, qty, reorder, last, st])

# ---------- Product-material requirements ----------
# Midterm links: P1001 uses M2001-M2003, P1003 uses M2001 and M2003. P1002 and M2004-M2006 stay unlinked.
links = {1001: [(2001, 1.8), (2002, 2), (2003, 1.2)], 1003: [(2001, 2.6), (2003, 1.4)]}
usable = [2001, 2002, 2003] + list(range(2007, 2021))
for pid in prod_ids:
    if pid in (1001, 1002, 1003):
        continue
    makeup = products[pid - 1001][3]
    picks = [2001, 2003, 2011]                                   # carbon, resin, steel edge in every ski
    picks += [2002] if makeup == "Hybrid" else [2007]           # wood core or carbon tape
    picks += random.sample([m for m in usable if m not in picks and m != 2002], 1)
    links[pid] = [(m, {2001: 2.2, 2003: 1.3, 2011: 3.4}.get(m, round(random.choice([1, 2, 1.5, 2.5]), 1))) for m in picks]
for pid, mats in links.items():
    for mid, req in mats:
        add("product_materials", ["product_id", "material_id", "required_quantity"], [pid, mid, req])

# ---------- Inventory adjustments: history sums to quantity on hand ----------
adj_id = 3000
def adj(mid, emp, change, reason, at):
    global adj_id
    adj_id += 1
    add("inventory_adjustments", ["adjustment_id", "material_id", "employee_id", "change_amount", "reason", "adjusted_at"],
        [adj_id, mid, emp, change, reason, at])

# Midterm records (M2004 and M2006 intentionally have no history).
adj(2001, 2, 50, "Initial count", "2026-06-01 09:00"); adj(2001, 2, 30, "Delivery", "2026-10-14 09:20"); adj(2001, 1, -6, "Production use", "2026-10-21 10:40")
adj(2002, 2, 8, "Initial count", "2026-06-01 09:05"); adj(2002, 2, 10, "Delivery", "2026-10-02 08:55")
adj(2003, 2, 7, "Initial count", "2026-06-01 09:10"); adj(2003, 1, -3, "Production use", "2026-10-28 14:05")
adj(2005, 2, 2, "Initial count", "2026-06-01 09:15"); adj(2005, 2, -2, "Production use", "2026-08-15 15:30")
for i in range(6, 20):
    mid = 2001 + i
    qty = materials[i][4]
    used = round(qty * random.choice([0.2, 0.3, 0.4]), 0)
    delivered = round(qty * random.choice([0.3, 0.5]), 0)
    initial = qty - delivered + used
    adj(mid, 8, initial, "Initial count", "2026-06-01 10:00")
    adj(mid, 8, delivered, "Delivery", f"{materials[i][6]} 09:30")
    adj(mid, random.choice([1, 4, 5]), -used, "Production use", f"2026-10-{random.randint(15, 30):02d} 13:15")

# ---------- Orders, order lines, payments, shipments, returns ----------
# P1001 and P1004 have sales history (midterm rule). P1002, P1003, P1019 never sold.
sellable = [p for p in prod_ids if p not in (1002, 1003, 1019)]
start = date(2025, 12, 20)
line_id, pay_id, ship_id, ret_id = 0, 0, 0, 0
delivered_lines = []
for oid in range(1, 31):
    d = start + timedelta(days=int((oid - 1) * 11.5) + random.randint(0, 4))
    # Older orders are delivered; the most recent ones are still moving. Order 15 was cancelled.
    status = ("Cancelled" if oid == 15 else "Delivered" if oid <= 24 else "Shipped" if oid <= 27 else
              "Paid" if oid <= 29 else "Pending")
    cust = ((oid * 7) % 19) + 1                               # customers 1-19 (20 is disabled)
    if oid in (8, 26, 28):
        cust = 21                                             # pjones has an order history
    emp = random.choice([None, None, None, 9, 2])             # most orders are web orders
    add("orders", ["order_id", "customer_id", "employee_id", "order_date", "status"],
        [oid, cust, emp, f"{d.isoformat()} {random.randint(9, 19):02d}:{random.randint(0, 59):02d}", status])
    total = 0
    picks = random.sample(sellable, random.choice([1, 1, 2, 2, 3]))
    if oid in (3, 12):
        picks = [1001] + [p for p in picks if p != 1001][:1]   # make P1001 a steady seller
    if oid == 5:
        picks = [1004]                                         # archived product has history
    for pid in picks:
        line_id += 1
        qty = random.choice([1, 1, 1, 2])
        add("order_lines", ["line_id", "order_id", "product_id", "quantity", "unit_price"],
            [line_id, oid, pid, qty, price_of[pid]])
        total += qty * price_of[pid]
        if status == "Delivered":
            delivered_lines.append((line_id, d, qty, price_of[pid]))
    if status in ("Paid", "Shipped", "Delivered"):
        pay_id += 1
        add("payments", ["payment_id", "order_id", "payment_date", "amount", "method", "card_last4"],
            [pay_id, oid, d.isoformat(), float(total), random.choice(["Credit card", "Credit card", "Debit card"]),
             f"{random.randint(0, 9999):04d}"])
    if status in ("Shipped", "Delivered"):
        ship_id += 1
        sd = d + timedelta(days=2)
        add("shipments", ["shipment_id", "order_id", "ship_date", "delivery_date", "shipping_cost", "tracking_number"],
            [ship_id, oid, sd.isoformat(), (sd + timedelta(days=4)).isoformat() if status == "Delivered" else None,
             random.choice([0, 24.95, 34.95]), f"1Z{random.randint(10**9, 10**10 - 1)}"])

reasons = ["Wrong length ordered", "Edge damage on arrival", "Topsheet delamination", "Too stiff for rider",
           "Changed mind within 30 days", "Base gouge from shipping"]
for line, d, qty, price in random.sample(delivered_lines, 8):
    ret_id += 1
    add("returns", ["return_id", "line_id", "return_date", "quantity", "reason", "refund_amount"],
        [ret_id, line, (d + timedelta(days=12)).isoformat(), 1, random.choice(reasons), float(price)])

# ---------- Write SQL ----------
order = ["users", "employees", "customers", "employee_training", "products", "raw_materials", "product_materials",
         "inventory_adjustments", "orders", "order_lines", "payments", "shipments", "returns"]
with open(OUT, "w", encoding="utf-8") as f:
    f.write("-- Kitten Factory seed data. Fictional people and records only.\n")
    f.write(f"-- Test accounts: bsmith / mysecret (Admin) and pjones / acrobat (Customer).\n")
    f.write(f"-- Every other demo account uses the password {DEMO_PASSWORD}. Passwords are stored only as password_hash() values.\n")
    f.write("-- Generated by DB/generate_seed.py; edit the generator and re-run it rather than editing this file.\n\n")
    for table in order:
        cols, vals = rows[table]
        f.write(f"-- {table}: {len(vals)} rows\n")
        for v in vals:
            f.write(f"INSERT INTO {table} ({', '.join(cols)}) VALUES ({', '.join(q(x) for x in v)});\n")
        f.write("\n")
total = sum(len(rows[t][1]) for t in order)
print({t: len(rows[t][1]) for t in order}, "total", total, "avg", round(total / len(order), 1))
