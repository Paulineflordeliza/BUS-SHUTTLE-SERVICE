<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

date_default_timezone_set("Asia/Manila");


$conn = new mysqli("localhost", "u963598864_importantdata", "u963598864_Importantdata", "u963598864_importantdata");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);


$day = date("j");
if ($day <= 15) {
    $startDate = date("Y-m-01");
    $endDate   = date("Y-m-15");
} else {
    $startDate = date("Y-m-16");
    $endDate   = date("Y-m-t");
}


header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"SUMMARY_" . $startDate . "_to_" . $endDate . ".xls\"");


$destinations = [
    "PalaPala","Imus","Walter","Kadiwa","Bayan","Parklane","GMA","Paliparan",
    "Silang Church","Silang Premiere","Langkaan","Monterey","Sunnybrook","Malabon",
    "Tejero","Amadeo","Javalera","Tagaytay","Trece","Hugo Perez","Indang","Naic",
    "Cabuco","Paradahan","Manggahan","Biclatan"
];
$destSet = [];
foreach ($destinations as $d) $destSet[strtoupper($d)] = $d;


$dateRange = [];
$period = new DatePeriod(
    new DateTime($startDate),
    new DateInterval('P1D'),
    (new DateTime($endDate))->modify('+1 day')
);
foreach ($period as $dt) $dateRange[] = $dt->format("Y-m-d");


$sql = "
    SELECT TRIM(UPPER(route)) as route, DATE(scanned_at) as trip_date,
           CASE WHEN TIME(scanned_at) < '12:00:00' THEN 'AM' ELSE 'PM' END as shift,
           SUM(CASE 
                   WHEN LOWER(vehicle_type) LIKE '%bus%' THEN 2
                   WHEN LOWER(vehicle_type) LIKE '%van%' THEN 1
                   ELSE 0 
               END) as trip_count
    FROM trip_data
    WHERE DATE(scanned_at) BETWEEN '$startDate' AND '$endDate'
    GROUP BY TRIM(UPPER(route)), trip_date, shift
";
$data = [];
$res = $conn->query($sql);
while ($row = $res->fetch_assoc()) {
    $route = strtoupper($row['route']);
    $date  = $row['trip_date'];
    $shift = $row['shift'];
    $data[$route][$date][$shift] = $row['trip_count'];
}


echo "<table border='1' cellpadding='5' cellspacing='0'>";


echo "<tr style='background:#FFD966;font-weight:bold;'>";
echo "<th rowspan='2'>DESTINATION</th>";
foreach ($dateRange as $d) echo "<th colspan='2'>" . date("M d", strtotime($d)) . "</th>";
echo "<th rowspan='2'>TOTAL</th>";
echo "</tr>";


echo "<tr style='background:#FFD966;font-weight:bold;'>";
foreach ($dateRange as $d) {
    echo "<th>AM</th><th>PM</th>";
}
echo "</tr>";


$grandTotal = 0;
$colTotals = [];
foreach ($dateRange as $d) $colTotals[$d] = ["AM"=>0, "PM"=>0];
$otherTotals = [];
foreach ($dateRange as $d) $otherTotals[$d] = ["AM"=>0,"PM"=>0];


foreach ($destinations as $dest) {
    $key = strtoupper($dest);
    echo "<tr>";
    echo "<td style='background:#d9d9d9;font-weight:bold'>$dest</td>";

    $rowTotal = 0;
    foreach ($dateRange as $d) {
        foreach (["AM","PM"] as $shift) {
            $val = $data[$key][$d][$shift] ?? 0;
            $rowTotal += $val;
            $colTotals[$d][$shift] += $val;

            $style = "text-align:center;";
            if ($val == 0) $style .= "background:#EEE; color:#999;"; 
            elseif ($val <= 5) $style .= "background:#F4CCCC;";
            echo "<td style='$style'>$val</td>";
        }
    }

    $grandTotal += $rowTotal;
    echo "<td style='background:#C6E0B4;font-weight:bold;text-align:center;'>$rowTotal</td>";
    echo "</tr>";
}


foreach ($data as $route=>$days) {
    if (!isset($destSet[$route])) {
        foreach ($dateRange as $d) {
            foreach (["AM","PM"] as $shift) {
                $val = $days[$d][$shift] ?? 0;
                $otherTotals[$d][$shift] += $val;
            }
        }
    }
}


$otherGrand = 0;
$hasOther = false;
foreach ($dateRange as $d) {
    if ($otherTotals[$d]["AM"] > 0 || $otherTotals[$d]["PM"] > 0) {
        $hasOther = true;
        break;
    }
}
if ($hasOther) {
    echo "<tr><td style='background:#fce5cd;font-weight:bold'>OTHER (Unlisted)</td>";
    foreach ($dateRange as $d) {
        $am=$otherTotals[$d]["AM"]; $pm=$otherTotals[$d]["PM"];
        echo "<td style='text-align:center'>$am</td><td style='text-align:center'>$pm</td>";
        $colTotals[$d]["AM"] += $am;
        $colTotals[$d]["PM"] += $pm;
        $otherGrand += $am+$pm;
    }
    $grandTotal += $otherGrand;
    echo "<td style='background:#C6E0B4;font-weight:bold;text-align:center;'>$otherGrand</td></tr>";
}


echo "<tr style='background:#FFD966;font-weight:bold;'>";
echo "<td>TOTAL</td>";
foreach ($dateRange as $d) {
    $am = $colTotals[$d]["AM"];
    $pm = $colTotals[$d]["PM"];
    echo "<td style='text-align:center'>$am</td><td style='text-align:center'>$pm</td>";
}
echo "<td style='background:#93C47D;font-weight:bold;text-align:center;'>$grandTotal</td>";
echo "</tr>";

echo "</table>";

$conn->close();
?>
