-- ============================================================
-- FlashDrop database schema + demo data
-- Import this file in phpMyAdmin (Import tab) or run:
--   mysql -u root < schema.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS flashdrop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE flashdrop;

-- ── Users (roles: client, driver, admin) ─────────────────────
CREATE TABLE IF NOT EXISTS users (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(150) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  phone      VARCHAR(30)  DEFAULT '',
  address    VARCHAR(255) DEFAULT '',
  role       ENUM('client','driver','admin') NOT NULL DEFAULT 'client',
  points     INT NOT NULL DEFAULT 0,
  available  TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── Login tokens (also auto-created by the API if missing) ───
CREATE TABLE IF NOT EXISTS auth_tokens (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  token      VARCHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Catalogue ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS categories (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  description VARCHAR(255) DEFAULT ''
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  name        VARCHAR(150) NOT NULL,
  description TEXT,
  price       DECIMAL(10,2) NOT NULL,
  available   TINYINT(1) NOT NULL DEFAULT 1,
  stock       INT NOT NULL DEFAULT 100,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Promo codes ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS promo_codes (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  code           VARCHAR(50) NOT NULL UNIQUE,
  discount_type  ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  discount_value DECIMAL(10,2) NOT NULL,
  min_order      DECIMAL(10,2) NOT NULL DEFAULT 0,
  max_uses       INT NOT NULL DEFAULT 100,
  used_count     INT NOT NULL DEFAULT 0,
  active         TINYINT(1) NOT NULL DEFAULT 1,
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── Orders ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS orders (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  user_id          INT NOT NULL,
  driver_id        INT NULL,
  total            DECIMAL(10,2) NOT NULL,
  discount         DECIMAL(10,2) NOT NULL DEFAULT 0,
  delivery_address VARCHAR(255) NOT NULL,
  delivery_lat     DECIMAL(10,7) NULL,
  delivery_lng     DECIMAL(10,7) NULL,
  note             TEXT,
  status           ENUM('pending','confirmed','preparing','on_the_way','delivered','cancelled') NOT NULL DEFAULT 'pending',
  eta_minutes      INT NULL,
  created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  order_id   INT NOT NULL,
  product_id INT NOT NULL,
  quantity   INT NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ── Reviews, favorites, notifications, announcements ─────────
CREATE TABLE IF NOT EXISTS reviews (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  order_id   INT NOT NULL UNIQUE,
  rating     TINYINT NOT NULL,
  comment    TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS favorites (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  product_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_fav (user_id, product_id),
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  message    VARCHAR(255) NOT NULL,
  type       VARCHAR(30) DEFAULT 'info',
  is_read    TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS announcements (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  message    VARCHAR(255) NOT NULL,
  color      VARCHAR(20) NOT NULL DEFAULT '#E8620A',
  active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── Driver live location (one row per driver) ────────────────
CREATE TABLE IF NOT EXISTS driver_locations (
  driver_id  INT PRIMARY KEY,
  lat        DECIMAL(10,7) NOT NULL,
  lng        DECIMAL(10,7) NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- DEMO DATA  (for local testing only - change/remove before
-- using this anywhere public!)
--   admin@flashdrop.test  / admin123
--   driver@flashdrop.test / driver123
--   client@flashdrop.test / client123
-- ============================================================
INSERT INTO users (name,email,password,phone,address,role) VALUES
 ('Demo Admin',  'admin@flashdrop.test',  '$2y$10$MqgSYnI0t9hsVV4smKtXDu1ct2mTUbfxEYNj/wpaw80VKzrhIBvWy',  '+216 00 000 001','Tunis','admin'),
 ('Demo Driver', 'driver@flashdrop.test', '$2y$10$VQGuB2du7KdHIUNv/yTLHO3J7KEA1.1UODQhF6EhwdipkMxBWyndG', '+216 00 000 002','Tunis','driver'),
 ('Demo Client', 'client@flashdrop.test', '$2y$10$XJljI0Pr18FFY5CeUPlAReYIsn3pWb4OdeMReFsIzGX8lrWyX5dxK', '+216 00 000 003','Tunis','client');

-- The frontend maps category ids 1-4 to the icons 🍔 📦 🛒 💊
INSERT INTO categories (id,name,description) VALUES
 (1,'Food','Restaurants, meals and snacks'),
 (2,'Parcels','Same-day parcel delivery'),
 (3,'Grocery','Fresh produce and essentials'),
 (4,'Pharmacy','Medicines and health products');

INSERT INTO products (category_id,name,description,price,stock) VALUES
 (1,'Cheeseburger','Beef patty, cheddar, pickles and house sauce.',6.50,50),
 (1,'Margherita Pizza','Tomato, mozzarella and fresh basil.',8.90,40),
 (1,'Chicken Wrap','Grilled chicken, lettuce and garlic sauce.',5.20,60),
 (2,'Small Parcel (up to 2 kg)','Same-day delivery within the city.',4.00,100),
 (2,'Medium Parcel (up to 10 kg)','Same-day delivery within the city.',7.50,100),
 (3,'Fresh Tomatoes (1 kg)','Locally grown tomatoes.',1.80,80),
 (3,'Whole Milk (1 L)','Fresh pasteurised milk.',1.20,120),
 (3,'Baguette','Baked this morning.',0.40,200),
 (4,'Paracetamol 500 mg','Pain and fever relief (box of 16).',2.50,70),
 (4,'Vitamin C 1000 mg','Effervescent tablets (box of 20).',5.90,45),
 (4,'Hand Sanitizer 250 ml','Alcohol-based gel.',3.20,90);

INSERT INTO promo_codes (code,discount_type,discount_value,min_order,max_uses) VALUES
 ('FLASH10','percent',10,10,100),
 ('WELCOME5','fixed',5,20,50);

INSERT INTO announcements (message,color) VALUES
 ('Welcome to FlashDrop! Use code FLASH10 for 10% off orders over $10.','#E8620A');
