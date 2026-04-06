<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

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

$stmt = $pdo->query("SELECT id_kampus, nama_kampus, singkatan FROM kampus ORDER BY nama_kampus");
echo json_encode(['data' => $stmt->fetchAll()], JSON_UNESCAPED_UNICODE);
