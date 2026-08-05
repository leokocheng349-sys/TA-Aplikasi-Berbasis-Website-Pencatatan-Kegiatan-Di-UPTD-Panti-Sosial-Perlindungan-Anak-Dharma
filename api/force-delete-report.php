<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$id = $_GET['id'] ?? 0;

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
    exit();
}

// Ambil dokumentasi untuk dihapus
$stmt = $conn->prepare("SELECT dokumentasi_path FROM laporan_kegiatan WHERE id = :id");
$stmt->execute(['id' => $id]);
$laporan = $stmt->fetch();

if ($laporan && !empty($laporan['dokumentasi_path'])) {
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

$stmt = $conn->prepare("DELETE FROM laporan_kegiatan WHERE id = :id");
$result = $stmt->execute(['id' => $id]);

echo json_encode(['success' => $result]);
?>