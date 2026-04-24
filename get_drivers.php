<?php
header('Content-Type: application/json');

// --- Database connection ---
$host = "localhost";
$db   = "u963598864_importantdata";
$user = "u963598864_importantdata";
$pass = "u963598864_Importantdata";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Database connection failed"]);
    exit;
}

// --- Optional search by driver name ---
$search = isset($_GET['driver_name']) ? $conn->real_escape_string($_GET['driver_name']) : "";

// --- Build query ---
$sql = "SELECT driver_name, plate_number, latitude, longitude, destination, last_update 
        FROM driver_locations";

if ($search !== "") {
    $sql .= " WHERE driver_name LIKE '%$search%'";
}

// --- Execute query ---
$result = $conn->query($sql);

if (!$result) {
    http_response_code(500);
    echo json_encode(["error" => "Query failed: " . $conn->error]);
    exit;
}

// --- Collect results ---
$drivers = [];

while ($row = $result->fetch_assoc()) {
    $drivers[] = $row;
}

// --- Return JSON ---
echo json_encode($drivers);

// --- Close connection ---
$conn->close();
?>