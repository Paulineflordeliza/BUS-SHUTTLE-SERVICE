<?php
$conn = new mysqli("localhost", "u963598864_importantdata", "u963598864_Importantdata", "u963598864_importantdata");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$search = isset($_GET['q']) ? $_GET['q'] : '';
$search = $conn->real_escape_string($search);

$sql = "SELECT * FROM trip_data WHERE
        name LIKE '%$search%' OR
        plate LIKE '%$search%' OR
        vehicle_type LIKE '%$search%' OR
        route LIKE '%$search%' OR
        count LIKE '%$search%' OR
        status LIKE '%$search%'";

$result = $conn->query($sql);

echo "<table border='1'>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Plate</th>
            <th>Vehicle Type</th>
            <th>Route</th>
            <th>Status</th>
            <th>Count</th>
            <th>Scanned At</th>
        </tr>";

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()){
        echo "<tr>
                <td>{$row['id']}</td>
                <td>{$row['name']}</td>
                <td>{$row['plate']}</td>
                <td>{$row['vehicle_type']}</td>
                <td>{$row['route']}</td>
                <td>{$row['status']}</td>
                <td>{$row['count']}</td>
                <td>{$row['scanned_at']}</td>
              </tr>";
    }
} else {
    echo "<tr><td colspan='8'>No results found</td></tr>";
}

$conn->close();
?>
