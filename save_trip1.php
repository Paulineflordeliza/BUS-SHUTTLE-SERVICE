<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'employee') {
    echo json_encode(['success'=>false, 'error'=>'Unauthorized']);
    exit();
}

$raw = file_get_contents('php://input');
$input = json_decode($raw, true);

if (!$input) {
    echo json_encode(['success'=>false, 'error'=>'Invalid JSON', 'raw'=>$raw]);
    exit();
}

$name = trim($input['name'] ?? '');
$plate = trim($input['plate'] ?? '');
$vehicle_type = trim($input['vehicle_type'] ?? '');
$route = trim($input['route'] ?? '');
$status = trim($input['status'] ?? '');
$count = isset($input['count']) ? intval($input['count']) : 0;
$scanned_at = trim($input['scanned_at'] ?? '');

if (!$name || !$plate || !$vehicle_type || !$route || !$status || !$scanned_at) {
    echo json_encode(['success'=>false, 'error'=>'Missing required fields', 'input'=>$input]);
    exit();
}

$conn = new mysqli("localhost", "u963598864_importantdata", "u963598864_Importantdata", "u963598864_importantdata");
if ($conn->connect_error) {
    echo json_encode(['success'=>false, 'error'=>$conn->connect_error]);
    exit();
}


$stmtCheck = $conn->prepare("SELECT id FROM trip_data WHERE plate=? AND scanned_at=?");
$stmtCheck->bind_param("ss", $plate, $scanned_at);
$stmtCheck->execute();
$stmtCheck->store_result();
if ($stmtCheck->num_rows > 0) {
    echo json_encode(['success'=>false, 'error'=>'Duplicate entry detected']);
    $stmtCheck->close();
    $conn->close();
    exit();
}
$stmtCheck->close();


$stmt = $conn->prepare("INSERT INTO trip_data (name, plate, vehicle_type, route, status, count, scanned_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("sssssis", $name, $plate, $vehicle_type, $route, $status, $count, $scanned_at);

if ($stmt->execute()) {
    echo json_encode(['success'=>true]);
} else {
    echo json_encode(['success'=>false, 'error'=>$stmt->error]);
}

$stmt->close();
$conn->close();
?>
