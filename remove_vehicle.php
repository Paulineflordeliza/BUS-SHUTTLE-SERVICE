<?php
header('Content-Type: application/json');


$conn = new mysqli("localhost", "u963598864_importantdata", "u963598864_Importantdata", "u963598864_importantdata");
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit;
}


$data = json_decode(file_get_contents("php://input"), true);
if (!isset($data['ids']) || !is_array($data['ids']) || empty($data['ids'])) {
    echo json_encode(["success" => false, "message" => "No IDs provided"]);
    exit;
}

$ids = array_map('intval', $data['ids']); 
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$types = str_repeat('i', count($ids)); 


$stmt = $conn->prepare("DELETE FROM vehicle_backup WHERE backup_id IN ($placeholders)");
$stmt->bind_param($types, ...$ids);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => count($ids) . " record(s) removed from backup"]);
} else {
    echo json_encode(["success" => false, "message" => "Delete failed: " . $conn->error]);
}

$stmt->close();
$conn->close();
