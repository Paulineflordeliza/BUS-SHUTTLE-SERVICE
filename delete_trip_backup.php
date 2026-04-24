<?php
header('Content-Type: application/json');
require 'db_connection.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['backup_ids']) || !is_array($data['backup_ids']) || count($data['backup_ids']) === 0) {
    echo json_encode(['success'=>false,'message'=>'No IDs provided']);
    exit;
}


$backup_ids = array_map('intval', $data['backup_ids']);
$placeholders = implode(',', array_fill(0, count($backup_ids), '?'));
$types = str_repeat('i', count($backup_ids));


$stmt = $conn->prepare("DELETE FROM trip_backup WHERE backup_id IN ($placeholders)");
if (!$stmt) {
    echo json_encode(['success'=>false, 'message'=>'Prepare failed: '.$conn->error]);
    exit;
}


$stmt->bind_param($types, ...$backup_ids);


if ($stmt->execute()) {
    echo json_encode(['success'=>true, 'message'=>'Deleted successfully']);
} else {
    echo json_encode(['success'=>false, 'message'=>'Delete failed: '.$stmt->error]);
}


$stmt->close();
$conn->close();
?>
