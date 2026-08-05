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

$stmt = $conn->prepare("UPDATE laporan_kegiatan SET deleted_at = NOW() WHERE id = :id");
$result = $stmt->execute(['id' => $id]);

echo json_encode(['success' => $result]);
?>