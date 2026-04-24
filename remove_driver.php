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
// Use plate number from session
// --------------------------
$plateNumber = $_SESSION['plateNumber'] ?? '';

if (empty($plateNumber)) {
    http_response_code(400);
    echo json_encode(['error'=>'Plate number missing']);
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
// Delete driver location
// --------------------------
$stmt = $conn->prepare("DELETE FROM driver_locations WHERE plate_number=?");
$stmt->bind_param("s", $plateNumber);

if($stmt->execute()) {
    echo json_encode(['status'=>'removed']);
} else {
    http_response_code(500);
    echo json_encode(['error'=>'Failed to remove driver location']);
}

$stmt->close();
$conn->close();
?>