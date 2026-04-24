<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);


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


$excelDate = date("Y-m-d"); 
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"cut_off_{$excelDate}.xls\"");
echo "\xEF\xBB\xBF"; 


$day = date("j"); 
$monthStart = date("Y-m-01");
$monthEnd   = date("Y-m-t");

if ($day <= 15) {
    $cutoffStart = $monthStart;
    $cutoffEnd   = date("Y-m-15");
} else {
    $cutoffStart = date("Y-m-16");
    $cutoffEnd   = $monthEnd;
}


$routes = [
  "Palapala","Imus","Walter","Kadiwa","Bayan","Parklane","GMA",
  "Paliparan","Silang Church","Silang Premiere","Langkaan","Monterey",
  "Sunnybrook","Malabon","Tejero","Amadeo","Javalera","Tagaytay","Trece",
  "Hugo Perez","Indang","Naic","Cabuco","Paradahan","Manggahan","Biclatan"
];


function fetchData($conn, $routes, $startDate, $endDate) {
    $sql = "SELECT 
                name, 
                plate, 
                vehicle_type, 
                TRIM(route) as route, 
                status,
                SUM(
                    CASE 
                        WHEN vehicle_type LIKE '%Bus%' THEN 2
                        WHEN vehicle_type LIKE '%Van%' THEN 1
                        ELSE 1
                    END
                ) as trip_count
            FROM trip_data 
            WHERE DATE(scanned_at) BETWEEN '$startDate' AND '$endDate'
            GROUP BY name, plate, vehicle_type, TRIM(route), status";

    $result = $conn->query($sql);
    $data = [];

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rowRoute = ucwords(strtolower($row['route']));
            $key = $row['name'] . " (" . $row['plate'] . ") - " . $row['status'];

            if (!isset($data[$key])) {
                $data[$key] = array_fill_keys($routes, 0);
                $data[$key]['name'] = $row['name'];
                $data[$key]['plate'] = $row['plate'];
                $data[$key]['vehicle_type'] = $row['vehicle_type'];
                $data[$key]['status'] = $row['status'];
                $data[$key]['TOTAL'] = 0;
            }

            if (in_array($rowRoute, $routes)) {
                $data[$key][$rowRoute] += $row['trip_count'];
            }

            $data[$key]['TOTAL'] += $row['trip_count'];
        }
    } else {
        echo "SQL Error: " . $conn->error;
    }
    return $data;
}


$cutoffData = fetchData($conn, $routes, $cutoffStart, $cutoffEnd);


echo "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse:collapse;'>";


echo "<tr style='background:#FFD966; font-weight:bold; text-align:center;'>
        <td colspan='" . (count($routes)+5) . "'>
            " . strtoupper(date("F j", strtotime($cutoffStart))) . " TO " . strtoupper(date("F j, Y", strtotime($cutoffEnd))) . " CUT OFF
        </td>
      </tr>";


echo "<tr style='background:#F2F2F2; font-weight:bold; text-align:center;'>
        <td>DRIVER NAME</td>
        <td>PLATE NUMBER</td>
        <td>VEHICLE TYPE</td>
        <td>STATUS</td>";
foreach ($routes as $r) {
    echo "<td>$r</td>";
}
echo "<td>TOTAL</td></tr>";


$grandTotal = array_fill_keys($routes, 0);
$grandTotal['TOTAL'] = 0;


if (!empty($cutoffData)) {
    foreach ($cutoffData as $row) {
        echo "<tr>";
        echo "<td>{$row['name']}</td>";
        echo "<td>{$row['plate']}</td>";
        echo "<td>{$row['vehicle_type']}</td>";
        echo "<td>{$row['status']}</td>";
        foreach ($routes as $r) {
            $value = $row[$r] ?? 0;
            echo "<td style='text-align:center;'>$value</td>";
            $grandTotal[$r] += $value;
        }
        echo "<td style='text-align:center;'>{$row['TOTAL']}</td>";
        $grandTotal['TOTAL'] += $row['TOTAL'];
        echo "</tr>";
    }

   
    echo "<tr style='font-weight:bold; background:#f2f2f2; text-align:center;'>
            <td colspan='4'>GRAND TOTAL</td>";
    foreach ($routes as $r) {
        echo "<td>{$grandTotal[$r]}</td>";
    }
    echo "<td>{$grandTotal['TOTAL']}</td></tr>";

} else {
    echo "<tr><td colspan='" . (count($routes)+5) . "' style='text-align:center;'>No trips recorded for cutoff period</td></tr>";
}

echo "</table>";

$conn->close();
?>
