<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

date_default_timezone_set('Asia/Manila');

$conn = new mysqli(
    "localhost",
    "u963598864_importantdata",
    "u963598864_Importantdata",
    "u963598864_importantdata"
);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ================= SELECT DATE =================
$reportDate = isset($_GET['date']) ? $_GET['date'] : date("Y-m-d");
$todayDisplay = strtoupper(date("F d Y", strtotime($reportDate)));

header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"PM_INCOMING_" . $reportDate . ".xls\"");
echo "\xEF\xBB\xBF"; // UTF-8 BOM

// ==== HEADER ====
echo "<table border='1' cellpadding='5' cellspacing='0' style='width:100%;'>";
echo "<tr>
        <th colspan='8' style='background:yellow;font-weight:bold;text-align:center'>
            INCOMING $todayDisplay PM
        </th>
      </tr>";
echo "</table><br>";

// ==== DRIVER DETAIL LIST ====
$sqlDrivers = "
    SELECT *
    FROM trip_data
    WHERE status='INCOMING'
      AND DATE(scanned_at)='$reportDate'
      AND TIME(scanned_at) BETWEEN '15:00:00' AND '21:00:00'
    ORDER BY scanned_at ASC
";
$resDrivers = $conn->query($sqlDrivers);

echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr style='background:#d9d9d9;font-weight:bold;text-align:center'>
        <th>Name</th>
        <th>Plate Number</th>
        <th>Vehicle Type</th>
        <th>Route</th>
        <th>Status</th>
        <th>Count</th>
        <th>Scan Time</th>
        <th>Total Count</th>
      </tr>";

$grandCount = 0;
if ($resDrivers && $resDrivers->num_rows > 0) {
    while ($row = $resDrivers->fetch_assoc()) {
        $count = (int)$row['count'];
        $grandCount += $count;

        echo "<tr>
                <td>{$row['name']}</td>
                <td>{$row['plate']}</td>
                <td>{$row['vehicle_type']}</td>
                <td>{$row['route']}</td>
                <td>{$row['status']}</td>
                <td style='text-align:center'>$count</td>
                <td>{$row['scanned_at']}</td>
                <td style='text-align:center'>$count</td>
              </tr>";
    }
} else {
    echo "<tr><td colspan='8' style='text-align:center'>No records found</td></tr>";
}

echo "<tr style='font-weight:bold;background:#f2f2f2'>
        <td colspan='7' align='right'>Grand Total</td>
        <td style='text-align:center'>$grandCount</td>
      </tr>";
echo "</table><br>";

// ==== GROUPED SUMMARY ====
$groupRoutes   = ["PALAPALA", "MALABON", "AMADEO", "JAVALERA", "TRECE", "MANGGAHAN"];
$group1_counts = [];
$group2_counts = [];
$totalGroup1   = 0;
$totalGroup2   = 0;

foreach ($groupRoutes as $d) {
    $route_upper = strtoupper(trim($d));

    // Group 1 (3:00PM - 6:30:59PM)
    $sql1 = "
        SELECT SUM(count) AS c
        FROM trip_data
        WHERE status='INCOMING'
          AND UPPER(TRIM(route))='$route_upper'
          AND DATE(scanned_at)='$reportDate'
          AND TIME(scanned_at) BETWEEN '15:00:00' AND '18:30:59'
    ";
    $res1 = $conn->query($sql1);
    $group1_counts[$d] = $res1->fetch_assoc()['c'] ?? 0;
    $totalGroup1 += $group1_counts[$d];

    // Group 2 (6:31PM - 9:00PM)
    $sql2 = "
        SELECT SUM(count) AS c
        FROM trip_data
        WHERE status='INCOMING'
          AND UPPER(TRIM(route))='$route_upper'
          AND DATE(scanned_at)='$reportDate'
          AND TIME(scanned_at) BETWEEN '18:31:00' AND '21:00:00'
    ";
    $res2 = $conn->query($sql2);
    $group2_counts[$d] = $res2->fetch_assoc()['c'] ?? 0;
    $totalGroup2 += $group2_counts[$d];
}

echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr>
        <th colspan='2' style='background:yellow;font-weight:bold;text-align:center'>GROUP 1<br>INCOMING PM 3:00PM TO 6:30PM</th>
        <th colspan='2' style='background:yellow;font-weight:bold;text-align:center'>GROUP 2<br>INCOMING PM 6:31PM TO 9:00PM</th>
      </tr>";
echo "<tr style='background:#d9d9d9;font-weight:bold;text-align:center'>
        <td>Destination</td><td>Count</td>
        <td>Destination</td><td>Count</td>
      </tr>";

foreach ($groupRoutes as $d) {
    echo "<tr>
            <td>$d</td><td style='text-align:center'>{$group1_counts[$d]}</td>
            <td>$d</td><td style='text-align:center'>{$group2_counts[$d]}</td>
          </tr>";
}

echo "<tr style='background:#f2f2f2;font-weight:bold'>
        <td align='right'>Total</td>
        <td style='text-align:center'>$totalGroup1</td>
        <td align='right'>Total</td>
        <td style='text-align:center'>$totalGroup2</td>
      </tr>";
echo "</table>";

// ==== FINAL SUMMARY ====
$grand_total = $totalGroup1 + $totalGroup2;

echo "<br><table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr><th colspan='2' style='background:yellow;font-weight:bold;text-align:center'>INCOMING SUMMARY</th></tr>";
echo "<tr style='background:red;color:white;font-weight:bold'>
        <td>Total</td>
        <td style='text-align:center'>$grand_total</td>
      </tr>";
echo "</table>";

$conn->close();
?>