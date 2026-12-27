-- =========================================================
-- BouquetStore Optional Initial Master Template (Production-Clean)
-- Berisi template aturan DP, kategori, preset budget, dan grup custom buket
-- tanpa akun default, pesanan dummy, pelanggan dummy, atau transaksi kas dummy.
-- =========================================================
USE bouquetstore_db;

INSERT IGNORE INTO dp_tiers (id, min_total, max_total, mode, dp_value, sort_order) VALUES
  (1, 100000, 200000, 'PERCENT', 50, 1),
  (2, 200001, 500000, 'PERCENT', 75, 2),
  (3, 500001, 10000000, 'PERCENT', 75, 3);

INSERT IGNORE INTO product_categories (name, sort_order) VALUES
  ('Fresh Flower', 1), ('Snack Bouquet', 2), ('Money Bouquet', 3), ('Artificial', 4);

INSERT IGNORE INTO product_sizes (name, description, sort_order) VALUES
  ('Mini', '~25 cm (Simpel)', 1),
  ('Small (S)', '~35 cm', 2),
  ('Medium (M)', '~45 cm (Populer)', 3),
  ('Large (L)', '~60 cm (Mewah)', 4);

INSERT IGNORE INTO budget_presets (amount) VALUES
  (75000), (100000), (150000), (250000), (500000);

INSERT IGNORE INTO custom_groups (id, code, name, subtitle, selection_mode, filter_by_group_code, max_select, is_required, is_active, sort_order) VALUES
  (1, 'GRP-SIZE', 'Ukuran Buket', 'Menentukan jasa rangkai & kapasitas isi', 'SINGLE', NULL, NULL, 1, 1, 1),
  (2, 'GRP-TYPE', 'Jenis Buket', 'Menyaring daftar isi buket yang sesuai', 'SINGLE', NULL, NULL, 1, 1, 2),
  (3, 'GRP-FILLING', 'Isi Buket & Stok', 'Pilih item isian & jumlahnya', 'MULTI_QTY', 'GRP-TYPE', NULL, 1, 1, 3),
  (4, 'GRP-WRAP-MODEL', 'Model Wrapping', 'Gaya pembungkus • harga menyesuaikan ukuran buket', 'SINGLE', NULL, NULL, 1, 1, 4),
  (5, 'GRP-WRAP-COLOR', 'Warna Wrapping', 'Pilih 1 sampai 2 kombinasi warna', 'COLOR_SWATCH', NULL, 2, 1, 1, 5),
  (6, 'GRP-ADDON', 'Add-ons & Pelengkap', 'Tambahan opsional sesuai selera', 'MULTI_CHECK', NULL, NULL, 0, 1, 6);

INSERT IGNORE INTO custom_items (id, code, group_id, parent_item_code, name, description, pricing_mode, base_price, max_slots, slot_weight, hex_code, in_stock, sort_order) VALUES
  (1, 'SZ-MINI', 1, NULL, 'Mini', '~25 cm (Simpel)', 'FLAT', 20000, 3, 1, NULL, 1, 1),
  (2, 'SZ-S', 1, NULL, 'Small (S)', '~35 cm', 'FLAT', 35000, 5, 1, NULL, 1, 2),
  (3, 'SZ-M', 1, NULL, 'Medium (M)', '~45 cm (Populer)', 'FLAT', 50000, 8, 1, NULL, 1, 3),
  (4, 'SZ-L', 1, NULL, 'Large (L)', '~60 cm (Mewah)', 'FLAT', 75000, 12, 1, NULL, 1, 4),

  (5, 'TP-FRESH', 2, NULL, 'Fresh Flower', 'Bunga segar pilihan', 'FLAT', 10000, NULL, 1, NULL, 1, 1),
  (6, 'TP-SNACK', 2, NULL, 'Snack Bouquet', 'Cokelat & jajanan favorit', 'FLAT', 5000, NULL, 1, NULL, 1, 2),
  (7, 'TP-ART', 2, NULL, 'Artificial Flower', 'Bunga awet selamanya', 'FLAT', 5000, NULL, 1, NULL, 1, 3),
  (8, 'TP-MONEY', 2, NULL, 'Money Bouquet', 'Rangkai uang rapi', 'FLAT', 25000, NULL, 1, NULL, 1, 4),

  (9, 'FL-1', 3, 'TP-FRESH', 'Mawar Merah (per tangkai)', '1 slot/item', 'FLAT', 15000, NULL, 1, NULL, 1, 1),
  (10, 'FL-2', 3, 'TP-FRESH', 'Mawar Pink Pastel (per tangkai)', '1 slot/item', 'FLAT', 16000, NULL, 1, NULL, 1, 2),
  (11, 'FL-3', 3, 'TP-FRESH', 'Baby Breath (1 ikat)', '2 slot/item', 'FLAT', 25000, NULL, 2, NULL, 1, 3),
  (12, 'FL-4', 3, 'TP-FRESH', 'Bunga Matahari', '2 slot/item', 'FLAT', 25000, NULL, 2, NULL, 1, 4),
  (13, 'FL-5', 3, 'TP-SNACK', 'SilverQueen 58g', '1 slot/item', 'FLAT', 18000, NULL, 1, NULL, 1, 5),
  (14, 'FL-6', 3, 'TP-SNACK', 'Pocky Chocolate / Strawberry', '1 slot/item', 'FLAT', 11000, NULL, 1, NULL, 1, 6),
  (15, 'FL-7', 3, 'TP-SNACK', 'Ferrero Rocher (isi 3)', '1 slot/item', 'FLAT', 32000, NULL, 1, NULL, 1, 7),
  (16, 'FL-8', 3, 'TP-SNACK', 'Dairy Milk / KitKat', '1 slot/item', 'FLAT', 14000, NULL, 1, NULL, 1, 8),
  (17, 'FL-9', 3, 'TP-ART', 'Tulip Artificial Premium', '1 slot/item', 'FLAT', 18000, NULL, 1, NULL, 1, 9),
  (18, 'FL-10', 3, 'TP-ART', 'Daisy Artificial', '1 slot/item', 'FLAT', 12000, NULL, 1, NULL, 1, 10),
  (19, 'FL-11', 3, 'TP-ART', 'Hydrangea Artificial', '2 slot/item', 'FLAT', 35000, NULL, 2, NULL, 1, 11),
  (20, 'FL-12', 3, 'TP-MONEY', 'Slot Uang Pecahan Rp 10.000', '1 slot/item', 'FLAT', 12000, NULL, 1, NULL, 1, 12),
  (21, 'FL-13', 3, 'TP-MONEY', 'Slot Uang Pecahan Rp 20.000', '1 slot/item', 'FLAT', 22000, NULL, 1, NULL, 1, 13),
  (22, 'FL-14', 3, 'TP-MONEY', 'Slot Uang Pecahan Rp 50.000', '1 slot/item', 'FLAT', 52500, NULL, 1, NULL, 1, 14),

  (23, 'WM-KOR', 4, NULL, 'Korean Layered', 'Elegan berlayer', 'BY_SIZE', 10000, NULL, 1, NULL, 1, 1),
  (24, 'WM-RND', 4, NULL, 'Round Classic', 'Bentuk bulat rapi', 'BY_SIZE', 5000, NULL, 1, NULL, 1, 2),
  (25, 'WM-RST', 4, NULL, 'Rustic Kraft', 'Kertas kraft estetik', 'BY_SIZE', 5000, NULL, 1, NULL, 1, 3),
  (26, 'WM-BOX', 4, NULL, 'Transparent Bag/Box', 'Tampak mewah', 'BY_SIZE', 20000, NULL, 1, NULL, 1, 4),

  (27, 'WC-1', 5, NULL, 'Dusty Pink', NULL, 'FLAT', 0, NULL, 1, '#e8a5b2', 1, 1),
  (28, 'WC-2', 5, NULL, 'Sage Green', NULL, 'FLAT', 0, NULL, 1, '#9bb89f', 1, 2),
  (29, 'WC-3', 5, NULL, 'Cream Ivory', NULL, 'FLAT', 0, NULL, 1, '#f5ebd6', 1, 3),
  (30, 'WC-4', 5, NULL, 'Midnight Black', NULL, 'FLAT', 0, NULL, 1, '#2b2b2b', 1, 4),
  (31, 'WC-5', 5, NULL, 'Soft Lilac', NULL, 'FLAT', 0, NULL, 1, '#c8b6e2', 1, 5),
  (32, 'WC-6', 5, NULL, 'Champagne Gold', NULL, 'FLAT', 0, NULL, 1, '#d4b475', 1, 6),

  (33, 'AD-1', 6, NULL, 'Kartu Ucapan Custom', 'Cetak tulisan ucapan', 'FLAT', 5000, NULL, 1, NULL, 1, 1),
  (34, 'AD-2', 6, NULL, 'Lampu LED Fairy Warm', 'Panjang menyesuaikan ukuran buket', 'BY_SIZE', 12000, NULL, 1, NULL, 1, 2),
  (35, 'AD-3', 6, NULL, 'Boneka Bear Mini', 'Aksen boneka lucu', 'FLAT', 20000, NULL, 1, NULL, 1, 3),
  (36, 'AD-4', 6, NULL, 'Topper Acrylic (Wisuda/Ultah)', 'Akrilik premium', 'FLAT', 15000, NULL, 1, NULL, 1, 4),
  (37, 'AD-5', 6, NULL, 'Paperbag Eksklusif', 'Ukuran paperbag mengikuti buket', 'BY_SIZE', 15000, NULL, 1, NULL, 1, 5);

INSERT IGNORE INTO custom_item_size_prices (custom_item_id, size_item_code, price) VALUES
  (23, 'SZ-MINI', 5000), (23, 'SZ-S', 10000), (23, 'SZ-M', 15000), (23, 'SZ-L', 25000),
  (24, 'SZ-MINI', 3000), (24, 'SZ-S', 5000), (24, 'SZ-M', 8000), (24, 'SZ-L', 15000),
  (25, 'SZ-MINI', 3000), (25, 'SZ-S', 5000), (25, 'SZ-M', 10000), (25, 'SZ-L', 15000),
  (26, 'SZ-MINI', 12000), (26, 'SZ-S', 18000), (26, 'SZ-M', 25000), (26, 'SZ-L', 35000),
  (34, 'SZ-MINI', 10000), (34, 'SZ-S', 12000), (34, 'SZ-M', 15000), (34, 'SZ-L', 20000),
  (37, 'SZ-MINI', 10000), (37, 'SZ-S', 15000), (37, 'SZ-M', 18000), (37, 'SZ-L', 25000);
