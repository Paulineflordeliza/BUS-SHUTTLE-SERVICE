<?php
header('Content-Type: application/json');

date_default_timezone_set('Asia/Manila');

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success'=>false, 'error'=>'No data received']);
    exit;
}

$name   = $data['name'] ?? '';
$plate  = $data['plate'] ?? '';
$type   = $data['vehicle_type'] ?? '';
$route  = $data['route'] ?? '';
$status = $data['status'] ?? '';
$count  = isset($data['count']) ? intval($data['count']) : 1;

// Default predictive fields
$is_holiday = $data['is_holiday'] ?? ((date('w') == 0) ? 1 : 0); // Sunday = holiday
$vehicles_available = $data['vehicles_available'] ?? ($type && strtolower($type) === 'bus' ? 2 : 1);
$drivers_available  = $data['drivers_available'] ?? 1;
$weather            = $data['weather'] ?? 'good';

if (!$name || !$plate) {
    echo json_encode(['success'=>false,'error'=>'Missing required fields']);
    exit;
}

if (!$count) {
    $count = strtolower($type) === 'bus' ? 2 : 1;
}

$conn = new mysqli("localhost", "u963598864_importantdata", "u963598864_Importantdata", "u963598864_importantdata");
if ($conn->connect_error) {
    echo json_encode(['success'=>false,'error'=>'DB connection failed']);
    exit;
}

$table = strcasecmp($status, 'Checking') === 0 ? 'vehicle_count' : 'trip_data';

$scanned_at = date("Y-m-d H:i:s"); // 24h format

$stmt = $conn->prepare("
    INSERT INTO $table 
    (name, plate, vehicle_type, route, status, count, scanned_at, is_holiday, vehicles_available, drivers_available, weather)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");
$stmt->bind_param(
    "sssssiiiiis",
    $name, $plate, $type, $route, $status, $count, $scanned_at,
    $is_holiday, $vehicles_available, $drivers_available, $weather
);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'message' => "Inserted into $table successfully",
        'scanned_at' => $scanned_at
    ]);
} else {
    echo json_encode(['success'=>false,'error'=>$stmt->error]);
}

$stmt->close();
$conn->close();
?>