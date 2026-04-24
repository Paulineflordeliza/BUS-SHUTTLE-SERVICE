<?php

$conn = new mysqli("localhost", "u963598864_importantdata", "u963598864_Importantdata", "u963598864_importantdata");

if ($conn->connect_error) {
    echo json_encode(["error" => "DB Connection Failed"]);
    exit;
}

$sql = "SELECT id, name, plate, vehicle_type, route, status, count, scanned_at
        FROM vehicle_count
        WHERE status = 'Checking'";
$result = $conn->query($sql);

$data = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
}

header('Content-Type: application/json');
echo json_encode($data);
$conn->close();
?>
