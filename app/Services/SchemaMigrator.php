<?php
declare(strict_types=1);

namespace App\Services;

use PDO;

final class SchemaMigrator
{
    private static bool $checked = false;

    /**
     * Ensure existing database tables include every column required by all PHP Models/Controllers.
     * Must be called BEFORE opening a transaction because MySQL ALTER TABLE triggers implicit commit.
     */
    public static function ensureUpToDate(PDO $pdo, bool $force = false): array
    {
        if (self::$checked && !$force) {
            return [];
        }
        self::$checked = true;

        $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $added = [];

        self::ensureTelegramTables($pdo, $driver);
        self::ensureProductSizesTable($pdo, $driver);

        $migrations = [
            'admin_users' => [
                'username'      => "VARCHAR(120) NOT NULL DEFAULT ''",
                'password_hash' => "VARCHAR(255) NOT NULL DEFAULT ''",
                'full_name'     => "VARCHAR(120) NOT NULL DEFAULT 'Owner'",
                'role'          => "VARCHAR(60) NOT NULL DEFAULT 'Owner / Admin'",
                'is_active'     => 'TINYINT(1) NOT NULL DEFAULT 1',
                'created_at'    => $driver === 'sqlite' ? 'TEXT NULL' : 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
            ],
            'store_settings' => [
                'store_name'                => "VARCHAR(150) NOT NULL DEFAULT 'Bloom & Craft Atelier'",
                'tagline'                   => "VARCHAR(255) NOT NULL DEFAULT ''",
                'address'                   => "VARCHAR(255) NOT NULL DEFAULT ''",
                'whatsapp_number'           => "VARCHAR(30) NOT NULL DEFAULT '6281234567890'",
                'open_hours'                => "VARCHAR(100) NOT NULL DEFAULT '08:00 - 20:00 WIB'",
                'store_logo_path'           => 'MEDIUMTEXT NULL',
                'receipt_logo_path'         => 'MEDIUMTEXT NULL',
                'show_logo_on_receipt'      => 'TINYINT(1) NOT NULL DEFAULT 1',
                'theme_primary_hex'         => "CHAR(7) NOT NULL DEFAULT '#B05063'",
                'theme_bg_hex'              => "CHAR(7) NOT NULL DEFAULT '#FAF7F2'",
                'theme_card_hex'            => "CHAR(7) NOT NULL DEFAULT '#FFFDFB'",
                'theme_auto_card'           => 'TINYINT(1) NOT NULL DEFAULT 1',
                'require_dp'                => 'TINYINT(1) NOT NULL DEFAULT 1',
                'dp_type'                   => $driver === 'sqlite' ? "TEXT NOT NULL DEFAULT 'TIERED'" : "ENUM('TIERED','PERCENT','FIXED') NOT NULL DEFAULT 'TIERED'",
                'dp_value'                  => 'DECIMAL(12,2) NOT NULL DEFAULT 50.00',
                'min_order_for_dp'          => 'DECIMAL(12,2) NOT NULL DEFAULT 99999.00',
                'allow_full_payment'        => 'TINYINT(1) NOT NULL DEFAULT 1',
                'use_unique_code'           => 'TINYINT(1) NOT NULL DEFAULT 0',
                'qris_merchant_name'        => "VARCHAR(150) NOT NULL DEFAULT ''",
                'qris_image_path'           => 'MEDIUMTEXT NULL',
                'paper_width_mm'            => $driver === 'sqlite' ? 'INTEGER NOT NULL DEFAULT 58' : 'TINYINT UNSIGNED NOT NULL DEFAULT 58',
                'receipt_footer'            => 'TEXT NULL',
                'loyalty_points_per_amount' => 'DECIMAL(12,2) NOT NULL DEFAULT 10000.00',
                'loyalty_start_at'          => 'DATETIME NULL',
                'loyalty_end_at'            => 'DATETIME NULL',
                'opening_cash_balance'      => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
                'opening_balance_date'      => 'DATE NULL',
                'wa_tpl_occasion'           => 'TEXT NULL',
                'wa_tpl_after_sales'        => 'TEXT NULL',
                'wa_tpl_settlement'         => 'TEXT NULL',
            ],
            'dp_tiers' => [
                'min_total'  => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
                'max_total'  => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
                'mode'       => $driver === 'sqlite' ? "TEXT NOT NULL DEFAULT 'PERCENT'" : "ENUM('PERCENT','FIXED') NOT NULL DEFAULT 'PERCENT'",
                'dp_value'   => 'DECIMAL(12,2) NOT NULL DEFAULT 50.00',
                'sort_order' => 'INT NOT NULL DEFAULT 0',
            ],
            'product_categories' => [
                'name'       => "VARCHAR(100) NOT NULL DEFAULT ''",
                'sort_order' => 'INT NOT NULL DEFAULT 0',
            ],
            'product_sizes' => [
                'name'        => "VARCHAR(100) NOT NULL DEFAULT ''",
                'description' => 'VARCHAR(255) NULL',
                'sort_order'  => 'INT NOT NULL DEFAULT 0',
            ],
            'budget_presets' => [
                'amount' => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
            ],
            'products' => [
                'code'        => "VARCHAR(40) NOT NULL DEFAULT ''",
                'name'        => "VARCHAR(150) NOT NULL DEFAULT ''",
                'category'    => "VARCHAR(100) NOT NULL DEFAULT 'Fresh Flower'",
                'price'       => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
                'badge'       => 'VARCHAR(60) NULL',
                'image_path'  => 'MEDIUMTEXT NULL',
                'images_json' => 'MEDIUMTEXT NULL',
                'sizes_json'  => 'MEDIUMTEXT NULL',
                'description' => 'TEXT NULL',
                'is_active'   => 'TINYINT(1) NOT NULL DEFAULT 1',
                'created_at'  => $driver === 'sqlite' ? 'TEXT NULL' : 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
            ],
            'custom_groups' => [
                'code'                 => "VARCHAR(50) NOT NULL DEFAULT ''",
                'name'                 => "VARCHAR(120) NOT NULL DEFAULT ''",
                'subtitle'             => 'VARCHAR(255) NULL',
                'selection_mode'       => $driver === 'sqlite' ? "TEXT NOT NULL DEFAULT 'SINGLE'" : "ENUM('SINGLE','MULTI_QTY','MULTI_CHECK','COLOR_SWATCH') NOT NULL DEFAULT 'SINGLE'",
                'filter_by_group_code' => 'VARCHAR(50) NULL',
                'max_select'           => 'INT NULL',
                'is_required'          => 'TINYINT(1) NOT NULL DEFAULT 1',
                'is_active'            => 'TINYINT(1) NOT NULL DEFAULT 1',
                'sort_order'           => 'INT NOT NULL DEFAULT 0',
            ],
            'custom_items' => [
                'code'             => "VARCHAR(50) NOT NULL DEFAULT ''",
                'group_id'         => 'INT UNSIGNED NOT NULL DEFAULT 0',
                'parent_item_code' => 'VARCHAR(50) NULL',
                'name'             => "VARCHAR(150) NOT NULL DEFAULT ''",
                'description'      => 'VARCHAR(255) NULL',
                'pricing_mode'     => $driver === 'sqlite' ? "TEXT NOT NULL DEFAULT 'FLAT'" : "ENUM('FLAT','BY_SIZE') NOT NULL DEFAULT 'FLAT'",
                'base_price'       => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
                'max_slots'        => 'INT NULL',
                'slot_weight'      => 'INT NOT NULL DEFAULT 1',
                'hex_code'         => 'CHAR(7) NULL',
                'in_stock'         => 'TINYINT(1) NOT NULL DEFAULT 1',
                'sort_order'       => 'INT NOT NULL DEFAULT 0',
            ],
            'custom_item_size_prices' => [
                'custom_item_id' => 'INT UNSIGNED NOT NULL DEFAULT 0',
                'size_item_code' => "VARCHAR(50) NOT NULL DEFAULT ''",
                'price'          => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
            ],
            'inventory_items' => [
                'sku'               => "VARCHAR(60) NOT NULL DEFAULT ''",
                'name'              => "VARCHAR(150) NOT NULL DEFAULT ''",
                'item_type'         => $driver === 'sqlite' ? "TEXT NOT NULL DEFAULT 'BAHAN'" : "ENUM('BAHAN','BARANG') NOT NULL DEFAULT 'BAHAN'",
                'unit'              => "VARCHAR(40) NOT NULL DEFAULT 'pcs'",
                'stock'             => 'INT NOT NULL DEFAULT 0',
                'min_stock'         => 'INT NOT NULL DEFAULT 5',
                'unit_cost'         => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
                'linked_type'       => $driver === 'sqlite' ? "TEXT NOT NULL DEFAULT 'NONE'" : "ENUM('NONE','CUSTOM_ITEM','CATALOG_PRODUCT') NOT NULL DEFAULT 'NONE'",
                'linked_group_code' => 'VARCHAR(50) NULL',
                'linked_item_code'  => 'VARCHAR(50) NULL',
            ],
            'inventory_movements' => [
                'inventory_item_id' => 'INT UNSIGNED NOT NULL DEFAULT 0',
                'delta'             => 'INT NOT NULL DEFAULT 0',
                'balance_after'     => 'INT NOT NULL DEFAULT 0',
                'reason'            => "VARCHAR(255) NOT NULL DEFAULT ''",
                'ref_code'          => 'VARCHAR(60) NULL',
                'created_at'        => $driver === 'sqlite' ? 'TEXT NULL' : 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
            ],
            'customers' => [
                'name'              => "VARCHAR(150) NOT NULL DEFAULT ''",
                'whatsapp_number'   => "VARCHAR(30) NOT NULL DEFAULT ''",
                'preference_notes'  => 'TEXT NULL',
                'loyalty_points'    => 'INT NOT NULL DEFAULT 0',
                'last_contacted_at' => 'DATE NULL',
                'created_at'        => $driver === 'sqlite' ? 'TEXT NULL' : 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
            ],
            'customer_occasions' => [
                'customer_id'   => 'INT UNSIGNED NOT NULL DEFAULT 0',
                'label'         => "VARCHAR(150) NOT NULL DEFAULT ''",
                'occasion_date' => $driver === 'sqlite' ? 'TEXT NULL' : 'DATE NOT NULL',
            ],
            'vouchers' => [
                'code'             => "VARCHAR(40) NOT NULL DEFAULT ''",
                'title'            => "VARCHAR(150) NOT NULL DEFAULT ''",
                'discount_type'    => $driver === 'sqlite' ? "TEXT NOT NULL DEFAULT 'PERCENT'" : "ENUM('PERCENT','FIXED') NOT NULL DEFAULT 'PERCENT'",
                'discount_value'   => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
                'min_order_amount' => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
                'min_item_qty'     => 'INT NOT NULL DEFAULT 1',
                'target_segment'   => "VARCHAR(60) NOT NULL DEFAULT 'ALL'",
                'start_at'         => 'DATETIME NULL',
                'end_at'           => 'DATETIME NULL',
                'is_active'        => 'TINYINT(1) NOT NULL DEFAULT 1',
                'created_at'       => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
            ],
            'orders' => [
                'order_code'       => "VARCHAR(50) NOT NULL DEFAULT ''",
                'customer_id'      => 'INT UNSIGNED NULL',
                'customer_name'    => "VARCHAR(150) NOT NULL DEFAULT ''",
                'customer_wa'      => "VARCHAR(30) NOT NULL DEFAULT ''",
                'fulfillment_type' => "VARCHAR(60) NOT NULL DEFAULT 'Ambil di Toko'",
                'delivery_address' => 'TEXT NULL',
                'schedule_at'      => $driver === 'sqlite' ? 'TEXT NULL' : 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
                'voucher_code'     => 'VARCHAR(40) NULL',
                'subtotal_amount'  => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
                'discount_amount'  => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
                'total_amount'     => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
                'dp_paid'          => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
                'remaining_amount' => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
                'dp_status'        => "VARCHAR(60) NOT NULL DEFAULT 'Menunggu Verifikasi DP'",
                'proof_file_path'  => 'MEDIUMTEXT NULL',
                'stock_deducted'   => 'TINYINT(1) NOT NULL DEFAULT 0',
                'created_at'       => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
            ],
            'order_items' => [
                'order_id'               => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
                'item_mode'              => $driver === 'sqlite' ? "TEXT NOT NULL DEFAULT 'READY'" : "ENUM('READY','CUSTOM') NOT NULL DEFAULT 'READY'",
                'product_code'           => 'VARCHAR(40) NULL',
                'item_name'              => "VARCHAR(200) NOT NULL DEFAULT ''",
                'qty'                    => 'INT NOT NULL DEFAULT 1',
                'unit_price'             => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
                'subtotal'               => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
                'details_text'           => 'TEXT NULL',
                'custom_components_json' => $driver === 'sqlite' ? 'TEXT NULL' : 'JSON NULL',
            ],
            'cash_transactions' => [
                'tx_date'      => $driver === 'sqlite' ? 'TEXT NULL' : 'DATE NOT NULL',
                'tx_type'      => $driver === 'sqlite' ? "TEXT NOT NULL DEFAULT 'OUT'" : "ENUM('IN','OUT') NOT NULL DEFAULT 'OUT'",
                'pnl_group'    => $driver === 'sqlite' ? "TEXT NOT NULL DEFAULT 'OPEX'" : "ENUM('HPP','OPEX','OTHER_INCOME','CAPITAL','SALES') NOT NULL DEFAULT 'OPEX'",
                'category'     => "VARCHAR(120) NOT NULL DEFAULT ''",
                'account_name' => "VARCHAR(80) NOT NULL DEFAULT 'Kas Toko'",
                'amount'       => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
                'description'  => 'TEXT NULL',
                'created_at'   => $driver === 'sqlite' ? 'TEXT NULL' : 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
            ],
            'telegram_bots' => [
                'name'             => "VARCHAR(120) NOT NULL DEFAULT ''",
                'bot_username'     => "VARCHAR(100) NOT NULL DEFAULT ''",
                'purpose'          => $driver === 'sqlite' ? "TEXT NOT NULL DEFAULT 'ORDER_RECAP'" : "ENUM('DB_BACKUP','ORDER_RECAP') NOT NULL DEFAULT 'ORDER_RECAP'",
                'bot_token'        => "VARCHAR(255) NOT NULL DEFAULT ''",
                'chat_id'          => "VARCHAR(80) NOT NULL DEFAULT ''",
                'send_time'        => "CHAR(5) NOT NULL DEFAULT '08:00'",
                'is_active'        => 'TINYINT(1) NOT NULL DEFAULT 1',
                'last_status'      => "VARCHAR(30) NOT NULL DEFAULT 'UNKNOWN'",
                'last_health_at'   => $driver === 'sqlite' ? 'TEXT NULL' : 'DATETIME NULL',
                'last_health_msg'  => 'VARCHAR(255) NULL',
                'last_run_at'      => $driver === 'sqlite' ? 'TEXT NULL' : 'DATETIME NULL',
                'last_run_date'    => $driver === 'sqlite' ? 'TEXT NULL' : 'DATE NULL',
                'last_run_status'  => 'VARCHAR(30) NULL',
                'last_run_message' => 'TEXT NULL',
                'created_at'       => $driver === 'sqlite' ? 'TEXT NULL' : 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
                'updated_at'       => $driver === 'sqlite' ? 'TEXT NULL' : 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
            ],
            'telegram_bot_logs' => [
                'bot_id'     => 'INT UNSIGNED NOT NULL DEFAULT 0',
                'event_type' => "VARCHAR(30) NOT NULL DEFAULT ''",
                'status'     => "VARCHAR(20) NOT NULL DEFAULT 'OK'",
                'message'    => 'TEXT NULL',
                'created_at' => $driver === 'sqlite' ? 'TEXT NULL' : 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
            ],
        ];

        foreach ($migrations as $table => $columns) {
            if (!self::tableExists($pdo, $driver, $table)) {
                continue;
            }
            $existing = self::getColumns($pdo, $driver, $table);
            foreach ($columns as $col => $definition) {
                if (!isset($existing[$col])) {
                    $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$col}` {$definition}");
                    $added[] = "{$table}.{$col}";
                }
            }
        }

        // Upgrade narrow VARCHAR(255) media/dataURL columns to MEDIUMTEXT on MySQL
        if ($driver !== 'sqlite') {
            $widenColumns = [
                'store_settings' => ['store_logo_path', 'receipt_logo_path', 'qris_image_path'],
                'products'       => ['image_path'],
                'orders'         => ['proof_file_path'],
            ];
            foreach ($widenColumns as $table => $cols) {
                if (!self::tableExists($pdo, $driver, $table)) {
                    continue;
                }
                $existing = self::getColumns($pdo, $driver, $table);
                foreach ($cols as $col) {
                    if (isset($existing[$col]) && str_starts_with(strtolower($existing[$col]), 'varchar')) {
                        $pdo->exec("ALTER TABLE `{$table}` MODIFY COLUMN `{$col}` MEDIUMTEXT NULL");
                        $added[] = "{$table}.{$col}:MEDIUMTEXT";
                    }
                }
            }
        }

        return $added;
    }

    private static function ensureTelegramTables(PDO $pdo, string $driver): void
    {
        if ($driver === 'sqlite') {
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS telegram_bots (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    name TEXT NOT NULL,
                    bot_username TEXT NOT NULL DEFAULT \'\',
                    purpose TEXT NOT NULL DEFAULT \'ORDER_RECAP\',
                    bot_token TEXT NOT NULL DEFAULT \'\',
                    chat_id TEXT NOT NULL DEFAULT \'\',
                    send_time TEXT NOT NULL DEFAULT \'08:00\',
                    is_active INTEGER NOT NULL DEFAULT 1,
                    last_status TEXT NOT NULL DEFAULT \'UNKNOWN\',
                    last_health_at TEXT NULL,
                    last_health_msg TEXT NULL,
                    last_run_at TEXT NULL,
                    last_run_date TEXT NULL,
                    last_run_status TEXT NULL,
                    last_run_message TEXT NULL,
                    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                    updated_at TEXT DEFAULT CURRENT_TIMESTAMP
                )'
            );
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS telegram_bot_logs (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    bot_id INTEGER NOT NULL,
                    event_type TEXT NOT NULL,
                    status TEXT NOT NULL,
                    message TEXT NULL,
                    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (bot_id) REFERENCES telegram_bots(id) ON DELETE CASCADE
                )'
            );
            return;
        }

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS telegram_bots (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(120) NOT NULL,
                bot_username VARCHAR(100) NOT NULL DEFAULT \'\',
                purpose ENUM(\'DB_BACKUP\',\'ORDER_RECAP\') NOT NULL DEFAULT \'ORDER_RECAP\',
                bot_token VARCHAR(255) NOT NULL DEFAULT \'\',
                chat_id VARCHAR(80) NOT NULL DEFAULT \'\',
                send_time CHAR(5) NOT NULL DEFAULT \'08:00\',
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                last_status VARCHAR(30) NOT NULL DEFAULT \'UNKNOWN\',
                last_health_at DATETIME NULL,
                last_health_msg VARCHAR(255) NULL,
                last_run_at DATETIME NULL,
                last_run_date DATE NULL,
                last_run_status VARCHAR(30) NULL,
                last_run_message TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB'
        );
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS telegram_bot_logs (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                bot_id INT UNSIGNED NOT NULL,
                event_type VARCHAR(30) NOT NULL,
                status VARCHAR(20) NOT NULL,
                message TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_tbl_bot FOREIGN KEY (bot_id) REFERENCES telegram_bots(id) ON DELETE CASCADE
            ) ENGINE=InnoDB'
        );
    }

    private static function ensureProductSizesTable(PDO $pdo, string $driver): void
    {
        if ($driver === 'sqlite') {
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS product_sizes (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    name TEXT NOT NULL UNIQUE,
                    description TEXT NULL,
                    sort_order INTEGER NOT NULL DEFAULT 0
                )'
            );
            return;
        }
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS product_sizes (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL UNIQUE,
                description VARCHAR(255) NULL,
                sort_order INT NOT NULL DEFAULT 0
            ) ENGINE=InnoDB'
        );
    }

    private static function tableExists(PDO $pdo, string $driver, string $table): bool
    {
        if ($driver === 'sqlite') {
            $stmt = $pdo->prepare("SELECT name FROM sqlite_master WHERE type = 'table' AND name = :t LIMIT 1");
            $stmt->execute(['t' => $table]);
            return $stmt->fetchColumn() !== false;
        }
        $stmt = $pdo->prepare(
            'SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t LIMIT 1'
        );
        $stmt->execute(['t' => $table]);
        return $stmt->fetchColumn() !== false;
    }

    /** @return array<string, string> Map of column_name => data_type */
    private static function getColumns(PDO $pdo, string $driver, string $table): array
    {
        if ($driver === 'sqlite') {
            $rows = $pdo->query("PRAGMA table_info(`{$table}`)")->fetchAll();
            $map = [];
            foreach ($rows as $r) {
                $map[(string)$r['name']] = (string)$r['type'];
            }
            return $map;
        }
        $stmt = $pdo->prepare(
            'SELECT COLUMN_NAME, DATA_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t'
        );
        $stmt->execute(['t' => $table]);
        $map = [];
        foreach ($stmt->fetchAll() as $r) {
            $map[(string)$r['COLUMN_NAME']] = (string)$r['DATA_TYPE'];
        }
        return $map;
    }
}
