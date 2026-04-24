<?php
header('Content-Type: application/json');
require 'db_connection.php';


$data = json_decode(file_get_contents("php://input"), true);


if (!isset($data['backup_ids']) || !is_array($data['backup_ids']) || count($data['backup_ids']) === 0) {
    echo json_encode(['success' => false, 'message' => 'No IDs provided']);
    exit;
}

$ids = $data['backup_ids'];
$placeholders = implode(',', array_fill(0, count($ids), '?'));


$sql = "SELECT * FROM trip_backup WHERE backup_id IN ($placeholders)";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $conn->error]);
    exit;
}


$types = str_repeat('i', count($ids));
$stmt->bind_param($types, ...$ids);
$stmt->execute();
$result = $stmt->get_result();
$rows = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (!$rows) {
    echo json_encode(['success' => false, 'message' => 'No backup data found']);
    exit;
}


$insert = $conn->prepare("
    INSERT INTO trip_data (name, plate, vehicle_type, route, status, count, scanned_at)
    VALUES (?, ?, ?, ?, ?, ?, ?)
");

foreach ($rows as $row) {
    $insert->bind_param(
        "sssssis",
        $row['name'],
        $row['plate'],
        $row['vehicle_type'],
        $row['route'],
        $row['status'],
        $row['count'],
        $row['scanned_at']
    );
    $insert->execute();
}
$insert->close();


$sql = "DELETE FROM trip_backup WHERE backup_id IN ($placeholders)";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$ids);
$stmt->execute();
$stmt->close();

$conn->close();

echo json_encode(['success' => true]);
