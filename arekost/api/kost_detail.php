<?php
ob_start(); // tangkap semua output yang tidak sengaja keluar
error_reporting(0);
ini_set('display_errors', 0);

// Buang semua output sebelumnya, paksa JSON
ob_clean();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$host = 'localhost';
$user = 'root';
$pass = '';           // isi password MySQL jika ada
$db   = 'arekost_db';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (Exception $e) {
    ob_clean();
    echo json_encode(['error' => 'Koneksi gagal: ' . $e->getMessage()]);
    exit;
}

function rupiah($angka) {
    return 'Rp ' . number_format((int)$angka, 0, ',', '.');
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['error' => 'ID tidak valid']);
    exit;
}

try {
    // Data utama kost
    $s = $pdo->prepare("
        SELECT k.id_kost, k.nama_kost, k.jenis_kost, k.deskripsi,
               k.latitude, k.longitude, k.jarak_kampus_terdekat,
               a.jalan, a.desa, a.kecamatan, a.kode_pos,
               kp.nama_kampus AS kampus_terdekat,
               kp.singkatan   AS singkatan_kampus,
               cs.kontak_wa,  cs.nama_cs
        FROM kost k
        JOIN alamat a ON k.id_alamat = a.id_alamat
        LEFT JOIN kampus kp ON k.id_kampus_terdekat = kp.id_kampus
        LEFT JOIN customer_service cs ON k.id_kost = cs.id_kost
        WHERE k.id_kost = ? AND k.status_aktif = 1
        LIMIT 1
    ");
    $s->execute([$id]);
    $kost = $s->fetch();

    if (!$kost) {
        echo json_encode(['error' => 'Kost tidak ditemukan']);
        exit;
    }

    // Kamar
    $s = $pdo->prepare("SELECT * FROM kamar WHERE id_kost = ? ORDER BY harga_kamar ASC");
    $s->execute([$id]);
    $kamar = $s->fetchAll();
    foreach ($kamar as &$km) {
        $km['harga_fmt'] = rupiah($km['harga_kamar']);
        $sf = $pdo->prepare("
            SELECT f.nama_fasilitas, f.icon FROM kamar_fasilitas kf
            JOIN fasilitas f ON kf.id_fas = f.id_fas
            WHERE kf.id_kamar = ?
        ");
        $sf->execute([$km['id_kamar']]);
        $km['fasilitas'] = $sf->fetchAll();
    }

    // Fasilitas umum
    $s = $pdo->prepare("
        SELECT f.nama_fasilitas, f.icon FROM fasilitas_kost fk
        JOIN fasilitas f ON fk.id_fas = f.id_fas
        WHERE fk.id_kost = ? AND f.kategori = 'umum'
    ");
    $s->execute([$id]);
    $fas_umum = $s->fetchAll();

    // Peraturan
    $s = $pdo->prepare("
        SELECT p.isi_peraturan FROM peraturan_kost pk
        JOIN peraturan p ON pk.id_peraturan = p.id_peraturan
        WHERE pk.id_kost = ?
    ");
    $s->execute([$id]);
    $peraturan = $s->fetchAll(PDO::FETCH_COLUMN);

    // Foto
    $s = $pdo->prepare("SELECT url_foto, is_cover FROM foto WHERE id_kost = ? ORDER BY is_cover DESC, urutan ASC");
    $s->execute([$id]);
    $foto = $s->fetchAll();

    $kost['kamar']          = $kamar;
    $kost['fasilitas_umum'] = $fas_umum;
    $kost['peraturan']      = $peraturan;
    $kost['foto']           = $foto;
    $kost['alamat_lengkap'] = trim($kost['jalan'].', '.$kost['desa'].', '.$kost['kecamatan'], ', ');

    ob_clean();
    echo json_encode(['data' => $kost], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    ob_clean();
    echo json_encode(['error' => 'Query error: ' . $e->getMessage()]);
}
exit;
