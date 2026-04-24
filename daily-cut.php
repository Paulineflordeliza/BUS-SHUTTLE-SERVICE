<?php

// ================== SETTINGS ==================
ini_set('display_errors', 0);
error_reporting(0);

date_default_timezone_set('Asia/Manila');

// Start output buffer
ob_start();

// ================== GET DATE INPUT ==================
$selectedDate = isset($_GET['date']) ? $_GET['date'] : null;

// ================== DB CONNECTION ==================
$conn = new mysqli(
    "localhost",
    "u963598864_importantdata",
    "u963598864_Importantdata",
    "u963598864_importantdata"
);

if ($conn->connect_error) {
    die("Database connection failed");
}

// ================== ROUTES ==================
$routes = [
    "PalaPala","Imus","Walter","Kadiwa","Bayan","Parklane","GMA","Paliparan",
    "Silang Church","Silang Premiere","Langkaan","Monterey","Sunnybrook","Malabon",
    "Tejero","Amadeo","Javalera","Tagaytay","Trece","Hugo Perez","Indang","Naic",
    "Cabuco","Paradahan","Manggahan","Biclatan"
];

// ================== CUT OFF ==================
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

// ================== FILE INFO ==================
$excelDate = $selectedDate ?? date("Y-m-d");

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Daily_cut_report_{$excelDate}.xls");
header("Content-Transfer-Encoding: binary");
header("Pragma: no-cache");
header("Expires: 0");

// ================== FETCH DATA FUNCTION ==================
function fetchData($conn, $routes, $startDate, $endDate)
{
    $sql = "
        SELECT name, plate, vehicle_type, route,
        SUM(
            CASE 
                WHEN LOWER(vehicle_type) = 'van' THEN 1
                WHEN LOWER(vehicle_type) = 'bus' THEN 2
                ELSE 0
            END
        ) AS trip_count
        FROM trip_data
        WHERE DATE(scanned_at) BETWEEN ? AND ?
        GROUP BY name, plate, vehicle_type, route
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $startDate, $endDate);
    $stmt->execute();

    $result = $stmt->get_result();

    $data = [];
    $routeMap = [];
    foreach ($routes as $r) $routeMap[strtolower($r)] = $r;

    while ($row = $result->fetch_assoc()) {
        $key = $row['name'] . " (" . $row['plate'] . ")";
        if (!isset($data[$key])) {
            $data[$key] = array_fill_keys($routes, 0);
            $data[$key]['name'] = $row['name'];
            $data[$key]['plate'] = $row['plate'];
            $data[$key]['vehicle_type'] = $row['vehicle_type'];
            $data[$key]['TOTAL'] = 0;
        }

        $route = strtolower(trim($row['route']));
        if (isset($routeMap[$route])) {
            $real = $routeMap[$route];
            $data[$key][$real] += $row['trip_count'];
        }

        $data[$key]['TOTAL'] += $row['trip_count'];
    }

    return $data;
}

// ================== RENDER TABLE ==================
function renderTable($title, $routes, $data)
{
    $bg = (stripos($title, "CUT OFF") !== false) ? "#FFD966" : "#1F4E78";
    $txt = (stripos($title, "CUT OFF") !== false) ? "#000" : "#fff";

    echo "<tr style='background:$bg;color:$txt;font-weight:bold;text-align:center;'>
            <td colspan='" . (count($routes)+4) . "'>$title</td>
          </tr>";

    echo "<tr style='background:#f2f2f2;font-weight:bold;text-align:center;'>
            <td>DRIVER</td>
            <td>PLATE</td>
            <td>TYPE</td>";
    foreach ($routes as $r) echo "<td>$r</td>";
    echo "<td>TOTAL</td></tr>";

    $grand = array_fill_keys($routes, 0);
    $grand['TOTAL'] = 0;

    if ($data) {
        foreach ($data as $row) {
            echo "<tr>
                <td>{$row['name']}</td>
                <td>{$row['plate']}</td>
                <td>{$row['vehicle_type']}</td>";

            foreach ($routes as $r) {
                $v = $row[$r] ?? 0;
                echo "<td align='center'>$v</td>";
                $grand[$r] += $v;
            }

            echo "<td align='center'>{$row['TOTAL']}</td></tr>";
            $grand['TOTAL'] += $row['TOTAL'];
        }

        echo "<tr style='font-weight:bold;background:#f2f2f2;text-align:center;'>
                <td colspan='3'>GRAND TOTAL</td>";
        foreach ($routes as $r) echo "<td>{$grand[$r]}</td>";
        echo "<td>{$grand['TOTAL']}</td></tr>";
    } else {
        echo "<tr>
                <td colspan='" . (count($routes)+4) . "' align='center'>No Data</td>
              </tr>";
    }
}

// ================== CLEAR BUFFER ==================
ob_clean();
flush();

// ================== OUTPUT ==================
echo "<table border='1' cellpadding='5' cellspacing='0'
      style='border-collapse:collapse;font-family:Calibri;font-size:11pt;'>";

// ===== If user selected a date, show only that day =====
if ($selectedDate) {
    $daily = fetchData($conn, $routes, $selectedDate, $selectedDate);
    renderTable(
        "DAILY ROUTE - " . strtoupper(date("F j, Y", strtotime($selectedDate))),
        $routes,
        $daily
    );

// ===== Otherwise, show the full cutoff period =====
} else {
    // Daily Reports in the cutoff
    $period = new DatePeriod(
        new DateTime($cutoffStart),
        new DateInterval('P1D'),
        (new DateTime($cutoffEnd))->modify('+1 day')
    );

    foreach ($period as $d) {
        $date = $d->format("Y-m-d");
        $daily = fetchData($conn, $routes, $date, $date);
        renderTable(
            "DAILY ROUTE - " . strtoupper(date("F j, Y", strtotime($date))),
            $routes,
            $daily
        );
        echo "<tr><td colspan='" . (count($routes)+4) . "' height='15'></td></tr>";
    }

    // Cutoff Report
    $cutoff = fetchData($conn, $routes, $cutoffStart, $cutoffEnd);
    renderTable(
        strtoupper(date("F j", strtotime($cutoffStart))) . 
        " TO " . 
        strtoupper(date("F j, Y", strtotime($cutoffEnd))) . 
        " CUT OFF",
        $routes,
        $cutoff
    );
}

echo "</table>";

$conn->close();
exit;
?>