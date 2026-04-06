-- ============================================================
--  AREKOST — TABEL FILTER HARGA
--  Jalankan file ini di phpMyAdmin → pilih arekost_db → Import
--  Tabel ini mengatur opsi harga di dropdown navbar
-- ============================================================

USE arekost_db;

-- ============================================================
--  TABEL filter_harga
--  Setiap baris = 1 opsi harga di dropdown navbar
-- ============================================================
CREATE TABLE IF NOT EXISTS filter_harga (
    id_filter   INT AUTO_INCREMENT PRIMARY KEY,
    kode        VARCHAR(30)     NOT NULL UNIQUE,  -- kode unik: 'murah', 'sedang', 'mahal', dll
    label       VARCHAR(100)    NOT NULL,          -- nama tampil: 'Ekonomis', 'Menengah', 'Premium'
    rentang     VARCHAR(150)    NOT NULL,          -- keterangan rentang: 'Di bawah Rp 500.000/bulan'
    harga_min   INT             DEFAULT NULL,      -- batas bawah harga (NULL = tidak ada batas)
    harga_max   INT             DEFAULT NULL,      -- batas atas harga (NULL = tidak ada batas)
    icon        VARCHAR(10)     DEFAULT '💰',      -- emoji icon
    warna       VARCHAR(20)     DEFAULT 'all',     -- kelas warna CSS: all, green, orange, red
    urutan      INT             DEFAULT 0,         -- urutan tampil di dropdown
    status_aktif TINYINT(1)    DEFAULT 1           -- 1=tampil, 0=sembunyikan
);

-- ============================================================
--  DATA DEFAULT
-- ============================================================
INSERT IGNORE INTO filter_harga (kode, label, rentang, harga_min, harga_max, icon, warna, urutan, status_aktif) VALUES
('semua',  'Semua Harga',  'Tampilkan semua kost',             NULL,    NULL,     '🏠', 'all',    1, 1),
('murah',  'Ekonomis',     'Di bawah Rp 500.000/bulan',        NULL,    500000,   '💚', 'green',  2, 1),
('sedang', 'Menengah',     'Rp 500.000 – Rp 1.000.000/bulan',  500001,  1000000,  '🟠', 'orange', 3, 1),
('mahal',  'Premium',      'Di atas Rp 1.000.000/bulan',       1000001, NULL,     '🔴', 'red',    4, 1);

-- ============================================================
--  CARA EDIT / TAMBAH RENTANG HARGA
--  Contoh: tambah rentang baru "Super Hemat" < Rp 300.000
-- ============================================================
-- INSERT INTO filter_harga (kode, label, rentang, harga_min, harga_max, icon, warna, urutan)
-- VALUES ('super_hemat', 'Super Hemat', 'Di bawah Rp 300.000/bulan', NULL, 300000, '🤑', 'green', 2);

-- ============================================================
--  CARA UPDATE LABEL / RENTANG YANG SUDAH ADA
-- ============================================================
-- UPDATE filter_harga SET label='Budget', rentang='Di bawah Rp 400.000' WHERE kode='murah';

-- ============================================================
--  CARA SEMBUNYIKAN OPSI (tanpa hapus)
-- ============================================================
-- UPDATE filter_harga SET status_aktif=0 WHERE kode='mahal';
