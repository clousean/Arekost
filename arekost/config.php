<?php
// ============================================================
//  AREKOST - Konfigurasi Database
//  File: config.php
//  Ganti nilai di bawah sesuai setting MySQL kamu
// ============================================================

define('DB_HOST',    'localhost');
define('DB_USER',    'root');       // ← ganti username MySQL kamu
define('DB_PASS',    '');           // ← ganti password MySQL kamu
define('DB_NAME',    'arekost_db');
define('DB_CHARSET', 'utf8mb4');

// ============================================================
//  Koneksi PDO (lebih aman dari mysqli)
// ============================================================
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=".DB_CHARSET;
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('<p style="color:red;font-family:sans-serif;padding:20px">
                ❌ Koneksi database gagal!<br>
                Pastikan MySQL berjalan dan setting di <b>config.php</b> sudah benar.<br><br>
                <small>' . $e->getMessage() . '</small>
            </p>');
        }
    }
    return $pdo;
}

// ============================================================
//  Helper Functions
// ============================================================

// Format harga: 650000 → Rp 650.000
function formatHarga(int $harga): string {
    return 'Rp ' . number_format($harga, 0, ',', '.');
}

// Ambil URL foto cover kost
function getFotoCover(int $id_kost): string {
    $db   = getDB();
    $stmt = $db->prepare("SELECT url_foto FROM foto WHERE id_kost = ? AND is_cover = 1 LIMIT 1");
    $stmt->execute([$id_kost]);
    $foto = $stmt->fetchColumn();
    return $foto ?: 'https://images.unsplash.com/photo-1555854877-bab0e564b8d5?w=600&q=80';
}

// Ambil harga kamar termurah dari kost
function getHargaMin(int $id_kost): int {
    $db   = getDB();
    $stmt = $db->prepare("SELECT MIN(harga_kamar) FROM kamar WHERE id_kost = ? AND status_kamar = 'tersedia'");
    $stmt->execute([$id_kost]);
    return (int)($stmt->fetchColumn() ?: 0);
}

// Ambil fasilitas kost (maks 5 untuk ditampilkan di card)
function getFasilitasKost(int $id_kost, int $limit = 5): array {
    $db   = getDB();
    $stmt = $db->prepare("
        SELECT f.nama_fasilitas, f.icon
        FROM fasilitas_kost fk
        JOIN fasilitas f ON fk.id_fas = f.id_fas
        WHERE fk.id_kost = ?
        LIMIT $limit
    ");
    $stmt->execute([$id_kost]);
    return $stmt->fetchAll();
}
?>
