-- ============================================================
-- GlowBox (Venus Skincare) database schema
-- Import into an EXISTING, selected database (no CREATE DATABASE here).
-- user_role: 1 = admin, 2 = customer
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS box_feedback;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS subscription_events;
DROP TABLE IF EXISTS subscription_skips;
DROP TABLE IF EXISTS subscriptions;
DROP TABLE IF EXISTS subscription_plans;
DROP TABLE IF EXISTS package_products;
DROP TABLE IF EXISTS packages;
DROP TABLE IF EXISTS user_skin_scores;
DROP TABLE IF EXISTS quiz_answers;
DROP TABLE IF EXISTS quiz_attempts;
DROP TABLE IF EXISTS quiz_option_scores;
DROP TABLE IF EXISTS quiz_options;
DROP TABLE IF EXISTS quiz_questions;
DROP TABLE IF EXISTS product_category_scores;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS product_types;
DROP TABLE IF EXISTS skin_categories;
DROP TABLE IF EXISTS users;

-- ── users (customers and admins) ────────────────────────────
CREATE TABLE users (
  user_id        INT NOT NULL AUTO_INCREMENT,
  full_name      VARCHAR(100) NOT NULL,
  email          VARCHAR(100) NOT NULL,
  password_hash  VARCHAR(255) NOT NULL,
  phone          VARCHAR(20)  NOT NULL,
  country        VARCHAR(50)  NOT NULL,
  city           VARCHAR(50)  NOT NULL,
  address_line   VARCHAR(150) DEFAULT NULL,
  user_role      TINYINT NOT NULL DEFAULT 2,
  is_active      TINYINT(1) NOT NULL DEFAULT 1,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── skin categories (what the quiz scores) ──────────────────
CREATE TABLE skin_categories (
  category_id    INT NOT NULL AUTO_INCREMENT,
  category_name  VARCHAR(60) NOT NULL,
  category_type  ENUM('skin_type','concern','preference') NOT NULL,
  description    VARCHAR(200) DEFAULT NULL,
  PRIMARY KEY (category_id),
  UNIQUE KEY uq_category_name (category_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── products (Venus Skincare catalogue) ─────────────────────
CREATE TABLE product_types (
  type_id    INT NOT NULL AUTO_INCREMENT,
  type_name  VARCHAR(50) NOT NULL,
  PRIMARY KEY (type_id),
  UNIQUE KEY uq_type_name (type_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE products (
  product_id    INT NOT NULL AUTO_INCREMENT,
  type_id       INT NOT NULL,
  product_name  VARCHAR(150) NOT NULL,
  description   VARCHAR(500) DEFAULT NULL,
  size_label    VARCHAR(30)  DEFAULT NULL,
  price         DECIMAL(10,2) NOT NULL,
  image         VARCHAR(150) DEFAULT NULL,
  stock_qty     INT NOT NULL DEFAULT 0,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (product_id),
  KEY idx_products_type (type_id),
  CONSTRAINT fk_products_type FOREIGN KEY (type_id) REFERENCES product_types (type_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- how strongly each product helps each category (e.g. 0-5)
CREATE TABLE product_category_scores (
  product_id   INT NOT NULL,
  category_id  INT NOT NULL,
  score        TINYINT NOT NULL DEFAULT 0,
  PRIMARY KEY (product_id, category_id),
  CONSTRAINT fk_pcs_product  FOREIGN KEY (product_id)  REFERENCES products (product_id) ON DELETE CASCADE,
  CONSTRAINT fk_pcs_category FOREIGN KEY (category_id) REFERENCES skin_categories (category_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── GlowBox packages ────────────────────────────────────────
CREATE TABLE packages (
  package_id    INT NOT NULL AUTO_INCREMENT,
  package_name  VARCHAR(100) NOT NULL,
  description   VARCHAR(500) DEFAULT NULL,
  base_price    DECIMAL(10,2) NOT NULL,   -- price per monthly box
  image         VARCHAR(150) DEFAULT NULL,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (package_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE package_products (
  package_id  INT NOT NULL,
  product_id  INT NOT NULL,
  qty         INT NOT NULL DEFAULT 1,
  PRIMARY KEY (package_id, product_id),
  CONSTRAINT fk_pp_package FOREIGN KEY (package_id) REFERENCES packages (package_id) ON DELETE CASCADE,
  CONSTRAINT fk_pp_product FOREIGN KEY (product_id) REFERENCES products (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── skin quiz ───────────────────────────────────────────────
CREATE TABLE quiz_questions (
  question_id    INT NOT NULL AUTO_INCREMENT,
  question_text  VARCHAR(255) NOT NULL,
  display_order  INT NOT NULL DEFAULT 0,
  is_active      TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE quiz_options (
  option_id      INT NOT NULL AUTO_INCREMENT,
  question_id    INT NOT NULL,
  option_text    VARCHAR(200) NOT NULL,
  display_order  INT NOT NULL DEFAULT 0,
  PRIMARY KEY (option_id),
  KEY idx_options_question (question_id),
  CONSTRAINT fk_options_question FOREIGN KEY (question_id) REFERENCES quiz_questions (question_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- picking an option adds points to one or more categories
CREATE TABLE quiz_option_scores (
  option_id    INT NOT NULL,
  category_id  INT NOT NULL,
  points       INT NOT NULL DEFAULT 1,
  PRIMARY KEY (option_id, category_id),
  CONSTRAINT fk_qos_option   FOREIGN KEY (option_id)   REFERENCES quiz_options (option_id) ON DELETE CASCADE,
  CONSTRAINT fk_qos_category FOREIGN KEY (category_id) REFERENCES skin_categories (category_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE quiz_attempts (
  attempt_id              INT NOT NULL AUTO_INCREMENT,
  user_id                 INT NOT NULL,
  taken_at                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  recommended_package_id  INT DEFAULT NULL,
  PRIMARY KEY (attempt_id),
  KEY idx_attempts_user (user_id),
  CONSTRAINT fk_attempts_user    FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE,
  CONSTRAINT fk_attempts_package FOREIGN KEY (recommended_package_id) REFERENCES packages (package_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE quiz_answers (
  attempt_id   INT NOT NULL,
  question_id  INT NOT NULL,
  option_id    INT NOT NULL,
  PRIMARY KEY (attempt_id, question_id),
  CONSTRAINT fk_answers_attempt  FOREIGN KEY (attempt_id)  REFERENCES quiz_attempts (attempt_id) ON DELETE CASCADE,
  CONSTRAINT fk_answers_question FOREIGN KEY (question_id) REFERENCES quiz_questions (question_id),
  CONSTRAINT fk_answers_option   FOREIGN KEY (option_id)   REFERENCES quiz_options (option_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- the final numeric skin profile produced by one attempt
CREATE TABLE user_skin_scores (
  attempt_id   INT NOT NULL,
  category_id  INT NOT NULL,
  score        INT NOT NULL DEFAULT 0,
  PRIMARY KEY (attempt_id, category_id),
  CONSTRAINT fk_uss_attempt  FOREIGN KEY (attempt_id)  REFERENCES quiz_attempts (attempt_id) ON DELETE CASCADE,
  CONSTRAINT fk_uss_category FOREIGN KEY (category_id) REFERENCES skin_categories (category_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── subscriptions ───────────────────────────────────────────
CREATE TABLE subscription_plans (
  plan_id           INT NOT NULL AUTO_INCREMENT,
  plan_name         VARCHAR(60) NOT NULL,
  interval_months   INT NOT NULL,                       -- billing every N months
  discount_percent  DECIMAL(5,2) NOT NULL DEFAULT 0,
  description       VARCHAR(200) DEFAULT NULL,
  is_active         TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (plan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE subscriptions (
  subscription_id              INT NOT NULL AUTO_INCREMENT,
  user_id                      INT NOT NULL,
  package_id                   INT NOT NULL,
  plan_id                      INT NOT NULL,
  status                       ENUM('active','paused','cancelled','past_due') NOT NULL DEFAULT 'active',
  start_date                   DATE NOT NULL,
  next_billing_date            DATE DEFAULT NULL,
  paused_until                 DATE DEFAULT NULL,
  cancelled_at                 DATETIME DEFAULT NULL,
  ship_address                 VARCHAR(150) NOT NULL,
  ship_city                    VARCHAR(50)  NOT NULL,
  ship_country                 VARCHAR(50)  NOT NULL,
  paystack_customer_code       VARCHAR(100) DEFAULT NULL,
  paystack_authorization_code  VARCHAR(100) DEFAULT NULL,  -- used for recurring charges
  created_at                   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (subscription_id),
  KEY idx_subs_user (user_id),
  KEY idx_subs_status_billing (status, next_billing_date),
  CONSTRAINT fk_subs_user    FOREIGN KEY (user_id)    REFERENCES users (user_id),
  CONSTRAINT fk_subs_package FOREIGN KEY (package_id) REFERENCES packages (package_id),
  CONSTRAINT fk_subs_plan    FOREIGN KEY (plan_id)    REFERENCES subscription_plans (plan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE subscription_skips (
  skip_id          INT NOT NULL AUTO_INCREMENT,
  subscription_id  INT NOT NULL,
  skip_month       DATE NOT NULL,          -- first day of the skipped month
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (skip_id),
  UNIQUE KEY uq_skip (subscription_id, skip_month),
  CONSTRAINT fk_skips_sub FOREIGN KEY (subscription_id) REFERENCES subscriptions (subscription_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE subscription_events (
  event_id         INT NOT NULL AUTO_INCREMENT,
  subscription_id  INT NOT NULL,
  event_type       ENUM('created','paused','resumed','skipped','cancelled','plan_changed','payment_failed','renewed') NOT NULL,
  note             VARCHAR(255) DEFAULT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (event_id),
  KEY idx_events_sub (subscription_id),
  CONSTRAINT fk_events_sub FOREIGN KEY (subscription_id) REFERENCES subscriptions (subscription_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── monthly boxes (one order = one shipped box) ─────────────
CREATE TABLE orders (
  order_id         INT NOT NULL AUTO_INCREMENT,
  subscription_id  INT NOT NULL,
  user_id          INT NOT NULL,
  invoice_no       INT NOT NULL,
  ship_month       DATE NOT NULL,          -- first day of the month this box is for
  order_status     ENUM('pending','packed','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
  total_amount     DECIMAL(10,2) NOT NULL,
  tracking_no      VARCHAR(60) DEFAULT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  shipped_at       DATETIME DEFAULT NULL,
  PRIMARY KEY (order_id),
  UNIQUE KEY uq_invoice (invoice_no),
  UNIQUE KEY uq_sub_month (subscription_id, ship_month),   -- prevents double-boxing a month
  KEY idx_orders_user (user_id),
  CONSTRAINT fk_orders_sub  FOREIGN KEY (subscription_id) REFERENCES subscriptions (subscription_id),
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id)         REFERENCES users (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- snapshot of what was in each box, with price at that time
CREATE TABLE order_items (
  order_item_id  INT NOT NULL AUTO_INCREMENT,
  order_id       INT NOT NULL,
  product_id     INT NOT NULL,
  qty            INT NOT NULL DEFAULT 1,
  unit_price     DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (order_item_id),
  KEY idx_items_order (order_id),
  CONSTRAINT fk_items_order   FOREIGN KEY (order_id)   REFERENCES orders (order_id) ON DELETE CASCADE,
  CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE payments (
  payment_id          INT NOT NULL AUTO_INCREMENT,
  user_id             INT NOT NULL,
  subscription_id     INT NOT NULL,
  order_id            INT DEFAULT NULL,
  amount              DECIMAL(10,2) NOT NULL,
  currency            VARCHAR(5) NOT NULL DEFAULT 'GHS',
  paystack_reference  VARCHAR(100) NOT NULL,
  payment_status      ENUM('success','failed','refunded') NOT NULL,
  paid_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (payment_id),
  UNIQUE KEY uq_reference (paystack_reference),   -- a reference can only be recorded once
  KEY idx_payments_user (user_id),
  CONSTRAINT fk_pay_user  FOREIGN KEY (user_id)         REFERENCES users (user_id),
  CONSTRAINT fk_pay_sub   FOREIGN KEY (subscription_id) REFERENCES subscriptions (subscription_id),
  CONSTRAINT fk_pay_order FOREIGN KEY (order_id)        REFERENCES orders (order_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE box_feedback (
  feedback_id  INT NOT NULL AUTO_INCREMENT,
  order_id     INT NOT NULL,
  user_id      INT NOT NULL,
  rating       TINYINT NOT NULL,       -- 1-5
  comment      VARCHAR(500) DEFAULT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (feedback_id),
  UNIQUE KEY uq_feedback_order (order_id),
  CONSTRAINT fk_fb_order FOREIGN KEY (order_id) REFERENCES orders (order_id) ON DELETE CASCADE,
  CONSTRAINT fk_fb_user  FOREIGN KEY (user_id)  REFERENCES users (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- STARTER DATA
-- NOTE: product names/prices below are PLACEHOLDERS. Replace them
-- with Venus Skincare's real catalogue.
-- ============================================================

INSERT INTO skin_categories (category_id, category_name, category_type) VALUES
(1,'Dry','skin_type'),
(2,'Oily','skin_type'),
(3,'Combination','skin_type'),
(4,'Normal','skin_type'),
(5,'Sensitive','skin_type'),
(6,'Acne & Breakouts','concern'),
(7,'Fine Lines & Ageing','concern'),
(8,'Dark Spots','concern'),
(9,'Dullness','concern'),
(10,'Redness','concern'),
(11,'Dehydration','concern'),
(12,'Fragrance-Free','preference'),
(13,'Vegan','preference');

INSERT INTO product_types (type_id, type_name) VALUES
(1,'Cleanser'),(2,'Toner'),(3,'Serum'),(4,'Moisturiser'),
(5,'Sunscreen'),(6,'Mask'),(7,'Eye Care'),(8,'Exfoliant');

INSERT INTO subscription_plans (plan_id, plan_name, interval_months, discount_percent, description) VALUES
(1,'Monthly',1,0.00,'Billed every month. Skip, pause or cancel anytime.'),
(2,'Quarterly',3,5.00,'Billed every 3 months. Save 5%.'),
(3,'Bi-Annual',6,10.00,'Billed every 6 months. Save 10%.');

INSERT INTO products (product_id, type_id, product_name, description, size_label, price, stock_qty) VALUES
(1,1,'Venus Gentle Foaming Cleanser','Daily cleanser for all skin types.','150ml',45.00,100),
(2,2,'Venus Balancing Toner','Alcohol-free toner that refines pores.','120ml',40.00,100),
(3,3,'Venus Vitamin C Brightening Serum','Targets dullness and dark spots.','30ml',85.00,100),
(4,3,'Venus Hyaluronic Hydration Serum','Deep hydration for dry, dehydrated skin.','30ml',80.00,100),
(5,4,'Venus Barrier Repair Moisturiser','Calms and protects sensitive skin.','50ml',70.00,100),
(6,4,'Venus Oil-Free Gel Moisturiser','Lightweight moisture for oily skin.','50ml',65.00,100),
(7,5,'Venus Daily SPF 50 Sunscreen','Broad spectrum, no white cast.','50ml',60.00,100),
(8,6,'Venus Clay Detox Mask','Weekly mask for breakouts and congestion.','75ml',55.00,100);

INSERT INTO packages (package_id, package_name, description, base_price) VALUES
(1,'Starter Glow','A simple routine: cleanse, moisturise, protect.',140.00),
(2,'Radiance Ritual','Targets dullness and dark spots with a brightening serum.',230.00),
(3,'Calm & Clear','Gentle routine for sensitive and breakout-prone skin.',215.00);

INSERT INTO package_products (package_id, product_id, qty) VALUES
(1,1,1),(1,5,1),(1,7,1),
(2,1,1),(2,3,1),(2,6,1),(2,7,1),
(3,1,1),(3,2,1),(3,5,1),(3,8,1);