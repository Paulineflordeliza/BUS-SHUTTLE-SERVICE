<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$conn = new mysqli(
    "localhost",
   "u963598864_importantdata",
        "u963598864_Importantdata",
        "u963598864_importantdata"
);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

date_default_timezone_set("Asia/Manila");
$conn->query("SET time_zone = '+08:00'");

// --- Date Setup ---
// Use ?date=YYYY-MM-DD if provided, else default to today
$reportDate = isset($_GET['date']) ? $_GET['date'] : date("Y-m-d");
$today = date("F d, Y", strtotime($reportDate));
$todayFile = date("F_d_Y", strtotime($reportDate));

header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"OUTGOING_{$todayFile}_PM.xls\"");
header("Pragma: no-cache");
header("Expires: 0");

echo "\xEF\xBB\xBF";

function style($bold=false, $color="#000000", $align="center", $size="10pt") {
    $s = "border:1px solid #000; text-align:{$align}; vertical-align:middle; padding:4px; ";
    $s .= "font-family:'Aptos Narrow', Calibri, Arial, sans-serif; font-size:{$size}; color:{$color}; ";
    if ($bold) $s .= "font-weight:bold; ";
    return $s;
}

// ================= DETAIL TABLE =================
echo "<table border='1' cellspacing='0' cellpadding='5' style='border-collapse:collapse;width:100%;'>
        <tr style='background:yellow;font-weight:bold;text-align:center;'>
            <td colspan='10'>OUTGOING " . strtoupper($today) . " PM SHIFT</td>
        </tr>
      </table><br>";

echo "<table border='1' style='border-collapse:collapse; width:100%; margin-bottom:8px;'>";
echo "<tr bgcolor='#D9D9D9'>";
echo "<th style='".style(true)."'>ID</th>";
echo "<th style='".style(true)."'>Name</th>";
echo "<th style='".style(true)."'>Plate</th>";
echo "<th style='".style(true)."'>Vehicle Type</th>";
echo "<th style='".style(true)."'>Route</th>";
echo "<th style='".style(true)."'>Status</th>";
echo "<th style='".style(true)."'>Factory</th>";
echo "<th style='".style(true)."'>Count</th>";
echo "<th style='".style(true)."'>Scan Time</th>";
echo "<th style='".style(true)."'>Total Count</th>";
echo "</tr>";

$sql = "
    SELECT id, name, plate, vehicle_type, route, status, 
           factory1_count, factory2_count, count, scanned_at
    FROM trip_data
    WHERE DATE(scanned_at) = '{$reportDate}'
      AND TIME(scanned_at) BETWEEN '15:30:00' AND '21:00:00'
      AND status='OUTGOING'
    ORDER BY scanned_at ASC
";
$res = $conn->query($sql);

$totalCount = 0;

if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        $factory = ($row['factory1_count'] > 0) ? "First" : (($row['factory2_count'] > 0) ? "Second" : "-");
        $countVal = (int)$row['count'];
        $totalCount += $countVal;

        echo "<tr>";
        echo "<td style='".style()."'>".$row['id']."</td>";
        echo "<td style='".style(false,'#000','left')."'>".$row['name']."</td>";
        echo "<td style='".style()."'>".$row['plate']."</td>";
        echo "<td style='".style()."'>".$row['vehicle_type']."</td>";
        echo "<td style='".style()."'>".$row['route']."</td>";
        echo "<td style='".style()."'>".$row['status']."</td>";
        echo "<td style='".style()."'>".$factory."</td>";
        echo "<td style='".style()."'>".$countVal."</td>";
        echo "<td style='".style()."'>".$row['scanned_at']."</td>";
        echo "<td style='".style()."'>".$countVal."</td>";
        echo "</tr>";
    }

    echo "<tr bgcolor='#D9D9D9'>";
    echo "<td colspan='7' style='".style(true,'#000','right')."'>TOTAL</td>";
    echo "<td style='".style(true)."'>".$totalCount."</td>";
    echo "<td style='".style(true)."'></td>";
    echo "<td style='".style(true)."'>".$totalCount."</td>";
    echo "</tr>";
} else {
    echo "<tr><td colspan='10' style='".style()."'>No records found</td></tr>";
}
echo "</table><br>";

// ================= SUMMARY PER TIME SLOT =================
$timeGroups = [
    ["15:30:00", "16:30:59", "3:30 PM TO 4:30 PM", "OUTGOING 3:30PM"],
    ["17:00:00", "17:59:59", "5:00 PM TO 6:00 PM", "OUTGOING 5:00PM"],
    ["18:00:00", "19:30:59", "6:00 PM TO 7:30 PM", "OUTGOING 6:00 PM TO 7:30 PM", "OUTGOING 6:10PM, 6:15PM, 6:30PM"],
    ["19:35:00", "20:15:59", "7:35 PM TO 8:15 PM", "OUTGOING 7:45PM"],
    ["20:16:00", "21:00:00", "8:16 PM TO 9:00 PM", "OUTGOING 8:00PM"],
];
$pmRoutes = ["PALAPALA","MALABON","AMADEO","JAVALERA","TRECE","MANGGAHAN"];

function getCountForRoute($conn, $reportDate, $startTime, $endTime, $route) {
    $routeEsc = $conn->real_escape_string($route);
    $sql = "
        SELECT COALESCE(SUM(count),0) AS total_count,
               COALESCE(SUM(factory1_count),0) AS f1,
               COALESCE(SUM(factory2_count),0) AS f2
        FROM trip_data
        WHERE DATE(scanned_at) = '{$reportDate}'
          AND TIME(scanned_at) BETWEEN '{$startTime}' AND '{$endTime}'
          AND status = 'OUTGOING'
          AND route = '{$routeEsc}'
    ";
    $res = $conn->query($sql);
    if ($res && $row = $res->fetch_assoc()) {
        return [
            'count' => (int)$row['total_count'],
            'f1' => (int)$row['f1'],
            'f2' => (int)$row['f2']
        ];
    }
    return ['count'=>0,'f1'=>0,'f2'=>0];
}

$grandTotal = ['count'=>0,'f1'=>0,'f2'=>0];

foreach ($timeGroups as $tg) {
    list($start, $end, $label, $outLabel) = $tg;

    echo "<div style='font-family:Calibri, sans-serif; font-size:11pt; margin:10px 0 4px 0;'>{$outLabel}</div>";
    echo "<table border='1' style='border-collapse:collapse; width:100%; margin-bottom:6px;'>";
    echo "<tr><th colspan='4' bgcolor='#FFFF00' style='".style(true)."'>$label</th></tr>";
    echo "<tr bgcolor='#D9D9D9'>";
    echo "<th style='".style(true)."'>Destination</th>";
    echo "<th style='".style(true)."'>First Factory</th>";
    echo "<th style='".style(true)."'>Second Factory</th>";
    echo "<th style='".style(true)."'>Total Count</th>";
    echo "</tr>";

    $subtotal = ['count'=>0,'f1'=>0,'f2'=>0];

    foreach ($pmRoutes as $route) {
        $data = getCountForRoute($conn, $reportDate, $start, $end, $route);
        echo "<tr>";
        echo "<td style='".style(false,'#000','left')."'>$route</td>";
        echo "<td style='".style()."'>".$data['f1']."</td>";
        echo "<td style='".style()."'>".$data['f2']."</td>";
        echo "<td style='".style()."'>".$data['count']."</td>";
        echo "</tr>";

        $subtotal['count'] += $data['count'];
        $subtotal['f1'] += $data['f1'];
        $subtotal['f2'] += $data['f2'];
    }

    echo "<tr bgcolor='#D9D9D9'>";
    echo "<td style='".style(true,'#000','left')."'>TOTAL</td>";
    echo "<td style='".style(true)."'>".$subtotal['f1']."</td>";
    echo "<td style='".style(true)."'>".$subtotal['f2']."</td>";
    echo "<td style='".style(true)."'>".$subtotal['count']."</td>";
    echo "</tr>";
    echo "</table>";

    $grandTotal['count'] += $subtotal['count'];
    $grandTotal['f1'] += $subtotal['f1'];
    $grandTotal['f2'] += $subtotal['f2'];
}

// ================= FINAL TALLY =================
echo "<br><table border='1' style='border-collapse:collapse; width:50%;'>";
echo "<tr>";
echo "<td bgcolor='#FF0000' style='".style(true,'#FFF')."'>TALLY</td>";
echo "<td bgcolor='#FF0000' style='".style(true,'#FFF','center')."'>".$grandTotal['count']."</td>";
echo "<td bgcolor='#FFFF00' style='".style(true,'#000')."'>GRAND TOTAL</td>";
echo "<td bgcolor='#FFFF00' style='".style(true,'#000','center')."'>".$grandTotal['count']."</td>";
echo "<td bgcolor='#D9D9D9' style='".style()."'>Report Date: {$today}</td>";
echo "</tr>";
echo "</table>";

$conn->close();
exit;
?>