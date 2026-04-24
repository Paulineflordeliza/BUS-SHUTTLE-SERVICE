<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

date_default_timezone_set('Asia/Manila');

// Database connection
$conn = new mysqli(
    "localhost",
    "u963598864_importantdata",
    "u963598864_Importantdata",
    "u963598864_importantdata"
);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get date from dashboard, default to today
$date = isset($_GET['date']) ? $_GET['date'] : date("Y-m-d");
$excelDate = $date;
$todayDisplay = date("F d, Y", strtotime($date));

// Excel headers
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"DailyMonitoring_{$excelDate}.xls\"");
header("Pragma: no-cache");
header("Expires: 0");

// Define regular routes
$regularRoutes = ["PALAPALA", "MALABON", "AMADEO", "JAVALERA", "TRECE", "MANGGAHAN"];
$regularRoutesList = "'" . implode("','", array_map('strtoupper', $regularRoutes)) . "'";

// Query to sum regular and special trips per driver
$query = "
    SELECT 
        name,
        plate,
        SUM(CASE WHEN UPPER(TRIM(route)) IN ($regularRoutesList) THEN count ELSE 0 END) AS regular_trips,
        SUM(CASE WHEN UPPER(TRIM(route)) NOT IN ($regularRoutesList) THEN count ELSE 0 END) AS special_trips
    FROM trip_data
    WHERE DATE(scanned_at) = '$date'
    GROUP BY name, plate
    ORDER BY name, plate
";

$result = $conn->query($query);

// Start table
echo "<table border='1' cellpadding='5' cellspacing='0'>";

// Header rows
echo "<tr>
        <td colspan='2'><b>DATE: $todayDisplay</b></td>
        <td colspan='5' align='center' style='font-weight:bold;border:1px solid black;'>DAILY MONITORING TRIPS</td>
      </tr>";
echo "<tr>
        <td></td>
        <td></td>
        <td colspan='5' align='center' style='font-weight:bold;border:1px solid black;'>TOTAL NUMBER OF TRIPS</td>
      </tr>";
echo "<tr style='font-weight:bold; text-align:center;'>
        <th style='border:1px solid black;'>NAME</th>
        <th style='border:1px solid black;'>PLATE NUMBER</th>
        <th style='border:1px solid black;'>Regular Trips</th>
        <th style='border:1px solid black;'>Regular Routes</th>
        <th style='border:1px solid black;'>Special Trips</th>
        <th style='border:1px solid black;'>Special Routes</th>
        <th style='border:1px solid black;'>Total Trips</th>
      </tr>";

// Initialize totals
$grandTotalRegular = 0;
$grandTotalSpecial = 0;
$grandTotalAll = 0;

// Fill data
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $regularCount = $row['regular_trips'];
        $specialCount = $row['special_trips'];
        $rowTotal = $regularCount + $specialCount;

        $grandTotalRegular += $regularCount;
        $grandTotalSpecial += $specialCount;
        $grandTotalAll += $rowTotal;

        echo "<tr>
                <td style='border:1px solid black;'>{$row['name']}</td>
                <td style='border:1px solid black;'>{$row['plate']}</td>
                <td style='border:1px solid black; text-align:center;'>$regularCount</td>
                <td style='border:1px solid black;'>Regular Routes</td>
                <td style='border:1px solid black; text-align:center;'>$specialCount</td>
                <td style='border:1px solid black;'>Special Routes</td>
                <td style='border:1px solid black; text-align:center;'>$rowTotal</td>
              </tr>";
    }

    // Grand totals
    echo "<tr style='font-weight:bold; background-color:#f2f2f2;'>
            <td colspan='2' style='border:1px solid black; text-align:right;'>GRAND TOTAL</td>
            <td style='border:1px solid black; text-align:center;'>$grandTotalRegular</td>
            <td style='border:1px solid black;'></td>
            <td style='border:1px solid black; text-align:center;'>$grandTotalSpecial</td>
            <td style='border:1px solid black;'></td>
            <td style='border:1px solid black; text-align:center;'>$grandTotalAll</td>
          </tr>";
} else {
    echo "<tr><td colspan='7' align='center'>No records found for this date</td></tr>";
}

echo "</table>";

$conn->close();
?>