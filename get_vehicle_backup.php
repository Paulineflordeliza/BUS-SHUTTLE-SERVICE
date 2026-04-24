<?php
header('Content-Type: application/json');
require 'db_connection.php';


$sql = "SELECT * FROM vehicle_backup ORDER BY deleted_at DESC";
$result = $conn->query($sql);

$rows = [];
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}

echo json_encode($rows);
?>
