
<?php
$conn = new mysqli("localhost", "u963598864_importantdata", "u963598864_Importantdata", "u963598864_importantdata");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$search = isset($_GET['q']) ? $_GET['q'] : '';
$search = $conn->real_escape_string($search);


$sql = "SELECT * FROM vehicle_count WHERE
        vehicle_type LIKE '%$search%' OR
        total_count LIKE '%$search%'";

$result = $conn->query($sql);

echo "<table border='1'>
        <tr>
            <th>ID</th>
            <th>Vehicle Type</th>
            <th>Total Count</th>
        </tr>";

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()){
        echo "<tr>
                <td>{$row['id']}</td>
                <td>{$row['vehicle_type']}</td>
                <td>{$row['total_count']}</td>
              </tr>";
    }
} else {
    echo "<tr><td colspan='3'>No results found</td></tr>";
}

$conn->close();
?>
