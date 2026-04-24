<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

date_default_timezone_set('Asia/Manila');

$conn = new mysqli("localhost", "u963598864_importantdata", "u963598864_Importantdata", "u963598864_importantdata");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ================== USE SELECTED DATE IF AVAILABLE ==================
$reportDate = isset($_GET['date']) ? $_GET['date'] : date("Y-m-d");
$todayDisplay = date("F d, Y", strtotime($reportDate));

header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"AM_INCOMING_" . $reportDate . ".xls\"");
echo "\xEF\xBB\xBF"; // UTF-8 BOM

// ================== GRAND TOTAL ==================
$total_sql = "
    SELECT SUM(
        CASE 
            WHEN LOWER(TRIM(vehicle_type))='van' THEN 1
            WHEN LOWER(TRIM(vehicle_type))='bus' THEN 2
            ELSE 0
        END
    ) AS total
    FROM trip_data
    WHERE status='INCOMING'
      AND HOUR(scanned_at) < 12
      AND DATE(scanned_at)='$reportDate'
";
$total_result = $conn->query($total_sql);
$grand_total = $total_result->fetch_assoc()['total'] ?? 0;

// ================== GROUPS ==================
$groupRoutes = ["PALAPALA", "MALABON", "AMADEO", "JAVALERA", "TRECE", "MANGGAHAN"];
$group1_counts = [];
$group2_counts = [];
$totalGroup1 = 0;
$totalGroup2 = 0;

foreach ($groupRoutes as $d) {
    $route_upper = strtoupper(trim($d));

    // Group 1
    $sql1 = "
        SELECT SUM(
            CASE 
                WHEN LOWER(TRIM(vehicle_type))='van' THEN 1
                WHEN LOWER(TRIM(vehicle_type))='bus' THEN 2
                ELSE 0 
            END
        ) AS c
        FROM trip_data
        WHERE status='INCOMING'
          AND UPPER(TRIM(route))='$route_upper'
          AND DATE(scanned_at)='$reportDate'
          AND TIME(scanned_at) BETWEEN '03:00:00' AND '06:10:00'
    ";
    $res1 = $conn->query($sql1);
    $group1_counts[$d] = $res1->fetch_assoc()['c'] ?? 0;
    $totalGroup1 += $group1_counts[$d];

    // Group 2
    $sql2 = "
        SELECT SUM(
            CASE 
                WHEN LOWER(TRIM(vehicle_type))='van' THEN 1
                WHEN LOWER(TRIM(vehicle_type))='bus' THEN 2
                ELSE 0 
            END
        ) AS c
        FROM trip_data
        WHERE status='INCOMING'
          AND UPPER(TRIM(route))='$route_upper'
          AND DATE(scanned_at)='$reportDate'
          AND TIME(scanned_at) BETWEEN '06:11:00' AND '09:00:00'
    ";
    $res2 = $conn->query($sql2);
    $group2_counts[$d] = $res2->fetch_assoc()['c'] ?? 0;
    $totalGroup2 += $group2_counts[$d];
}

// ================== DRIVER TABLE ==================
echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr><th colspan='8' style='background:yellow;font-size:16px;font-weight:bold;text-align:center'>INCOMING AM REPORT - $todayDisplay</th></tr>";
echo "</table>";

$driver_sql = "
    SELECT 
        name,
        plate,
        vehicle_type,
        route,
        status,
        count,
        scanned_at,
        CASE 
            WHEN LOWER(TRIM(vehicle_type))='van' THEN 1
            WHEN LOWER(TRIM(vehicle_type))='bus' THEN 2
            ELSE 0
        END AS total_count
    FROM trip_data
    WHERE status='INCOMING'
      AND HOUR(scanned_at) < 12
      AND DATE(scanned_at)='$reportDate'
    ORDER BY scanned_at ASC
";
$driver_res = $conn->query($driver_sql);

echo "<br><table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr><th colspan='8' style='background:yellow;font-size:14px;font-weight:bold;text-align:center'>DRIVER INFORMATION</th></tr>";
echo "<tr style='background:#d9d9d9;font-weight:bold;text-align:center'>
        <td>Name</td>
        <td>Plate Number</td>
        <td>Vehicle Type</td>
        <td>Route</td>
        <td>Status</td>
        <td>Count</td>
        <td>Scan Time</td>
        <td>Total Count</td>
      </tr>";

$driverGrandTotal = 0;

if ($driver_res->num_rows > 0) {
    while ($row = $driver_res->fetch_assoc()) {
        $driverGrandTotal += (int)$row['total_count'];
        echo "<tr>
                <td>{$row['name']}</td>
                <td>{$row['plate']}</td>
                <td>{$row['vehicle_type']}</td>
                <td>{$row['route']}</td>
                <td>{$row['status']}</td>
                <td style='text-align:center'>{$row['count']}</td>
                <td>{$row['scanned_at']}</td>
                <td style='text-align:center'>{$row['total_count']}</td>
              </tr>";
    }
} else {
    echo "<tr><td colspan='8' style='text-align:center'>No records found</td></tr>";
}

echo "<tr style='background:#d9d9d9;font-weight:bold;text-align:center'>
        <td colspan='7' style='text-align:right'>Grand Total</td>
        <td style='text-align:center'>$driverGrandTotal</td>
      </tr>";
echo "</table>";

// ================== GROUP TABLE ==================
echo "<br><table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr>
        <th colspan='2' style='background:yellow;font-weight:bold'>GROUP 1<br>INCOMING AM 3:00AM TO 6:10AM</th>
        <th colspan='2' style='background:yellow;font-weight:bold'>GROUP 2<br>INCOMING AM 6:11AM TO 9:00AM</th>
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

// ================== SUMMARY ==================
echo "<br><table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr><th colspan='2' style='background:yellow;font-weight:bold'>INCOMING SUMMARY</th></tr>";
echo "<tr style='background:red;color:white;font-weight:bold'>
        <td>Total</td>
        <td style='text-align:center'>$grand_total</td>
      </tr>";
echo "</table>";

$conn->close();
?>