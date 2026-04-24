<?php
header('Content-Type: application/json');

// ---------------- DB CONNECTION ----------------
$conn = new mysqli(
    'localhost',
    'u963598864_importantdata',
    'u963598864_Importantdata',
    'u963598864_importantdata'
);

if ($conn->connect_error) {
    echo json_encode(['success'=>false,'message'=>'DB connection failed: '.$conn->connect_error]);
    exit();
}

// ---------------- GET POST DATA ----------------
$full_name    = $_POST['full_name'] ?? '';
$plate_number = $_POST['plate_number'] ?? '';
$vehicle_type = $_POST['vehicle_type'] ?? '';
$route        = $_POST['route'] ?? '';
$status       = $_POST['status'] ?? '';

// ---------------- VALIDATION ----------------
if (!$full_name || !$plate_number || !$vehicle_type || !$route || !$status) {
    echo json_encode(['success'=>false,'message'=>'Missing fields']);
    exit();
}

// ---------------- INSERT ----------------
$stmt = $conn->prepare("
    INSERT INTO QRinformation (full_name, plate_number, vehicle_type, route, status)
    VALUES (?, ?, ?, ?, ?)
");
$stmt->bind_param("sssss", $full_name, $plate_number, $vehicle_type, $route, $status);

if($stmt->execute()){
    echo json_encode(['success'=>true]);
} else {
    echo json_encode(['success'=>false,'message'=>$stmt->error]);
}

$stmt->close();
$conn->close();