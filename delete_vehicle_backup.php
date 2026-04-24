<?php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);


$conn = new mysqli("localhost", "u963598864_importantdata", "u963598864_Importantdata",  "u963598864_importantdata");
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit;
}


$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['backup_ids']) || !is_array($data['backup_ids']) || empty($data['backup_ids'])) {
    echo json_encode(["success" => false, "message" => "No backup IDs provided"]);
    exit;
}

$ids = array_map('intval', $data['backup_ids']);
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$types = str_repeat('i', count($ids));

$stmt = $conn->prepare("DELETE FROM vehicle_backup WHERE backup_id IN ($placeholders)");
if (!$stmt) {
    echo json_encode(["success" => false, "message" => "Prepare failed: " . $conn->error]);
    exit;
}

$stmt->bind_param($types, ...$ids);

if ($stmt->execute()) {
    $count = $stmt->affected_rows;
    $plural = $count === 1 ? '' : 's';
    echo json_encode(["success" => true, "message" => "$count record$plural removed from backup"]);
} else {
    echo json_encode(["success" => false, "message" => "Delete failed: " . $stmt->error]);
}

$stmt->close();
$conn->close();
exit;
