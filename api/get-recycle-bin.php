<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$sql = "
    SELECT 
        lk.id, 
        lk.nama_kegiatan, 
        jk.nama_kegiatan as jenis_kegiatan_nama,
        u.nama_lengkap as instruktur_nama,
        lk.tanggal_kegiatan,
        lk.volume,
        lk.deleted_at
    FROM laporan_kegiatan lk
    LEFT JOIN jenis_kegiatan jk ON lk.jenis_kegiatan_id = jk.id
    LEFT JOIN users u ON lk.user_id = u.id
    WHERE lk.deleted_at IS NOT NULL
    ORDER BY lk.deleted_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->execute();
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['success' => true, 'data' => $data]);
?>