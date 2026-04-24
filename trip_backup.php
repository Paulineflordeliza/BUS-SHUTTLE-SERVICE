<?php
header('Content-Type: application/json');
require 'db_connection.php';

$result = $conn->query("SELECT * FROM trip_backup ORDER BY deleted_at DESC");
$rows = $result->fetch_all(MYSQLI_ASSOC);

echo json_encode($rows);
?>
