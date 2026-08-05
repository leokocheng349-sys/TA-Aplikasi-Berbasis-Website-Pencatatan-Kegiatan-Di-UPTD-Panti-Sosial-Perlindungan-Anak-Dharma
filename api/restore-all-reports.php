<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$stmt = $conn->prepare("UPDATE laporan_kegiatan SET deleted_at = NULL WHERE deleted_at IS NOT NULL");
$result = $stmt->execute();

echo json_encode(['success' => $result]);
?>