-- =========================================================
-- BouquetStore MySQL / MariaDB Schema (Native PHP MVC)
-- Compatible with XAMPP MariaDB 10.4+ / MySQL 8.0+
-- =========================================================

CREATE DATABASE IF NOT EXISTS bouquetstore_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE bouquetstore_db;

-- 1. Admin Users
CREATE TABLE IF NOT EXISTS admin_users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  role VARCHAR(60) NOT NULL DEFAULT 'Owner / Admin',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Store Settings & Theme Template
CREATE TABLE IF NOT EXISTS store_settings (
  id TINYINT UNSIGNED PRIMARY KEY DEFAULT 1,
  store_name VARCHAR(150) NOT NULL,
  tagline VARCHAR(255) NOT NULL DEFAULT '',
  address VARCHAR(255) NOT NULL DEFAULT '',
  whatsapp_number VARCHAR(30) NOT NULL,
  open_hours VARCHAR(100) NOT NULL DEFAULT '08:00 - 20:00 WIB',
  store_logo_path MEDIUMTEXT NULL,
  receipt_logo_path MEDIUMTEXT NULL,
  show_logo_on_receipt TINYINT(1) NOT NULL DEFAULT 1,
  theme_primary_hex CHAR(7) NOT NULL DEFAULT '#B05063',
  theme_bg_hex CHAR(7) NOT NULL DEFAULT '#FAF7F2',
  theme_card_hex CHAR(7) NOT NULL DEFAULT '#FFFDFB',
  theme_auto_card TINYINT(1) NOT NULL DEFAULT 1,
  require_dp TINYINT(1) NOT NULL DEFAULT 1,
  dp_type ENUM('TIERED','PERCENT','FIXED') NOT NULL DEFAULT 'TIERED',
  dp_value DECIMAL(12,2) NOT NULL DEFAULT 50.00,
  min_order_for_dp DECIMAL(12,2) NOT NULL DEFAULT 99999.00,
  allow_full_payment TINYINT(1) NOT NULL DEFAULT 1,
  use_unique_code TINYINT(1) NOT NULL DEFAULT 0,
  qris_merchant_name VARCHAR(150) NOT NULL DEFAULT '',
  qris_image_path MEDIUMTEXT NULL,
  paper_width_mm TINYINT UNSIGNED NOT NULL DEFAULT 58,
  receipt_footer TEXT NULL,
  loyalty_points_per_amount DECIMAL(12,2) NOT NULL DEFAULT 10000.00,
  loyalty_start_at DATETIME NULL,
  loyalty_end_at DATETIME NULL,
  opening_cash_balance DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  opening_balance_date DATE NULL,
  wa_tpl_occasion TEXT NULL,
  wa_tpl_after_sales TEXT NULL,
  wa_tpl_settlement TEXT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Tiered DP Rules
CREATE TABLE IF NOT EXISTS dp_tiers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  min_total DECIMAL(12,2) NOT NULL,
  max_total DECIMAL(12,2) NOT NULL,
  mode ENUM('PERCENT','FIXED') NOT NULL DEFAULT 'PERCENT',
  dp_value DECIMAL(12,2) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- 4. Product Categories & Budget Presets
CREATE TABLE IF NOT EXISTS product_categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_sizes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS budget_presets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  amount DECIMAL(12,2) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 5. Ready-Made Catalog Products
CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  category VARCHAR(100) NOT NULL,
  price DECIMAL(12,2) NOT NULL,
  badge VARCHAR(60) NULL,
  image_path MEDIUMTEXT NULL,
  images_json MEDIUMTEXT NULL,
  sizes_json MEDIUMTEXT NULL,
  description TEXT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 6. Dynamic Custom Bouquet Groups & Items
CREATE TABLE IF NOT EXISTS custom_groups (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  subtitle VARCHAR(255) NULL,
  selection_mode ENUM('SINGLE','MULTI_QTY','MULTI_CHECK','COLOR_SWATCH') NOT NULL DEFAULT 'SINGLE',
  filter_by_group_code VARCHAR(50) NULL,
  max_select INT NULL,
  is_required TINYINT(1) NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS custom_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,
  group_id INT UNSIGNED NOT NULL,
  parent_item_code VARCHAR(50) NULL,
  name VARCHAR(150) NOT NULL,
  description VARCHAR(255) NULL,
  pricing_mode ENUM('FLAT','BY_SIZE') NOT NULL DEFAULT 'FLAT',
  base_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  max_slots INT NULL,
  slot_weight INT NOT NULL DEFAULT 1,
  hex_code CHAR(7) NULL,
  in_stock TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_ci_group FOREIGN KEY (group_id) REFERENCES custom_groups(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS custom_item_size_prices (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  custom_item_id INT UNSIGNED NOT NULL,
  size_item_code VARCHAR(50) NOT NULL,
  price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  UNIQUE KEY uk_item_size (custom_item_id, size_item_code),
  CONSTRAINT fk_cisp_item FOREIGN KEY (custom_item_id) REFERENCES custom_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. Inventory / Stock Management (Barang & Bahan)
CREATE TABLE IF NOT EXISTS inventory_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sku VARCHAR(60) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  item_type ENUM('BAHAN','BARANG') NOT NULL DEFAULT 'BAHAN',
  unit VARCHAR(40) NOT NULL DEFAULT 'pcs',
  stock INT NOT NULL DEFAULT 0,
  min_stock INT NOT NULL DEFAULT 5,
  unit_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  linked_type ENUM('NONE','CUSTOM_ITEM','CATALOG_PRODUCT') NOT NULL DEFAULT 'NONE',
  linked_group_code VARCHAR(50) NULL,
  linked_item_code VARCHAR(50) NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_inv_link (linked_type, linked_group_code, linked_item_code)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS inventory_movements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  inventory_item_id INT UNSIGNED NOT NULL,
  delta INT NOT NULL,
  balance_after INT NOT NULL,
  reason VARCHAR(255) NOT NULL,
  ref_code VARCHAR(60) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_im_item FOREIGN KEY (inventory_item_id) REFERENCES inventory_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. CRM: Customers, Occasions & Vouchers
CREATE TABLE IF NOT EXISTS customers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  whatsapp_number VARCHAR(30) NOT NULL UNIQUE,
  preference_notes TEXT NULL,
  loyalty_points INT NOT NULL DEFAULT 0,
  last_contacted_at DATE NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customer_occasions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL,
  label VARCHAR(150) NOT NULL,
  occasion_date DATE NOT NULL,
  CONSTRAINT fk_co_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vouchers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  title VARCHAR(150) NOT NULL,
  discount_type ENUM('PERCENT','FIXED') NOT NULL DEFAULT 'PERCENT',
  discount_value DECIMAL(12,2) NOT NULL,
  min_order_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  min_item_qty INT NOT NULL DEFAULT 1,
  target_segment VARCHAR(60) NOT NULL DEFAULT 'ALL',
  start_at DATETIME NULL,
  end_at DATETIME NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 9. Orders & Order Items
CREATE TABLE IF NOT EXISTS orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_code VARCHAR(50) NOT NULL UNIQUE,
  customer_id INT UNSIGNED NULL,
  customer_name VARCHAR(150) NOT NULL,
  customer_wa VARCHAR(30) NOT NULL,
  fulfillment_type VARCHAR(60) NOT NULL,
  delivery_address TEXT NULL,
  schedule_at DATETIME NOT NULL,
  voucher_code VARCHAR(40) NULL,
  subtotal_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  total_amount DECIMAL(12,2) NOT NULL,
  dp_paid DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  remaining_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  dp_status VARCHAR(60) NOT NULL DEFAULT 'Menunggu Verifikasi DP',
  proof_file_path MEDIUMTEXT NULL,
  stock_deducted TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ord_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  item_mode ENUM('READY','CUSTOM') NOT NULL,
  product_code VARCHAR(40) NULL,
  item_name VARCHAR(200) NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  unit_price DECIMAL(12,2) NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  details_text TEXT NULL,
  custom_components_json JSON NULL,
  CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. Accounting: Cash Ledger
CREATE TABLE IF NOT EXISTS cash_transactions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tx_date DATE NOT NULL,
  tx_type ENUM('IN','OUT') NOT NULL,
  pnl_group ENUM('HPP','OPEX','OTHER_INCOME','CAPITAL','SALES') NOT NULL,
  category VARCHAR(120) NOT NULL,
  account_name VARCHAR(80) NOT NULL DEFAULT 'Kas Toko',
  amount DECIMAL(12,2) NOT NULL,
  description TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 11. Telegram Bots & Execution Logs
CREATE TABLE IF NOT EXISTS telegram_bots (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  bot_username VARCHAR(100) NOT NULL DEFAULT '',
  purpose ENUM('DB_BACKUP','ORDER_RECAP') NOT NULL DEFAULT 'ORDER_RECAP',
  bot_token VARCHAR(255) NOT NULL DEFAULT '',
  chat_id VARCHAR(80) NOT NULL DEFAULT '',
  send_time CHAR(5) NOT NULL DEFAULT '08:00',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_status VARCHAR(30) NOT NULL DEFAULT 'UNKNOWN',
  last_health_at DATETIME NULL,
  last_health_msg VARCHAR(255) NULL,
  last_run_at DATETIME NULL,
  last_run_date DATE NULL,
  last_run_status VARCHAR(30) NULL,
  last_run_message TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS telegram_bot_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bot_id INT UNSIGNED NOT NULL,
  event_type VARCHAR(30) NOT NULL,
  status VARCHAR(20) NOT NULL,
  message TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_tbl_bot FOREIGN KEY (bot_id) REFERENCES telegram_bots(id) ON DELETE CASCADE
) ENGINE=InnoDB;
