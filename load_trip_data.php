<?php
$conn = new mysqli("localhost", "u963598864_importantdata", "u963598864_Importantdata", "u963598864_importantdata");
if ($conn->connect_error) {
    http_response_code(500);
    exit(json_encode([]));
}


$result = $conn->query("SELECT id, name, plate, vehicle_type AS type, route, status, count, scanned_at FROM trip_data ORDER BY id DESC");

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode($data);
$conn->close();
?>
