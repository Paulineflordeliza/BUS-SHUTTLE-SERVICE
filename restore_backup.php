<?php
header("Content-Type: application/json");

$conn = new mysqli("localhost", "u963598864_importantdata", "u963598864_Importantdata", "u963598864_importantdata"); 
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "DB connection failed"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$ids = $data["backup_ids"] ?? [];

if (empty($ids)) {
    echo json_encode(["success" => false, "message" => "No backup IDs provided"]);
    exit;
}

$idList = implode(",", array_map("intval", $ids));


$sql = "SELECT * FROM trip_backup WHERE backup_id IN ($idList)";
$res = $conn->query($sql);

if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        
        $stmt = $conn->prepare("
            INSERT INTO trip_data (trip_id, name, plate, vehicle_type, route, status, count, deleted_at, scanned_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $count = intval($row['count']);
        $deleted_at = $row['deleted_at'] ?: null;
        $scanned_at = $row['scanned_at'] ?: null;

        $stmt->bind_param(
            "ssssssiss",
            $row['trip_id'],
            $row['name'],
            $row['plate'],
            $row['vehicle_type'],
            $row['route'],
            $row['status'],
            $count,
            $deleted_at,
            $scanned_at
        );

        if (!$stmt->execute()) {
            echo json_encode([
                "success" => false,
                "message" => "Insert failed for backup_id {$row['backup_id']}: " . $stmt->error
            ]);
            $stmt->close();
            $conn->close();
            exit;
        }
        $stmt->close();
    }

   
    $conn->query("DELETE FROM trip_backup WHERE backup_id IN ($idList)");

    echo json_encode(["success" => true, "message" => "Trip(s) restored successfully"]);
} else {
    echo json_encode(["success" => false, "message" => "No backup rows found"]);
}

$conn->close();
?>
