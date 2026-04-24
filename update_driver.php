<?php
session_start();
header('Content-Type: application/json');

// --------------------------
// Authentication: Only drivers
// --------------------------
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'driver') {
    http_response_code(403);
    echo json_encode(['error'=>'Unauthorized']);
    exit;
}

// --------------------------
// Decode JSON input
// --------------------------
$data = json_decode(file_get_contents('php://input'), true);

// Validate input
if (!isset($data['lat'], $data['lon'], $data['destination'])) {
    http_response_code(400);
    echo json_encode(['error'=>'Invalid data']);
    exit;
}

$driverName = $_SESSION['username'];
$plateNumber = $_SESSION['plateNumber'] ?? '';

$lat = floatval($data['lat']);
$lon = floatval($data['lon']);
$destination = trim($data['destination']);

// --------------------------
// Validate coordinates
// --------------------------
if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
    http_response_code(400);
    echo json_encode(['error'=>'Invalid latitude/longitude']);
    exit;
}

// --------------------------
// Database connection
// --------------------------
$conn = new mysqli(
    "localhost",
    "u963598864_importantdata",
    "u963598864_Importantdata",
    "u963598864_importantdata"
);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error'=>'Database connection failed']);
    exit;
}

// --------------------------
// Optional: check speed / impossible movement
// --------------------------
$stmt = $conn->prepare("SELECT latitude, longitude, last_update FROM driver_locations WHERE plate_number=? LIMIT 1");
$stmt->bind_param("s", $plateNumber);
$stmt->execute();
$result = $stmt->get_result();

if($row = $result->fetch_assoc()) {

    $prevLat = floatval($row['latitude']);
    $prevLon = floatval($row['longitude']);
    $prevTime = strtotime($row['last_update']);

    $currTime = time();

    $distance = haversineDistance($prevLat, $prevLon, $lat, $lon);
    $timeDiff = max($currTime - $prevTime, 1);

    $speed = ($distance / ($timeDiff/3600));

    if ($speed > 150) {
        http_response_code(400);
        echo json_encode(['error'=>'Unrealistic movement detected']);
        exit;
    }
}

$stmt->close();

// --------------------------
// Insert or update driver location
// --------------------------
$stmt = $conn->prepare("
INSERT INTO driver_locations 
(plate_number, driver_name, latitude, longitude, destination, last_update)
VALUES (?, ?, ?, ?, ?, NOW())
ON DUPLICATE KEY UPDATE
driver_name=?,
latitude=?,
longitude=?,
destination=?,
last_update=NOW()
");

$stmt->bind_param(
"ssddssdds",
$plateNumber,
$driverName,
$lat,
$lon,
$destination,
$driverName,
$lat,
$lon,
$destination
);

if($stmt->execute()){
    echo json_encode(['status'=>'ok']);
} else {
    http_response_code(500);
    echo json_encode(['error'=>'Failed to update driver location']);
}

$stmt->close();
$conn->close();


// --------------------------
// Helper: Haversine formula
// --------------------------
function haversineDistance($lat1, $lon1, $lat2, $lon2) {

    $earthRadius = 6371;

    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat/2)*sin($dLat/2) +
         cos(deg2rad($lat1))*cos(deg2rad($lat2)) *
         sin($dLon/2)*sin($dLon/2);

    $c = 2 * atan2(sqrt($a), sqrt(1-$a));

    return $earthRadius * $c;
}
?>