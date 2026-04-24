<?php 
ini_set('display_errors', 1);
error_reporting(E_ALL);
date_default_timezone_set("Asia/Manila");

// ================= SELECT REPORT DATE =================
// Use ?date=YYYY-MM-DD in URL to select date, defaults to today
$reportDate = isset($_GET['date']) ? $_GET['date'] : date("Y-m-d");

$conn = new mysqli(
    "localhost",
    "u963598864_importantdata",
    "u963598864_Importantdata",
    "u963598864_importantdata"
);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"OUTGOING_AM_{$reportDate}.xls\"");
header("Pragma: no-cache");
header("Expires: 0");

echo "\xEF\xBB\xBF"; // UTF-8 BOM for Excel

// ================= HEADER =================
echo "<table border='1' cellspacing='0' cellpadding='5' style='border-collapse:collapse;width:100%;font-family:Calibri;font-size:12pt;'>
        <tr style='background:yellow;font-weight:bold;text-align:center;'>
            <td colspan='11'>OUTGOING " . strtoupper(date("F d, Y", strtotime($reportDate))) . " AM SHIFT</td>
        </tr>
      </table><br>";

// ================= DETAIL LIST =================
$q = "
    SELECT 
        id,
        name,
        plate,
        vehicle_type,
        route,
        status,
        scanned_at,
        factory1_count,
        factory2_count
    FROM trip_data
    WHERE DATE(scanned_at) = '{$reportDate}'
      AND LOWER(TRIM(status)) = 'outgoing'
    ORDER BY scanned_at ASC
";
$res = $conn->query($q);

$totalRows = 0;
$totalTrips = 0;

echo "<table border='1' cellspacing='0' cellpadding='3' style='border-collapse:collapse; font-family:Calibri; font-size:11pt; width:100%;'>";
echo "<tr style='background:#D9D9D9;text-align:center;font-weight:bold;'>
        <td>ID</td>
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

if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        $f1 = (int)$row['factory1_count'];
        $f2 = (int)$row['factory2_count'];
        $factoryDisplay = ($f1 && $f2) ? "First & Second" : (($f1) ? "First" : (($f2) ? "Second" : "-"));

        $tripValue = (strtolower($row['vehicle_type']) === "bus") ? 2 : 1;

        $totalRows += $tripValue;
        $totalTrips += $tripValue;

        echo "<tr style='text-align:center;'>
                <td>{$row['id']}</td>
                <td style='text-align:left;'>{$row['name']}</td>
                <td>{$row['plate']}</td>
                <td>{$row['vehicle_type']}</td>
                <td style='text-align:left;'>{$row['route']}</td>
                <td>{$row['status']}</td>
                <td>{$factoryDisplay}</td>
                <td>{$tripValue}</td>
                <td>{$row['scanned_at']}</td>
                <td>{$tripValue}</td>
              </tr>";
    }

    echo "<tr style='background:#D9D9D9;font-weight:bold;text-align:center;'>
            <td colspan='7'>TOTAL</td>
            <td>{$totalRows}</td>
            <td></td>
            <td>{$totalTrips}</td>
          </tr>";
} else {
    echo "<tr><td colspan='10' style='text-align:center;'>No driver records found</td></tr>";
}
echo "</table><br>";

// ================= FUNCTIONS =================
function getTrips($conn, $start, $end, $route) {
    $q = "
        SELECT 
            SUM(CASE WHEN LOWER(vehicle_type)='bus' THEN 2 WHEN LOWER(vehicle_type)='van' THEN 1 ELSE 1 END) AS trips,
            SUM(CASE WHEN factory1_count>0 THEN CASE WHEN LOWER(vehicle_type)='bus' THEN 2 ELSE 1 END ELSE 0 END) AS f1,
            SUM(CASE WHEN factory2_count>0 THEN CASE WHEN LOWER(vehicle_type)='bus' THEN 2 ELSE 1 END ELSE 0 END) AS f2
        FROM trip_data
        WHERE scanned_at BETWEEN '$start' AND '$end'
          AND LOWER(TRIM(status))='outgoing'
          AND LOWER(TRIM(route)) = LOWER('$route')
    ";
    $res = $conn->query($q);
    if ($res) {
        $row = $res->fetch_assoc();
        return ["trips"=>(int)$row['trips'], "f1"=>(int)$row['f1'], "f2"=>(int)$row['f2']];
    }
    return ["trips"=>0,"f1"=>0,"f2"=>0];
}

function renderTimeGroups($conn, $timeGroups) {
    $grandTotalTrips = 0;
    $grandTotalF1 = 0;
    $grandTotalF2 = 0;

    foreach ($timeGroups as $tg) {
        [$start, $end, $label, $routes, $outLabel] = $tg;

        echo "<div style='font-family:Calibri, sans-serif; font-size:11pt; color:#000000; margin:6px 0 2px 0;'>OUTGOING {$outLabel}</div>";
        echo "<table border='1' cellspacing='0' cellpadding='3' style='border-collapse:collapse; font-family:Calibri; font-size:11pt; margin-top:4px; width:100%;'>";

        echo "<tr style='background:#FFFF00;text-align:center;' >
                <td colspan='4' style='height:25px;'>{$label}</td>
              </tr>";

        echo "<tr style='background:#D9D9D9;text-align:center;font-weight:bold;'>
                <td>Destination</td>
                <td>First Factory</td>
                <td>Second Factory</td>
                <td>Total Count</td>
              </tr>";

        $subtotalTrips = 0;
        $subtotalF1 = 0;
        $subtotalF2 = 0;

        foreach ($routes as $route) {
            $data = getTrips($conn, $start, $end, $route);
            echo "<tr style='text-align:center;'>
                    <td style='text-align:left;'>{$route}</td>
                    <td>{$data['f1']}</td>
                    <td>{$data['f2']}</td>
                    <td>{$data['trips']}</td>
                  </tr>";
            $subtotalTrips += $data['trips'];
            $subtotalF1 += $data['f1'];
            $subtotalF2 += $data['f2'];
        }

        echo "<tr style='background:#D9D9D9;font-weight:bold;text-align:center;'>
                <td>TOTAL</td>
                <td>{$subtotalF1}</td>
                <td>{$subtotalF2}</td>
                <td>{$subtotalTrips}</td>
              </tr>";

        echo "</table><br>";

        $grandTotalTrips += $subtotalTrips;
        $grandTotalF1 += $subtotalF1;
        $grandTotalF2 += $subtotalF2;
    }

    return ["trips"=>$grandTotalTrips,"f1"=>$grandTotalF1,"f2"=>$grandTotalF2];
}

function renderTally($summaryTotals, $reportDate) {
    $tally = (int)$summaryTotals['trips'];
    $grandTotal = $tally;

    echo "<table border='1' cellspacing='0' cellpadding='3' style='border-collapse:collapse; font-family:Calibri; font-size:11pt; margin-top:10px; width:100%;'>
            <tr>
                <td style='background:#FF0000;color:#FFFFFF;text-align:center;width:120px;font-weight:bold;'>TALLY</td>
                <td style='background:#FF0000;color:#FFFFFF;text-align:right;width:120px;font-weight:bold;'>{$tally}</td>
                <td style='background:#FFFF00;color:#000000;text-align:center;width:120px;font-weight:bold;'>GRAND TOTAL</td>
                <td style='background:#FFFF00;color:#000000;text-align:right;width:120px;font-weight:bold;'>{$grandTotal}</td>
                <td style='background:#D9D9D9;color:#000000;text-align:center;width:200px;'>Report Date: {$reportDate}</td>
            </tr>
          </table>";
}

// ================= TIME GROUPS =================
$allRoutes = ["PalaPala","Imus","Walter","Kadiwa","Bayan","Parklane","GMA","Paliparan","Silang Church","Silang Premiere","Langkaan","Monterey","Sunnybrook","Malabon","Tejero","Amadeo","Javalera","Tagaytay","Trece","Hugo Perez","Indang","Naic","Cabuco","Paradahan","Manggahan","Biclatan"];
$shortRoutes = ["PalaPala","Malabon","Amadeo","Javalera","Trece","Manggahan","Biclatan"];

$timeGroups = [
    [$reportDate.' 03:30:00', $reportDate.' 04:30:59', "3:30 AM TO 4:30 AM", $allRoutes, "3:30AM"],
    [$reportDate.' 05:00:00', $reportDate.' 06:00:59', "5:00 AM TO 6:00 AM", $shortRoutes, "5:00AM"], 
    [$reportDate.' 06:01:00', $reportDate.' 07:30:59', "6:01 AM TO 7:30 AM", $shortRoutes, "6:01AM"], 
    [$reportDate.' 07:31:00', $reportDate.' 08:15:59', "7:31 AM TO 8:15 AM", $shortRoutes, "7:45AM"],
    [$reportDate.' 08:16:00', $reportDate.' 09:00:59', "8:16 AM TO 9:00 AM", $shortRoutes, "8:00AM"],
    [$reportDate.' 09:01:00', $reportDate.' 23:59:59', "9:01 AM TO 11:59 PM", $allRoutes, "OTHERS"]
];

$summaryTotals = renderTimeGroups($conn, $timeGroups);
renderTally($summaryTotals, $reportDate);

$conn->close();
exit;
?>