<?php
session_start();


if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'subadmin') {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];


$host = 'localhost';      
$db   = 'u963598864_importantdata';     
$user = 'u963598864_Importantdata';           
$pass = 'u963598864_importantdata';              

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


$sql = "SELECT id, driver_name, plate_number, vehicle_type, route, status, count, scanned_at 
        FROM trip_data 
        ORDER BY scanned_at DESC";
$result = $conn->query($sql);

$trips = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()){
        $trips[] = $row;
    }
}

$conn->close();
?>
