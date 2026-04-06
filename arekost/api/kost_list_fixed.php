<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// ---- Koneksi langsung ----
$host = 'localhost';
$user = 'root';
$pass = '';           // isi password MySQL kamu jika ada
$db   = 'arekost_db';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Koneksi DB gagal: ' . $e->getMessage()]);
    exit;
}

function formatRupiah($angka) {
    return 'Rp ' . number_format((int)$angka, 0, ',', '.');
}

// ---- Filter params ----
$jenis  = $_GET['jenis']  ?? 'semua';
$harga  = $_GET['harga']  ?? 'semua';
$kampus = $_GET['kampus'] ?? null;
$q      = trim($_GET['q'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 12;
$offset = ($page - 1) * $limit;

$where  = ["k.status_aktif = 1"];
$params = [];

if ($jenis !== 'semua') {
    $where[] = "k.jenis_kost = :jenis";
    $params[':jenis'] = $jenis;
}
if ($harga === 'murah') {
    $where[] = "km.harga_min <= 500000";
} elseif ($harga === 'sedang') {
    $where[] = "km.harga_min BETWEEN 500001 AND 1000000";
} elseif ($harga === 'mahal') {
    $where[] = "km.harga_min > 1000000";
}
if ($kampus) {
    $where[] = "k.id_kampus_terdekat = :kampus";
    $params[':kampus'] = (int)$kampus;
}
if ($q !== '') {
    $where[] = "(k.nama_kost LIKE :q OR a.kecamatan LIKE :q OR a.jalan LIKE :q)";
    $params[':q'] = "%$q%";
}

$whereSQL = "WHERE " . implode(" AND ", $where);

$sql = "
    SELECT
        k.id_kost, k.nama_kost, k.jenis_kost, k.jarak_kampus_terdekat,
        a.kecamatan, a.jalan,
        kp.nama_kampus AS kampus_terdekat,
        kp.singkatan   AS singkatan_kampus,
        km.harga_min, km.harga_max, km.unit_tersedia,
        f.url_foto AS foto_cover
    FROM kost k
    JOIN alamat a ON k.id_alamat = a.id_alamat
    LEFT JOIN kampus kp ON k.id_kampus_terdekat = kp.id_kampus
    LEFT JOIN (
        SELECT id_kost,
               MIN(harga_kamar) AS harga_min,
               MAX(harga_kamar) AS harga_max,
               SUM(CASE WHEN status_kamar='tersedia' THEN jumlah_unit ELSE 0 END) AS unit_tersedia
        FROM kamar GROUP BY id_kost
    ) km ON k.id_kost = km.id_kost
    LEFT JOIN foto f ON k.id_kost = f.id_kost AND f.is_cover = 1
    $whereSQL
    ORDER BY k.id_kost DESC
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $val) $stmt->bindValue($key, $val);
$stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$kosts = $stmt->fetchAll();

// Hitung total
$countSQL = "
    SELECT COUNT(*) FROM kost k
    JOIN alamat a ON k.id_alamat = a.id_alamat
    LEFT JOIN (SELECT id_kost, MIN(harga_kamar) AS harga_min FROM kamar GROUP BY id_kost) km
        ON k.id_kost = km.id_kost
    $whereSQL
";
$countStmt = $pdo->prepare($countSQL);
foreach ($params as $key => $val) $countStmt->bindValue($key, $val);
$countStmt->execute();
$total = (int)$countStmt->fetchColumn();

foreach ($kosts as &$k) {
    $k['harga_min_fmt'] = $k['harga_min'] ? formatRupiah($k['harga_min']) : '-';
    $k['harga_max_fmt'] = $k['harga_max'] ? formatRupiah($k['harga_max']) : '-';
    $k['unit_tersedia'] = (int)($k['unit_tersedia'] ?? 0);
    $k['foto_cover']    = $k['foto_cover'] ?: null;
}

echo json_encode([
    'data'        => $kosts,
    'total'       => $total,
    'page'        => $page,
    'total_pages' => ceil($total / $limit),
], JSON_UNESCAPED_UNICODE);
