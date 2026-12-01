-- Baza za cvetličarno "Palčkove rože" (MySQL 8 / MariaDB, Laragon)
-- POZOR: skripta začne z DROP DATABASE, zato izbriše obstoječo bazo z istim imenom.
DROP DATABASE IF EXISTS palckove_roze;
CREATE DATABASE palckove_roze CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE palckove_roze;

CREATE TABLE customer (
    customer_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email         VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    first_name    VARCHAR(100) NOT NULL,
    last_name     VARCHAR(100) NOT NULL,
    phone         VARCHAR(30),
    is_active     BOOLEAN   NOT NULL DEFAULT TRUE,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login_at TIMESTAMP NULL
);

CREATE TABLE address (
    address_id  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    label       VARCHAR(50),
    street      VARCHAR(200) NOT NULL,
    city        VARCHAR(100) NOT NULL,
    postal_code VARCHAR(20)  NOT NULL,
    country     VARCHAR(100) NOT NULL DEFAULT 'Slovenija',
    is_default  BOOLEAN NOT NULL DEFAULT FALSE,
    FOREIGN KEY (customer_id) REFERENCES customer(customer_id) ON DELETE CASCADE
);

CREATE TABLE category (
    category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL UNIQUE,
    slug        VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE product (
    product_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(200) NOT NULL,
    emoji      VARCHAR(16)  NOT NULL DEFAULT '💐',   -- nadomestek za sliko
    image_url  VARCHAR(1000) NULL,                    -- če želiš pravo sliko
    badge      ENUM('NEW','SALE') NULL,
    is_active  BOOLEAN NOT NULL DEFAULT TRUE
);

CREATE TABLE product_category (
    product_id  INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (product_id, category_id),
    FOREIGN KEY (product_id)  REFERENCES product(product_id)   ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES category(category_id) ON DELETE CASCADE
);

-- Velikost šopka = varianta z lastno ceno in zalogo
CREATE TABLE product_variant (
    variant_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id     INT UNSIGNED NOT NULL,
    sku            VARCHAR(50)  NOT NULL UNIQUE,
    variant_name   VARCHAR(100) NOT NULL,
    price          DECIMAL(10,2) NOT NULL CHECK (price >= 0),
    stock_quantity INT NOT NULL DEFAULT 0 CHECK (stock_quantity >= 0),
    FOREIGN KEY (product_id) REFERENCES product(product_id) ON DELETE CASCADE
);

CREATE TABLE customer_order (
    order_id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id         INT UNSIGNED NOT NULL,
    shipping_address_id INT UNSIGNED NOT NULL,
    status              ENUM('PENDING','PAID','SHIPPED','DELIVERED','CANCELLED','REFUNDED') NOT NULL DEFAULT 'PENDING',
    currency            CHAR(3) NOT NULL DEFAULT 'EUR',
    subtotal            DECIMAL(10,2) NOT NULL,
    shipping_cost       DECIMAL(10,2) NOT NULL DEFAULT 0,
    total               DECIMAL(10,2) NOT NULL,
    placed_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id)         REFERENCES customer(customer_id),
    FOREIGN KEY (shipping_address_id) REFERENCES address(address_id)
);

CREATE TABLE order_item (
    order_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id      INT UNSIGNED NOT NULL,
    variant_id    INT UNSIGNED NOT NULL,
    product_name  VARCHAR(250)  NOT NULL,   -- kopija imena ob nakupu
    unit_price    DECIMAL(10,2) NOT NULL,   -- kopija cene ob nakupu
    quantity      INT UNSIGNED  NOT NULL CHECK (quantity > 0),
    line_total    DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id)   REFERENCES customer_order(order_id) ON DELETE CASCADE,
    FOREIGN KEY (variant_id) REFERENCES product_variant(variant_id)
);

CREATE TABLE payment (
    payment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id   INT UNSIGNED NOT NULL,
    method     ENUM('CARD','PAYPAL','BANK_TRANSFER','CASH_ON_DELIVERY') NOT NULL,
    amount     DECIMAL(10,2) NOT NULL,
    status     ENUM('PENDING','COMPLETED','FAILED','REFUNDED') NOT NULL DEFAULT 'PENDING',
    paid_at    TIMESTAMP NULL,
    FOREIGN KEY (order_id) REFERENCES customer_order(order_id) ON DELETE CASCADE
);

INSERT INTO category (name, slug) VALUES
    ('Priložnosti','priloznosti'), ('Rojstni dan','rojstni'), ('Sočutje','socutje'),
    ('Rastline','rastline'), ('Vrtnice','vrtnice');

INSERT INTO product (name, emoji, badge) VALUES
    ('Rdeče vrtnice',        '🌹', 'NEW'),
    ('Rožnate vrtnice',      '🌸', NULL),
    ('Poletni šopek',        '🌻', 'SALE'),
    ('Šopek tulipanov',      '🌷', NULL),
    ('Venec sočutja',        '🤍', NULL),
    ('Beli žalni šopek',     '💐', NULL),
    ('Orhideja v loncu',     '🌺', NULL),
    ('Sobna rastlina',       '🪴', NULL);

INSERT INTO product_category (product_id, category_id) VALUES
    (1,1),(1,5), (2,2),(2,5), (3,2), (4,1),(4,2), (5,3), (6,3), (7,4), (8,4);

INSERT INTO product_variant (product_id, sku, variant_name, price, stock_quantity) VALUES
    (1,'VRT-R-12','12 vrtnic', 39.90, 30), (1,'VRT-R-24','24 vrtnic', 69.90, 20), (1,'VRT-R-36','36 vrtnic', 99.90, 10),
    (2,'VRT-P-12','12 vrtnic', 36.90, 30), (2,'VRT-P-24','24 vrtnic', 64.90, 15),
    (3,'POL-M','Mali',    24.90, 25), (3,'POL-S','Srednji', 34.90, 20), (3,'POL-V','Veliki', 49.90, 10),
    (4,'TUL-10','10 tulipanov', 22.90, 40), (4,'TUL-20','20 tulipanov', 39.90, 20),
    (5,'VEN-M','Mali',  59.90, 8),  (5,'VEN-V','Veliki', 89.90, 5),
    (6,'ZAL-M','Mali',  34.90, 15), (6,'ZAL-V','Veliki', 49.90, 10),
    (7,'ORH-S','Standardna', 29.90, 20), (7,'ORH-V','Velika', 44.90, 10),
    (8,'ROS-M','Mali lonec', 14.90, 30), (8,'ROS-V','Veliki lonec', 27.90, 15);
