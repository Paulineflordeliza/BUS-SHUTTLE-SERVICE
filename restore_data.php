<?php
header('Content-Type: application/json');
require 'db_connection.php';


$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['backup_id'])) {
    echo json_encode(['success' => false, 'message' => 'No backup ID provided.']);
    exit;
}

$backup_id = intval($input['backup_id']);


$sql = "SELECT * FROM vehicle_backup WHERE backup_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $backup_id);
$stmt->execute();
$result = $stmt->get_result();
$backup = $result->fetch_assoc();

if (!$backup) {
    echo json_encode(['success' => false, 'message' => 'Backup not found.']);
    exit;
}


$insertSql = "INSERT INTO vehicles (trip_id, name, plate, vehicle_type, route, status, `count`, scanned_at) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
$insertStmt = $conn->prepare($insertSql);
$insertStmt->bind_param(
    "issssssi",  
    $backup['trip_id'],
    $backup['name'],
    $backup['plate'],
    $backup['vehicle_type'],
    $backup['route'],
    $backup['status'],
    $backup['count'],
    $backup['scanned_at']
);

if (!$insertStmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Failed to restore vehicle data. Error: ' . $insertStmt->error]);
    exit;
}


$deleteSql = "DELETE FROM vehicle_backup WHERE backup_id = ?";
$deleteStmt = $conn->prepare($deleteSql);
$deleteStmt->bind_param("i", $backup_id);
$deleteStmt->execute();

echo json_encode(['success' => true]);

$stmt->close();
$insertStmt->close();
$conn->close();
?>
