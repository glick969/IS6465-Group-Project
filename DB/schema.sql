-- Kitten Factory database schema (SQLite)
-- Built from DB/ERD.dot and DB/data-dictionary.md.
-- Business rules are enforced with CHECK, UNIQUE, and FOREIGN KEY constraints.
-- helper/db.php turns on PRAGMA foreign_keys for every connection.

PRAGMA foreign_keys = ON;

-- ---------- Accounts and people ----------

CREATE TABLE users (
    user_id         INTEGER PRIMARY KEY,
    username        TEXT    NOT NULL UNIQUE COLLATE NOCASE CHECK (length(username) BETWEEN 3 AND 40 AND username NOT GLOB '*[^A-Za-z0-9._-]*'),
    email           TEXT    NOT NULL UNIQUE COLLATE NOCASE CHECK (length(email) BETWEEN 3 AND 120),
    password_hash   TEXT    NOT NULL,                       -- from PHP password_hash(), never plain text
    role            TEXT    NOT NULL CHECK (role IN ('Admin', 'Employee', 'Customer')),
    status          TEXT    NOT NULL DEFAULT 'Active' CHECK (status IN ('Active', 'Disabled')),
    failed_attempts INTEGER NOT NULL DEFAULT 0 CHECK (failed_attempts >= 0),
    locked_until    TEXT,                                   -- ISO date-time; set after repeated failed logins
    last_login      TEXT,
    created_at      TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE customers (
    customer_id INTEGER PRIMARY KEY,
    user_id     INTEGER NOT NULL UNIQUE REFERENCES users (user_id),
    first_name  TEXT    NOT NULL,
    last_name   TEXT    NOT NULL,
    street      TEXT    NOT NULL,
    city        TEXT    NOT NULL,
    state       TEXT    NOT NULL CHECK (length(state) = 2),
    zip         TEXT    NOT NULL,
    phone       TEXT
);

CREATE TABLE employees (
    employee_id INTEGER PRIMARY KEY,
    user_id     INTEGER NOT NULL UNIQUE REFERENCES users (user_id),
    first_name  TEXT    NOT NULL,
    last_name   TEXT    NOT NULL,
    position    TEXT    NOT NULL,
    hire_date   TEXT    NOT NULL
);

CREATE TABLE employee_training (
    training_id    INTEGER PRIMARY KEY,
    employee_id    INTEGER NOT NULL REFERENCES employees (employee_id),
    training_name  TEXT    NOT NULL,
    completed_date TEXT    NOT NULL
);

-- ---------- Product module ----------

CREATE TABLE products (
    product_id              INTEGER PRIMARY KEY,           -- shown as P1001, P1002, ...
    responsible_employee_id INTEGER NOT NULL REFERENCES employees (employee_id),
    product_name            TEXT    NOT NULL CHECK (length(product_name) BETWEEN 1 AND 80),
    ski_type                TEXT    NOT NULL CHECK (ski_type IN ('Park', 'Powder', 'Touring')),
    size_cm                 INTEGER NOT NULL CHECK (size_cm > 0),
    construction_makeup     TEXT    NOT NULL CHECK (construction_makeup IN ('Full carbon', 'Hybrid')),
    selling_price           NUMERIC NOT NULL CHECK (selling_price >= 0),
    manufacturing_cost      NUMERIC NOT NULL CHECK (manufacturing_cost >= 0),
    finished_quantity       INTEGER NOT NULL CHECK (finished_quantity >= 0),   -- whole pairs
    status                  TEXT    NOT NULL DEFAULT 'Active' CHECK (status IN ('Active', 'Inactive'))
);

-- ---------- Raw material module ----------

CREATE TABLE raw_materials (
    material_id        INTEGER PRIMARY KEY,                -- shown as M2001, M2002, ...
    material_name      TEXT    NOT NULL UNIQUE COLLATE NOCASE CHECK (length(material_name) BETWEEN 1 AND 80),
    description        TEXT    CHECK (description IS NULL OR length(description) <= 255),
    unit_of_measure    TEXT    NOT NULL CHECK (unit_of_measure IN ('sq m', 'm', 'kg', 'L', 'each')),
    unit_cost          NUMERIC NOT NULL CHECK (unit_cost >= 0),
    quantity_on_hand   NUMERIC NOT NULL CHECK (quantity_on_hand >= 0),
    reorder_level      NUMERIC NOT NULL CHECK (reorder_level >= 0),
    last_purchase_date TEXT,
    status             TEXT    NOT NULL DEFAULT 'Active' CHECK (status IN ('Active', 'Inactive'))
);

CREATE TABLE product_materials (
    product_id        INTEGER NOT NULL REFERENCES products (product_id),
    material_id       INTEGER NOT NULL REFERENCES raw_materials (material_id),
    required_quantity NUMERIC NOT NULL CHECK (required_quantity > 0),   -- per pair, in the material's unit
    PRIMARY KEY (product_id, material_id)
);

CREATE TABLE inventory_adjustments (
    adjustment_id INTEGER PRIMARY KEY,
    material_id   INTEGER NOT NULL REFERENCES raw_materials (material_id),
    employee_id   INTEGER NOT NULL REFERENCES employees (employee_id),
    change_amount NUMERIC NOT NULL CHECK (change_amount <> 0),
    reason        TEXT    NOT NULL CHECK (reason IN ('Initial count', 'Delivery', 'Production use', 'Correction')),
    adjusted_at   TEXT    NOT NULL DEFAULT (datetime('now'))
);

-- ---------- Orders ----------

CREATE TABLE orders (
    order_id    INTEGER PRIMARY KEY,
    customer_id INTEGER NOT NULL REFERENCES customers (customer_id),
    employee_id INTEGER REFERENCES employees (employee_id),             -- NULL for web orders
    order_date  TEXT    NOT NULL,
    status      TEXT    NOT NULL DEFAULT 'Pending'
                CHECK (status IN ('Pending', 'Paid', 'Shipped', 'Delivered', 'Cancelled'))
);

CREATE TABLE order_lines (
    line_id    INTEGER PRIMARY KEY,
    order_id   INTEGER NOT NULL REFERENCES orders (order_id),
    product_id INTEGER NOT NULL REFERENCES products (product_id),
    quantity   INTEGER NOT NULL CHECK (quantity > 0),                   -- pairs
    unit_price NUMERIC NOT NULL CHECK (unit_price >= 0)                 -- price at time of sale
);

CREATE TABLE payments (
    payment_id   INTEGER PRIMARY KEY,
    order_id     INTEGER NOT NULL REFERENCES orders (order_id),
    payment_date TEXT    NOT NULL,
    amount       NUMERIC NOT NULL CHECK (amount > 0),
    method       TEXT    NOT NULL CHECK (method IN ('Credit card', 'Debit card', 'Gift card')),
    card_last4   TEXT    CHECK (card_last4 IS NULL OR (length(card_last4) = 4 AND card_last4 NOT GLOB '*[^0-9]*'))
);

CREATE TABLE shipments (
    shipment_id     INTEGER PRIMARY KEY,
    order_id        INTEGER NOT NULL UNIQUE REFERENCES orders (order_id),
    ship_date       TEXT    NOT NULL,
    delivery_date   TEXT,
    shipping_cost   NUMERIC NOT NULL CHECK (shipping_cost >= 0),
    tracking_number TEXT
);

CREATE TABLE returns (
    return_id     INTEGER PRIMARY KEY,
    line_id       INTEGER NOT NULL REFERENCES order_lines (line_id),
    return_date   TEXT    NOT NULL,
    quantity      INTEGER NOT NULL CHECK (quantity > 0),
    reason        TEXT    NOT NULL,
    refund_amount NUMERIC NOT NULL CHECK (refund_amount >= 0)
);

-- ---------- Indexes on foreign keys and common filters ----------

CREATE INDEX idx_training_employee   ON employee_training (employee_id);
CREATE INDEX idx_products_employee   ON products (responsible_employee_id);
CREATE INDEX idx_pm_material         ON product_materials (material_id);
CREATE INDEX idx_adjust_material     ON inventory_adjustments (material_id);
CREATE INDEX idx_adjust_employee     ON inventory_adjustments (employee_id);
CREATE INDEX idx_orders_customer     ON orders (customer_id);
CREATE INDEX idx_orders_date         ON orders (order_date);
CREATE INDEX idx_lines_order         ON order_lines (order_id);
CREATE INDEX idx_lines_product       ON order_lines (product_id);
CREATE INDEX idx_payments_order      ON payments (order_id);
CREATE INDEX idx_returns_line        ON returns (line_id);
