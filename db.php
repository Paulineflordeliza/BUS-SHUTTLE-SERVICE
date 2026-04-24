<?php
header('Content-Type: application/json');
require 'db_connection.php'; 


$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['ids']) || !is_array($data['ids'])) {
    echo json_encode(['success' => false, 'message' => 'No IDs received']);
    exit;
}

$ids = implode(",", array_map('intval', $data['ids']));


$backupSql = "
    INSERT INTO trip_backup (trip_id, name, plate, vehicle_type, route, status, count, scanned_at)
    SELECT id, name, plate, vehicle_type, route, status, count, scanned_at
    FROM trip_data
    WHERE id IN ($ids)
";

if ($conn->query($backupSql)) {
    
    $deleteSql = "DELETE FROM trip_data WHERE id IN ($ids)";
    if ($conn->query($deleteSql)) {
        echo json_encode(['success' => true, 'message' => 'Trips deleted and backed up successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Backup saved, but failed to delete: ' . $conn->error]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to backup before delete: ' . $conn->error]);
}

$conn->close();
?>
