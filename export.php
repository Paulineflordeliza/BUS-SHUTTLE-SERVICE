<?php 
 
ini_set('display_errors', 1); 
ini_set('display_startup_errors', 1); 
error_reporting(E_ALL); 


$conn = new mysqli("localhost", "u963598864_importantdata", "u963598864_Importantdata", "u963598864_importantdata");
if ($conn->connect_error) { 
    die("Connection failed: " . $conn->connect_error); 
} 


$type = $_GET['type'] ?? 'daily'; 
$filename = "vehicle_export_{$type}_" . date("Y-m-d") . ".xls"; 
header("Content-Type: application/vnd.ms-excel"); 
header("Content-Disposition: attachment; filename=\"$filename\""); 


echo "ID\tName\tPlate\tVehicle Type\tRoute\tStatus\tCount\tScanned At\n"; 


$sql = "SELECT id, name, plate, vehicle_type, route, status, count, scanned_at FROM trip_data"; 
$result = $conn->query($sql); 


if ($result && $result->num_rows > 0) { 
    while ($row = $result->fetch_assoc()) { 
        echo $row['id'] . "\t" . 
             $row['name'] . "\t" . 
             $row['plate'] . "\t" . 
             $row['vehicle_type'] . "\t" . 
             $row['route'] . "\t" . 
             $row['status'] . "\t" . 
             $row['count'] . "\t" . 
             $row['scanned_at'] . "\n"; 
    } 
} else { 
    echo "No data available\n"; 
} 

$conn->close(); 
?>
