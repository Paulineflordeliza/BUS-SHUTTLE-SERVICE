<?php
header('Content-Type: application/json');


$host = "localhost";
$user = "u963598864_importantdata";
$pass = "u963598864_Importantdata";
$db   = "u963598864_importantdata";  

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    echo json_encode([]);
    exit;
}


$sql = "SELECT id, name, plate, type AS vehicle_type, route, status, count, scanned_at 
        FROM vehicle_count 
        ORDER BY id DESC";
$result = $conn->query($sql);

$vehicles = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $vehicles[] = $row;
    }
}

echo json_encode($vehicles);
$conn->close();
?>
