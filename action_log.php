<?php
session_start();

if (!isset($_SESSION['username'], $_SESSION['role'])) {
    http_response_code(403);
    exit('Unauthorized');
}

if (!isset($_POST['action']) || trim($_POST['action']) === '') {
    http_response_code(400);
    exit('No action provided');
}

$conn = new mysqli(
    "localhost",
    "u963598864_importantdata",
    "u963598864_Importantdata",
    "u963598864_importantdata"
);

if ($conn->connect_error) {
    http_response_code(500);
    exit('DB error');
}

$stmt = $conn->prepare("
    INSERT INTO employee_activity_logs
    (username, role, action, ip_address, timestamp)
    VALUES (?, ?, ?, ?, NOW())
");

$stmt->bind_param(
    "ssss",
    $_SESSION['username'],
    $_SESSION['role'],
    $_POST['action'],
    $_SERVER['REMOTE_ADDR']
);

$stmt->execute();
$stmt->close();
$conn->close();

echo "OK";