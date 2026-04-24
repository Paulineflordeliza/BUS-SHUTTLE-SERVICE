<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

date_default_timezone_set("Asia/Manila");

// --- Report Date Setup ---
$now = new DateTime();
$reportDate = $now->format('Y-m-d');

// Override with ?date=YYYY-MM-DD if provided
if (!empty($_GET['date'])) {
    $d = DateTime::createFromFormat('Y-m-d', $_GET['date']);
    if ($d !== false) {
        $reportDate = $d->format('Y-m-d');
    }
}

// --- Database Connection ---
$conn = new mysqli(
    "localhost",
    "u963598864_importantdata",
    "u963598864_Importantdata",
    "u963598864_importantdata"
);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// --- Excel Headers ---
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"CHECKING_AM_{$reportDate}.xls\"");
header("Pragma: no-cache");
header("Expires: 0");

// Fix for Excel UTF-8 BOM
echo "\xEF\xBB\xBF";

// --- Style Function ---
function style($bold=false, $color="#000000", $align="center", $size="10pt") {
    $s = "border:1px solid #000; text-align:{$align}; vertical-align:middle; padding:4px; ";
    $s .= "font-family:'Calibri', Arial, sans-serif; font-size:{$size}; color:{$color}; ";
    if ($bold) $s .= "font-weight:bold; ";
    return $s;
}

// --- MAIN DETAIL TABLE ---
$q = "
    SELECT 
        name,
        plate,
        vehicle_type,
        route,
        status,
        scanned_at,
        factory1_count,
        factory2_count,
        `count`
    FROM vehicle_count
    WHERE DATE(scanned_at) = '{$reportDate}'
      AND LOWER(TRIM(status)) = 'checking'
      AND TIME(scanned_at) >= '03:00:00'
      AND TIME(scanned_at) <= '09:00:59'
    ORDER BY scanned_at ASC
";
$res = $conn->query($q);

$sumCount = 0;

echo "<table border='1' cellspacing='0' cellpadding='3' style='border-collapse:collapse; font-family:Calibri; font-size:11pt; width:100%;'>";
echo "<tr style='background:#FFFF00;text-align:center;font-weight:bold;'>
        <td colspan='9'>CHECKING " . strtoupper($reportDate) . " AM</td>
      </tr>";
echo "<tr style='background:#D9D9D9;text-align:center;font-weight:bold;'>
        <td>Name</td>
        <td>Plate Number</td>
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
        if ($f1 > 0 && $f2 > 0) {
            $factoryDisplay = "First & Second";
        } elseif ($f1 > 0) {
            $factoryDisplay = "First";
        } elseif ($f2 > 0) {
            $factoryDisplay = "Second";
        } else {
            $factoryDisplay = "-";
        }

        $cnt = (int)$row['count'];
        $sumCount += $cnt;

        echo "<tr style='text-align:center;'>
                <td style='text-align:left;'>{$row['name']}</td>
                <td>{$row['plate']}</td>
                <td>{$row['vehicle_type']}</td>
                <td style='text-align:left;'>".trim($row['route'])."</td>
                <td>{$row['status']}</td>
                <td>{$factoryDisplay}</td>
                <td>{$cnt}</td>
                <td>{$row['scanned_at']}</td>
                <td>{$cnt}</td>
              </tr>";
    }

    echo "<tr style='background:#D9D9D9;font-weight:bold;text-align:center;'>
            <td colspan='6'>TOTAL</td>
            <td>{$sumCount}</td>
            <td>-</td>
            <td>{$sumCount}</td>
          </tr>";
} else {
    echo "<tr><td colspan='9' style='text-align:center;'>No records found</td></tr>";
}
echo "</table><br>";

// --- GROUP SUMMARY ---
function getTrips($conn, $start, $end, $route) {
    $sql = "SELECT 
                COALESCE(SUM(`count`),0) AS trips,
                COALESCE(SUM(factory1_count),0) AS f1,
                COALESCE(SUM(factory2_count),0) AS f2
            FROM vehicle_count
            WHERE scanned_at >= ? AND scanned_at <= ?
              AND LOWER(TRIM(status))='checking'
              AND TRIM(LOWER(route)) = TRIM(LOWER(?))";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $start, $end, $route);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    return [
        "trips" => (int)$result['trips'],
        "f1"    => (int)$result['f1'],
        "f2"    => (int)$result['f2']
    ];
}

function renderTimeGroups($conn, $timeGroups) {
    $grandTotal = 0;

    foreach ($timeGroups as $tg) {
        [$start, $end, $label, $routes, $outLabel] = $tg;

        echo "<table border='1' style='border-collapse:collapse; font-family:Calibri; font-size:11pt; margin-top:10px;'>";
        echo "<tr><td colspan='4' style='font-weight:bold;text-align:center;'>{$outLabel}</td></tr>";
        echo "<tr><td colspan='4' style='background:#FFFF00;font-weight:bold;text-align:center;'>{$label}</td></tr>";
        echo "<tr style='background:#D9D9D9;font-weight:bold;'>
                <td>Destination</td>
                <td>First Factory</td>
                <td>Second Factory</td>
                <td>Total Vehicles</td>
              </tr>";

        $subtotal = 0;
        $subtotal_f1 = 0;
        $subtotal_f2 = 0;

        foreach ($routes as $route) {
            $data = getTrips($conn, $start, $end, $route);
            echo "<tr>
                    <td>{$route}</td>
                    <td>{$data['f1']}</td>
                    <td>{$data['f2']}</td>
                    <td>{$data['trips']}</td>
                  </tr>";
            $subtotal    += $data['trips'];
            $subtotal_f1 += $data['f1'];
            $subtotal_f2 += $data['f2'];
        }

        echo "<tr style='background:#D9D9D9;font-weight:bold;'>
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
    echo "<table border='1' style='border-collapse:collapse; font-family:Calibri; font-size:11pt; margin-top:20px;'>
            <tr style='background:#FF0000;color:#FFFFFF;font-weight:bold;'>
                <td>TALLY</td>
                <td style='background:#FFFF00;color:#000000;'>GRAND TOTAL</td>
                <td colspan='2' style='background:#D9D9D9;color:#000000;'>Report Date: {$reportDate}</td>
            </tr>
            <tr style='font-weight:bold;'>
                <td>{$grandTotal}</td>
                <td style='background:#FFFF00;color:#000000;'>{$grandTotal}</td>
                <td colspan='2'></td>
            </tr>
          </table>";
}

// --- Routes and Time Groups ---
$allRoutes = ["PalaPala","Imus","Walter","Kadiwa","Bayan","Parklane","GMA","Paliparan","Silang Church","Silang Premiere","Langkaan","Monterey","Sunnybrook","Malabon","Tejero","Amadeo","Javalera","Tagaytay","Trece","Hugo Perez","Indang","Naic","Cabuco","Paradahan","Manggahan","Biclatan"];
$shortRoutes = ["PalaPala","Malabon","Amadeo","Javalera","Trece","Manggahan","Biclatan"];

$timeGroups = [
    [$reportDate.' 03:00:00', $reportDate.' 04:00:59', "3:00 AM TO 4:00 AM", $allRoutes, "3:30 AM (OUT)"],
    [$reportDate.' 04:01:00', $reportDate.' 05:45:59', "4:01 AM TO 5:45 AM", $shortRoutes, "5:00 AM (OUT)"],
    [$reportDate.' 05:46:00', $reportDate.' 06:20:59', "5:46 AM TO 6:20 AM", $shortRoutes, "6:10 AM (OUT)"],
    [$reportDate.' 06:21:00', $reportDate.' 07:00:59', "6:21 AM TO 7:00 AM", $shortRoutes, "6:30 AM (OUT)"],
    [$reportDate.' 07:01:00', $reportDate.' 07:30:59', "7:01 AM TO 7:30 AM", $shortRoutes, "7:45 AM (OUT)"],
    [$reportDate.' 07:31:00', $reportDate.' 09:00:59', "7:31 AM TO 9:00 AM", $shortRoutes, "8:00 AM (OUT)"]
];

$grandTotal = renderTimeGroups($conn, $timeGroups);
renderTally($grandTotal, $reportDate);

$conn->close();
exit;
?>