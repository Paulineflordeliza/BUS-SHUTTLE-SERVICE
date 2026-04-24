<?php
$conn = new mysqli("localhost", "u963598864_importantdata", "u963598864_Importantdata", "u963598864_importantdata");
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Database connection failed"]);
    exit();
}

$sql = "SELECT id, name, plate, vehicle_type AS type, route, status, count, scanned_at 
        FROM vehicle_count ORDER BY id DESC";


$result = $conn->query($sql);

$vehicles = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $vehicles[] = $row;
    }
}

header("Content-Type: application/json");
echo json_encode($vehicles);

$conn->close();
?>
