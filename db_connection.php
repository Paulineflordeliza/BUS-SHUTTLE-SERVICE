<?php
$host = "localhost";     
$user = "u963598864_importantdata";           
$pass = "u963598864_Importantdata";              
$db   = "u963598864_importantdata";     

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die(json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]));
}
?>
