<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

date_default_timezone_set("Asia/Manila");

// --- SELECTABLE DATE ---
$reportDate = isset($_GET['date']) && !empty($_GET['date']) ? $_GET['date'] : date('Y-m-d');
// Validate date format (YYYY-MM-DD)
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $reportDate)) {
    die("Invalid date format. Use YYYY-MM-DD.");
}

$now = new DateTime($reportDate); // Keep $now for headers

$conn = new mysqli(
    "localhost",
    "u963598864_importantdata",
    "u963598864_Importantdata",
    "u963598864_importantdata"
);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"CHECKING_PM_{$reportDate}.xls\"");
header("Pragma: no-cache");
header("Expires: 0");

echo "\xEF\xBB\xBF"; // UTF-8 BOM

// --- HEADER ---
echo "<table border='1' style='border-collapse:collapse; font-family:Calibri; font-size:11pt; width:100%; margin-bottom:15px;'>";
echo "<tr style='background:#FFFF00; font-weight:bold; text-align:center;'>
        <td colspan='9'>OUTGOING " . strtoupper($now->format('F d Y')) . " CHECKING PM</td>
      </tr>";
echo "<tr style='background:#FFFF00;font-weight:bold; text-align:center;'>
        <td>Name</td>
        <td>Plate</td>
        <td>Vehicle Type</td>
        <td>Route</td>
        <td>Status</td>
        <td>Factory</td>
        <td>Count</td>
        <td>Scan Time</td>
        <td>Total Count</td>
      </tr>";

// --- MAIN DATA ---
$sql = "
    SELECT 
        name, plate, vehicle_type, route, status,
        `count` AS trip_count,
        factory1_count, factory2_count,
        scanned_at
    FROM vehicle_count
    WHERE DATE(scanned_at) = '{$reportDate}'
      AND LOWER(TRIM(status)) = 'checking'
      AND TIME(scanned_at) BETWEEN '12:00:00' AND '23:59:59'
    ORDER BY scanned_at ASC
";
$res = $conn->query($sql);

$sumCount = 0;
$sumTotalCount = 0;

if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        $f1 = (int)$row['factory1_count'];
        $f2 = (int)$row['factory2_count'];

        if ($f1 > 0 && $f2 > 0) {
            $factory = "First & Second";
        } elseif ($f1 > 0) {
            $factory = "First";
        } elseif ($f2 > 0) {
            $factory = "Second";
        } else {
            $factory = "-";
        }

        $count = (int)$row['trip_count'];
        $sumCount      += $count;
        $sumTotalCount += $count;

        echo "<tr>
                <td>{$row['name']}</td>
                <td>{$row['plate']}</td>
                <td>{$row['vehicle_type']}</td>
                <td>{$row['route']}</td>
                <td>{$row['status']}</td>
                <td>{$factory}</td>
                <td>{$count}</td>
                <td>" . date("d/m/Y h:i:s a", strtotime($row['scanned_at'])) . "</td>
                <td>{$count}</td>
              </tr>";
    }

    echo "<tr style='background:#D9D9D9;font-weight:bold; text-align:center;'>
            <td colspan='6'>TOTAL</td>
            <td>{$sumCount}</td>
            <td></td>
            <td>{$sumTotalCount}</td>
          </tr>";
} else {
    echo "<tr><td colspan='9' style='text-align:center;'>No records found</td></tr>";
}
echo "</table><br>";

// --- HELPER FUNCTIONS ---
function getTrips($conn, $start, $end, $route) {
    $q = "
        SELECT 
            SUM(`count`) AS trips,
            SUM(factory1_count) AS f1,
            SUM(factory2_count) AS f2
        FROM vehicle_count
        WHERE scanned_at >= '$start' AND scanned_at <= '$end'
          AND LOWER(TRIM(status))='checking'
          AND TRIM(LOWER(route)) = LOWER('$route')
          AND TIME(scanned_at) BETWEEN '12:00:00' AND '23:59:59'
    ";
    $res = $conn->query($q);
    if ($res) {
        $row = $res->fetch_assoc();
        return [
            "trips" => (int)$row['trips'],
            "f1"    => (int)$row['f1'],
            "f2"    => (int)$row['f2']
        ];
    }
    return ["trips"=>0, "f1"=>0, "f2"=>0];
}

function renderTimeGroups($conn, $timeGroups) {
    $grandTotal = 0;
    foreach ($timeGroups as $tg) {
        [$start, $end, $label, $routes, $out] = $tg;
        echo "<table border='1' style='border-collapse:collapse; font-family:Calibri; font-size:11pt; margin-top:10px; width:100%;'>";
        echo "<tr><td colspan='4' style='font-weight:bold; text-align:center;'>{$out}</td></tr>";
        echo "<tr><td colspan='4' style='background:#FFFF00; font-weight:bold; text-align:center;'>{$label}</td></tr>";
        echo "<tr style='background:#D9D9D9;font-weight:bold; text-align:center;'>
                <td>Destination</td>
                <td>First Factory</td>
                <td>Second Factory</td>
                <td>Total Count</td>
              </tr>";
        $subtotal = $subtotal_f1 = $subtotal_f2 = 0;
        foreach ($routes as $route) {
            $data = getTrips($conn, $start, $end, $route);
            echo "<tr style='text-align:center;'>
                    <td style='text-align:left;'>{$route}</td>
                    <td>{$data['f1']}</td>
                    <td>{$data['f2']}</td>
                    <td>{$data['trips']}</td>
                  </tr>";
            $subtotal    += $data['trips'];
            $subtotal_f1 += $data['f1'];
            $subtotal_f2 += $data['f2'];
        }
        echo "<tr style='background:#D9D9D9;font-weight:bold; text-align:center;'>
                <td>TOTAL</td>
                <td>{$subtotal_f1}</td>
                <td>{$subtotal_f2}</td>
                <td>{$subtotal}</td>
              </tr>";
        echo "</table><br>";
        $grandTotal += $subtotal;
    }
    return $grandTotal;
}

function renderTally($grandTotal, $reportDate) {
    echo "<table border='1' style='border-collapse:collapse; font-family:Calibri; font-size:11pt; margin-top:10px; width:100%;'>
            <tr style='background:#FF0000;color:#FFFFFF;font-weight:bold; text-align:center;'>
                <td style='width:150px;'>TALLY</td>
                <td style='background:#FFFF00; color:#000;'>GRAND TOTAL (COUNT)</td>
                <td style='background:#FFFF00; color:#000;'>{$grandTotal}</td>
                <td style='background:#D9D9D9; color:#000;'>Report Date: {$reportDate}</td>
            </tr>
          </table>";
}

// --- ROUTES & TIME GROUPS ---
$shortRoutes = ["PalaPala", "Malabon", "Amadeo", "Javalera", "Trece", "Manggahan", "Biclatan"];
$allRoutes   = ["PalaPala", "Malabon", "Amadeo", "Javalera", "Trece", "Manggahan", "Biclatan"];
$timeGroups = [
    [$reportDate.' 15:00:00', $reportDate.' 16:00:59', "3:00 PM TO 4:00 PM", $allRoutes, "3:30 PM (OUT)"],
    [$reportDate.' 16:01:00', $reportDate.' 17:45:59', "4:01 PM TO 5:45 PM", $shortRoutes, "5:00 PM (OUT)"],
    [$reportDate.' 17:46:00', $reportDate.' 17:50:59', "5:46 PM TO 5:50 PM", $shortRoutes, "6:10 PM (OUT)"],
    [$reportDate.' 17:51:00', $reportDate.' 18:20:59', "5:51 PM TO 6:20 PM", $shortRoutes, "6:15 PM (OUT)"],
    [$reportDate.' 18:21:00', $reportDate.' 19:00:59', "6:21 PM TO 7:00 PM", $shortRoutes, "6:30 PM (OUT)"],
    [$reportDate.' 19:01:00', $reportDate.' 19:30:59', "7:01 PM TO 7:30 PM", $shortRoutes, "7:45 PM (OUT)"],
    [$reportDate.' 19:31:00', $reportDate.' 21:00:59', "7:31 PM TO 9:00 PM", $shortRoutes, "8:00 PM (OUT)"]
];

$grandTotal = renderTimeGroups($conn, $timeGroups);
renderTally($grandTotal, $reportDate);

$conn->close();
?>