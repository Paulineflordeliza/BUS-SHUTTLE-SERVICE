<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);


header('Content-Type: application/json');

$servername = "localhost";
$username   = "u963598864_importantdata";
$password   = "u963598864_Importantdata";
$dbname     = "u963598864_importantdata";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode([
        "success" => false,
        "message" => "Connection failed: " . $conn->connect_error
    ]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
   
    $input = json_decode(file_get_contents("php://input"), true);
    $backupIds = isset($input['backup_ids']) ? $input['backup_ids'] : [];

    if (empty($backupIds)) {
        echo json_encode([
            "success" => false,
            "message" => "No backup IDs provided"
        ]);
        exit;
    }

    
    $ids = implode(",", array_map('intval', $backupIds));

    
    $sql = "SELECT trip_id, name, plate, vehicle_type, route, status, count, scanned_at 
            FROM vehicle_backup 
            WHERE backup_id IN ($ids)";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $stmt = $conn->prepare(
                "INSERT INTO vehicle_count (id, name, plate, vehicle_type, route, status, count, scanned_at) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param(
                "isssssis",
                $row['trip_id'],   
                $row['name'],
                $row['plate'],
                $row['vehicle_type'],
                $row['route'],
                $row['status'],
                $row['count'],
                $row['scanned_at']
            );

            if (!$stmt->execute()) {
                echo json_encode([
                    "success" => false,
                    "message" => "Insert failed: " . $stmt->error
                ]);
                $stmt->close();
                $conn->close();
                exit;
            }
            $stmt->close();
        }

        
        $conn->query("DELETE FROM vehicle_backup WHERE backup_id IN ($ids)");

        echo json_encode([
            "success" => true,
            "message" => "Backup restored successfully"
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "No backup data found"
        ]);
    }
}

$conn->close();
?>
