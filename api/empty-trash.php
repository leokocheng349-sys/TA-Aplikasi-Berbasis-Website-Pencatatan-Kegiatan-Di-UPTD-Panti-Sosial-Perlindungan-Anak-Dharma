<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Ambil semua dokumentasi
$stmt = $conn->prepare("SELECT dokumentasi_path FROM laporan_kegiatan WHERE deleted_at IS NOT NULL");
$stmt->execute();
$allLaporan = $stmt->fetchAll();

foreach ($allLaporan as $laporan) {
    if (!empty($laporan['dokumentasi_path'])) {
        $files = json_decode($laporan['dokumentasi_path'], true);
        if (is_array($files)) {
            foreach ($files as $file) {
                $filePath = '../uploads/' . $file;
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
            }
        }
    }
}

$stmt = $conn->prepare("DELETE FROM laporan_kegiatan WHERE deleted_at IS NOT NULL");
$result = $stmt->execute();

echo json_encode(['success' => $result]);
?>