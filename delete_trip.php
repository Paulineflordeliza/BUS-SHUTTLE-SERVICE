<?php
header('Content-Type: application/json');
require 'db_connection.php'; 

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['ids']) || !is_array($data['ids']) || empty($data['ids'])) {
    echo json_encode(['success' => false, 'message' => 'No IDs received']);
    exit;
}

$ids = implode(",", array_map('intval', $data['ids']));


$backupSql = "
    INSERT INTO trip_backup (
        trip_id, name, plate, vehicle_type, route, status, count, scanned_at, deleted_at, factory1_count, factory2_count
    )
    SELECT 
        id, name, plate, vehicle_type, route, status, count, scanned_at, NOW(), factory1_count, factory2_count
    FROM trip_data
    WHERE id IN ($ids)
";

if (!$conn->query($backupSql)) {
    echo json_encode(['success' => false, 'message' => 'Failed to backup trips: ' . $conn->error]);
    exit;
}

$deleteSql = "DELETE FROM trip_data WHERE id IN ($ids)";
if ($conn->query($deleteSql)) {
    echo json_encode(['success' => true, 'message' => 'Trips deleted and backed up successfully.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to delete trips: ' . $conn->error]);
}

$conn->close();
?>
