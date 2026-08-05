<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// Cek login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');

// Validasi input
if (!is_numeric($bulan) || $bulan < 1 || $bulan > 12) {
    $bulan = date('m');
}
if (!is_numeric($tahun) || $tahun < 2000 || $tahun > 2100) {
    $tahun = date('Y');
}

// Query untuk mengambil data chart berdasarkan bulan dan tahun
$stmt = $conn->prepare("
    SELECT jk.nama_kegiatan, COUNT(lk.id) as total 
    FROM laporan_kegiatan lk
    LEFT JOIN jenis_kegiatan jk ON lk.jenis_kegiatan_id = jk.id
    WHERE jk.id IS NOT NULL
    AND MONTH(lk.tanggal_kegiatan) = :bulan
    AND YEAR(lk.tanggal_kegiatan) = :tahun
    GROUP BY jk.id
    ORDER BY total DESC
    LIMIT 5
");
$stmt->execute([
    'bulan' => $bulan,
    'tahun' => $tahun
]);
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);

$labels = [];
$data = [];
foreach ($result as $row) {
    $labels[] = $row['nama_kegiatan'];
    $data[] = (int)$row['total'];
}

echo json_encode([
    'success' => true,
    'labels' => $labels,
    'data' => $data,
    'total' => array_sum($data)
]);
?>