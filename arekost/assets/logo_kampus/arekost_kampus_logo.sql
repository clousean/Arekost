-- ============================================================
--  AREKOST — UPDATE TABEL KAMPUS: TAMBAH KOLOM LOGO
--  Jalankan file ini di phpMyAdmin → pilih arekost_db → Import
-- ============================================================

USE arekost_db;

-- ============================================================
--  STEP 1: Tambah kolom logo_url ke tabel kampus
--  (IF NOT EXISTS agar aman jika dijalankan ulang)
-- ============================================================
ALTER TABLE kampus
  ADD COLUMN IF NOT EXISTS logo_url VARCHAR(500) DEFAULT NULL
    COMMENT 'Path atau URL logo kampus, contoh: assets/logo_kampus/logo_ub.jpg';

-- ============================================================
--  STEP 2: Update logo untuk kampus yang sudah ada
--  Sesuaikan path jika folder berbeda
-- ============================================================

-- Universitas Brawijaya (UB)
UPDATE kampus SET logo_url = 'assets/logo_kampus/logo_ub.jpg'
WHERE singkatan = 'UB';

-- Universitas Negeri Malang (UM)
UPDATE kampus SET logo_url = 'assets/logo_kampus/logo_um.jpg'
WHERE singkatan = 'UM';

-- ============================================================
--  STEP 3: Tambah kampus baru lengkap dengan logo
--  (gunakan INSERT IGNORE agar aman jika sudah ada)
-- ============================================================

-- Contoh tambah kampus baru dengan logo:
-- INSERT IGNORE INTO kampus (nama_kampus, singkatan, latitude, longitude, logo_url)
-- VALUES ('Universitas Widyagama', 'UWG', -7.9623, 112.6198, 'assets/logo_kampus/logo_uwg.jpg');

-- ============================================================
--  CARA UPDATE LOGO KAMPUS LAINNYA
--  Tinggal ganti singkatan dan nama file logo
-- ============================================================

-- UIN Maulana Malik Ibrahim
-- UPDATE kampus SET logo_url = 'assets/logo_kampus/logo_uin.jpg' WHERE singkatan = 'UIN';

-- ITN Malang
-- UPDATE kampus SET logo_url = 'assets/logo_kampus/logo_itn.jpg' WHERE singkatan = 'ITN';

-- UMM
-- UPDATE kampus SET logo_url = 'assets/logo_kampus/logo_umm.jpg' WHERE singkatan = 'UMM';

-- POLINEMA
-- UPDATE kampus SET logo_url = 'assets/logo_kampus/logo_polinema.jpg' WHERE singkatan = 'POLINEMA';

-- ============================================================
--  CEK HASIL
-- ============================================================
SELECT id_kampus, nama_kampus, singkatan, logo_url FROM kampus;
