<?php
header('Content-Type: application/json');
require 'db_connection.php';

$response = ['success' => false, 'message' => 'Unknown error'];

try {
    $data = json_decode(file_get_contents('php://input'), true);

    if (!isset($data['ids']) || !is_array($data['ids'])) {
        throw new Exception("No IDs received");
    }

    $idsArray = array_map('intval', $data['ids']);
    if (empty($idsArray)) {
        throw new Exception("No valid IDs to delete.");
    }

    $ids = implode(",", $idsArray);

    // ✅ Include factory counts and deleted_at timestamp
    $backupSql = "
        INSERT INTO vehicle_backup (
            trip_id, name, plate, vehicle_type, route, status, count, scanned_at, deleted_at, factory1_count, factory2_count
        )
        SELECT 
            id, name, plate, vehicle_type, route, status, count, scanned_at, NOW(), factory1_count, factory2_count
        FROM vehicle_count
        WHERE id IN ($ids)
    ";

    if (!$conn->query($backupSql)) {
        throw new Exception("Backup failed: " . $conn->error);
    }

    // ✅ Delete from main table
    $deleteSql = "DELETE FROM vehicle_count WHERE id IN ($ids)";
    if (!$conn->query($deleteSql)) {
        throw new Exception("Delete failed: " . $conn->error);
    }

    $response = [
        'success' => true,
        'message' => "Deleted and backed up successfully."
    ];

} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
$conn->close();
?>
