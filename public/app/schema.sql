CREATE TABLE IF NOT EXISTS settings (
  k VARCHAR(64) NOT NULL PRIMARY KEY,
  v MEDIUMTEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category VARCHAR(80) NOT NULL DEFAULT 'General',
  name VARCHAR(120) NOT NULL,
  description TEXT NULL,
  name_en VARCHAR(120) NOT NULL DEFAULT '',
  description_en TEXT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  options TEXT NULL,
  options_en TEXT NULL,
  note_label VARCHAR(160) NOT NULL DEFAULT '',
  image VARCHAR(255) NOT NULL DEFAULT '',
  active TINYINT(1) NOT NULL DEFAULT 1,
  sold_out TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  deleted TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  token CHAR(32) NOT NULL UNIQUE,
  customer_name VARCHAR(120) NOT NULL,
  customer_phone VARCHAR(20) NOT NULL,
  customer_email VARCHAR(160) NOT NULL,
  notes TEXT NULL,
  delivery_point VARCHAR(160) NOT NULL DEFAULT '',
  delivery_details VARCHAR(300) NOT NULL DEFAULT '',
  google_sub VARCHAR(64) NULL,
  reward_cookie TINYINT(1) NOT NULL DEFAULT 0,
  reward_mini TINYINT(1) NOT NULL DEFAULT 0,
  discount_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
  lang CHAR(2) NOT NULL DEFAULT 'es',
  pickup_date DATE NOT NULL,
  pickup_time TIME NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'pendiente_pago',
  payment_status VARCHAR(20) NOT NULL DEFAULT 'none',
  mp_preference_id VARCHAR(80) NULL,
  mp_init_point VARCHAR(500) NULL,
  mp_payment_id VARCHAR(40) NULL,
  mp_status_detail VARCHAR(80) NULL,
  admin_notes TEXT NULL,
  paid_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY idx_pickup (pickup_date, pickup_time),
  KEY idx_status (status, payment_status),
  KEY idx_email (customer_email),
  KEY idx_google (google_sub)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  option_text VARCHAR(160) NOT NULL DEFAULT '',
  note VARCHAR(300) NOT NULL DEFAULT '',
  unit_price DECIMAL(10,2) NOT NULL,
  qty INT NOT NULL,
  KEY idx_order (order_id),
  CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS recipes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  yield_text VARCHAR(80) NOT NULL DEFAULT '',
  ingredients TEXT NOT NULL,
  steps TEXT NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  ip VARCHAR(45) NOT NULL,
  at DATETIME NOT NULL,
  KEY idx_ip_at (ip, at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS game_scores (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  google_sub VARCHAR(64) NOT NULL,
  score INT NOT NULL,
  created_at DATETIME NOT NULL,
  KEY idx_sub (google_sub, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
