<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'driver') {
    header("Location: index.php");
    exit();
}
$profileName = trim($_SESSION['username']); 

ini_set('display_errors', 1);
error_reporting(E_ALL);


date_default_timezone_set('Asia/Manila');


$excelDate = date("Y-m-d");


header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"My_Trips_{$excelDate}.xls\"");
header("Pragma: no-cache");
header("Expires: 0");


$conn = new mysqli(
    "localhost",
    
 "u963598864_importantdata",
        "u963598864_Importantdata",
        "u963598864_importantdata"

);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}


$routes = [
    "PalaPala","Imus","Walter","Kadiwa","Bayan","Parklane","GMA","Paliparan",
    "Silang Church","Silang Premiere","Langkaan","Monterey","Sunnybrook","Malabon",
    "Tejero","Amadeo","Javalera","Tagaytay","Trece","Hugo Perez","Indang","Naic",
    "Cabuco","Paradahan","Manggahan","Biclatan"
];


$day = date("j");
$monthStart = date("Y-m-01");
$monthEnd = date("Y-m-t");
if ($day <= 15) {
    $cutoffStart = $monthStart;
    $cutoffEnd = date("Y-m-15");
} else {
    $cutoffStart = date("Y-m-16");
    $cutoffEnd = $monthEnd;
}


function fetchData($conn, $routes, $startDate, $endDate, $driverName) {
    $sql = "
        SELECT name, plate, vehicle_type, route, SUM(
            CASE 
                WHEN LOWER(vehicle_type) = 'van' THEN 1
                WHEN LOWER(vehicle_type) = 'bus' THEN 2
                ELSE 0
            END
        ) AS trip_count
        FROM trip_data
        WHERE DATE(scanned_at) BETWEEN ? AND ?
          AND LOWER(TRIM(name)) = LOWER(?)
        GROUP BY name, plate, vehicle_type, route
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $startDate, $endDate, $driverName);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = [];

    
    $routeMap = [];
    foreach ($routes as $r) {
        $routeMap[strtolower($r)] = $r;
    }

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $driverKey = "{$row['name']} ({$row['plate']})";
            if (!isset($data[$driverKey])) {
                $data[$driverKey] = array_fill_keys($routes, 0);
                $data[$driverKey]['name'] = $row['name'];
                $data[$driverKey]['plate'] = $row['plate'];
                $data[$driverKey]['vehicle_type'] = $row['vehicle_type'];
                $data[$driverKey]['TOTAL'] = 0;
            }

            $routeKey = strtolower(trim($row['route']));
            if (isset($routeMap[$routeKey])) {
                $realRoute = $routeMap[$routeKey];
                $data[$driverKey][$realRoute] += $row['trip_count'];
            }
            $data[$driverKey]['TOTAL'] += $row['trip_count'];
        }
    }
    $stmt->close();
    return $data;
}


function renderTable($title, $routes, $data) {
    $bgColor = (stripos($title, "CUT OFF") !== false) ? "#FFD966" : "#1F4E78";
    $textColor = (stripos($title, "CUT OFF") !== false) ? "#000" : "#fff";

    echo "<tr style='background-color:$bgColor; font-weight:bold; color:$textColor; text-align:center;'>
            <td colspan='" . (count($routes)+4) . "'>$title</td>
          </tr>";

    echo "<tr style='background-color:#F2F2F2; font-weight:bold; text-align:center;'>
            <td>DRIVER NAME</td><td>PLATE NUMBER</td><td>VEHICLE TYPE</td>";
    foreach ($routes as $r) echo "<td>$r</td>";
    echo "<td>TOTAL</td></tr>";

    $grandTotal = array_fill_keys($routes, 0);
    $grandTotal['TOTAL'] = 0;

    if (!empty($data)) {
        foreach ($data as $row) {
            echo "<tr>
                    <td>{$row['name']}</td>
                    <td>{$row['plate']}</td>
                    <td>{$row['vehicle_type']}</td>";
            foreach ($routes as $r) {
                $value = $row[$r] ?? 0;
                echo "<td style='text-align:center;'>$value</td>";
                $grandTotal[$r] += $value;
            }
            echo "<td style='text-align:center;'>{$row['TOTAL']}</td></tr>";
            $grandTotal['TOTAL'] += $row['TOTAL'];
        }

        echo "<tr style='font-weight:bold; background:#f2f2f2; text-align:center;'>
                <td colspan='3'>GRAND TOTAL</td>";
        foreach ($routes as $r) echo "<td>{$grandTotal[$r]}</td>";
        echo "<td>{$grandTotal['TOTAL']}</td></tr>";
    } else {
        echo "<tr><td colspan='" . (count($routes)+4) . "' style='text-align:center;'>No trips recorded</td></tr>";
    }
}


echo "<table border='1' cellspacing='0' cellpadding='5' style='border-collapse:collapse; font-family:Calibri; font-size:11pt;'>";

$period = new DatePeriod(
    new DateTime($cutoffStart),
    new DateInterval('P1D'),
    (new DateTime($cutoffEnd))->modify('+1 day')
);
foreach ($period as $date) {
    $dateStr = $date->format("Y-m-d");
    $dailyData = fetchData($conn, $routes, $dateStr, $dateStr, $profileName);
    renderTable("DAILY ROUTE - " . strtoupper(date("F j, Y", strtotime($dateStr))), $routes, $dailyData);
    echo "<tr><td colspan='" . (count($routes)+4) . "' style='height:15px;'></td></tr>";
}

$cutoffData = fetchData($conn, $routes, $cutoffStart, $cutoffEnd, $profileName);
renderTable(strtoupper(date("F j", strtotime($cutoffStart))) . " TO " . strtoupper(date("F j, Y", strtotime($cutoffEnd))) . " CUT OFF", $routes, $cutoffData);

echo "</table>";

$conn->close();
?>
