
<?php
session_start();

// ---------------- ACCESS CONTROL ----------------
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'subadmin') {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];

// ---------------- DB CONNECTION ----------------
$host = 'localhost';
$db   = 'u963598864_importantdata';
$user = 'u963598864_importantdata';
$pass = 'u963598864_Importantdata';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ---------------- REMOVE SELECTED ----------------
if (isset($_POST['remove_selected'])) {
    if (!empty($_POST['selected_ids'])) {
        $ids = implode(",", array_map('intval', $_POST['selected_ids']));
        $conn->query("DELETE FROM vehicle_count WHERE id IN ($ids)");
        header("Location: ?page=vehicle_count");
        exit();
    }
}

// ---------------- CSV EXPORT ----------------
if (isset($_GET['export'])) {
    $period = $_GET['export'];
    $filename = "vehicle_count_" . strtoupper($period) . ".csv";

    $sql = "SELECT * FROM vehicle_count";
    $result = $conn->query($sql);

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Driver Name', 'Plate', 'Vehicle Type', 'Route', 'Status', 'Count', 'Scanned At', 'factory1_count', 'factory2_count']);

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $time = date('H:i', strtotime($row['scanned_at']));
            if ($period === 'am' && $time < '12:00') {
                fputcsv($output, [
                    $row['id'], $row['name'], $row['plate'], $row['vehicle_type'], $row['route'],
                    $row['status'], $row['count'], $row['scanned_at'], $row['factory1_count'], $row['factory2_count']
                ]);
            }
            if ($period === 'pm' && $time >= '12:00') {
                fputcsv($output, [
                    $row['id'], $row['name'], $row['plate'], $row['vehicle_type'], $row['route'],
                    $row['status'], $row['count'], $row['scanned_at'], $row['factory1_count'], $row['factory2_count']
                ]);
            }
        }
    }
    fclose($output);
    exit();
}

// ---------------- PAGE ROUTING ----------------
$page = isset($_GET['page']) ? $_GET['page'] : 'reports';

// ---------------- INITIALIZE VARIABLES ----------------
$trips = [];
$vehicles = [];
$vtJson = $routeJson = $labelsJson = $trendJson = '[]';
$vehicleTypeTable = $routeTable = [];
$totalTrips = $totalVehicles = $factory1Total = $factory2Total = $factoryTotal = 0;
$where = ""; // always define $where

// ---------------- REPORTS ----------------
if ($page === 'reports') {
    $sql = "SELECT id, name, plate, vehicle_type, route, status, count, scanned_at,
            IFNULL(factory1_count,0) AS factory1_count,
            IFNULL(factory2_count,0) AS factory2_count 
            FROM trip_data ORDER BY scanned_at DESC";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $trips[] = $row;
        }
    }
}

// ---------------- VEHICLE COUNT ----------------
elseif ($page === 'vehicle_count') {
    $sql = "SELECT id, name, plate, vehicle_type, route, status, count, scanned_at,
            IFNULL(factory1_count,0) AS factory1_count,
            IFNULL(factory2_count,0) AS factory2_count 
            FROM vehicle_count ORDER BY vehicle_type ASC";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $vehicles[] = $row;
        }
    }
}

// ---------------- ANALYTICS ----------------
elseif ($page === 'analytics') {
    $period = isset($_GET['period']) ? $_GET['period'] : 'all';
    $from = $to = null;

    if (!empty($_GET['from']) && !empty($_GET['to'])) {
        $from = $_GET['from'] . ' 00:00:00';
        $to = $_GET['to'] . ' 23:59:59';
    } else {
        $today = new DateTime('now');
        switch ($period) {
            case 'today':
                $from = $today->format('Y-m-d') . ' 00:00:00';
                $to = $today->format('Y-m-d') . ' 23:59:59';
                break;
            case 'week':
                $monday = clone $today;
                $monday->modify('monday this week');
                $from = $monday->format('Y-m-d') . ' 00:00:00';
                $to = $today->format('Y-m-d') . ' 23:59:59';
                break;
            case 'month':
                $first = new DateTime('first day of this month');
                $from = $first->format('Y-m-d') . ' 00:00:00';
                $to = $today->format('Y-m-d') . ' 23:59:59';
                break;
            default:
                $from = $to = null;
                break;
        }
    }

    if ($from && $to) {
        $sfrom = $conn->real_escape_string($from);
        $sto   = $conn->real_escape_string($to);
        $where = "WHERE scanned_at BETWEEN '$sfrom' AND '$sto'";
    }

    // ----- TOTALS -----
    $r = $conn->query("SELECT COUNT(*) AS total FROM trip_data $where");
    $totalTrips = ($r && $r->num_rows) ? (int)$r->fetch_assoc()['total'] : 0;

    $condition = $where ? "$where AND (vehicle_type='Van' OR vehicle_type='Bus')" : "WHERE (vehicle_type='Van' OR vehicle_type='Bus')";
    $r = $conn->query("SELECT COUNT(*) AS total FROM trip_data $condition");
    $totalVehicles = ($r && $r->num_rows) ? (int)$r->fetch_assoc()['total'] : 0;

    $r = $conn->query("SELECT SUM(IFNULL(factory1_count,0)) AS f1, SUM(IFNULL(factory2_count,0)) AS f2 FROM trip_data $where");
    if ($r && $r->num_rows) {
        $row = $r->fetch_assoc();
        $factory1Total = (int)$row['f1'];
        $factory2Total = (int)$row['f2'];
    }
    $factoryTotal = $factory1Total + $factory2Total;
    
    
    // ----- TOTAL INCOMING & OUTGOING -----
$r = $conn->query("
    SELECT 
        SUM(CASE WHEN status='Incoming' THEN 1 ELSE 0 END) AS incoming,
        SUM(CASE WHEN status='Outgoing' THEN 1 ELSE 0 END) AS outgoing
    FROM trip_data $where
");

if ($r && $r->num_rows > 0) {
    $row = $r->fetch_assoc();
    $totalIncoming = (int)$row['incoming'];
    $totalOutgoing = (int)$row['outgoing'];
} else {
    $totalIncoming = 0;
    $totalOutgoing = 0;
}

// ----- DRIVER TRIPS BY SCHEDULE -----
$driverTrips = [];

$sql = "
SELECT 
    name,

    SUM(CASE WHEN status='Incoming' AND TIME(scanned_at) BETWEEN '03:00:00' AND '06:10:00' THEN 1 ELSE 0 END) AS incoming_am1,
    SUM(CASE WHEN status='Incoming' AND TIME(scanned_at) BETWEEN '06:11:00' AND '09:00:00' THEN 1 ELSE 0 END) AS incoming_am2,

    SUM(CASE WHEN status='Outgoing' AND TIME(scanned_at) BETWEEN '03:30:00' AND '04:30:00' THEN 1 ELSE 0 END) AS outgoing_am1,
    SUM(CASE WHEN status='Outgoing' AND TIME(scanned_at) BETWEEN '05:00:00' AND '06:00:00' THEN 1 ELSE 0 END) AS outgoing_am2,
    SUM(CASE WHEN status='Outgoing' AND TIME(scanned_at) BETWEEN '06:00:01' AND '07:30:00' THEN 1 ELSE 0 END) AS outgoing_am3,
    SUM(CASE WHEN status='Outgoing' AND TIME(scanned_at) BETWEEN '07:31:00' AND '08:15:00' THEN 1 ELSE 0 END) AS outgoing_am4,
    SUM(CASE WHEN status='Outgoing' AND TIME(scanned_at) BETWEEN '08:16:00' AND '09:00:00' THEN 1 ELSE 0 END) AS outgoing_am5,
    SUM(CASE WHEN status='Outgoing' AND TIME(scanned_at) BETWEEN '09:01:00' AND '11:59:00' THEN 1 ELSE 0 END) AS outgoing_am6,

    SUM(CASE WHEN status='Incoming' AND TIME(scanned_at) BETWEEN '15:00:00' AND '18:30:00' THEN 1 ELSE 0 END) AS incoming_pm1,
    SUM(CASE WHEN status='Incoming' AND TIME(scanned_at) BETWEEN '18:31:00' AND '21:00:00' THEN 1 ELSE 0 END) AS incoming_pm2,

    SUM(CASE WHEN status='Outgoing' AND TIME(scanned_at) BETWEEN '15:30:00' AND '16:30:00' THEN 1 ELSE 0 END) AS outgoing_pm1,
    SUM(CASE WHEN status='Outgoing' AND TIME(scanned_at) BETWEEN '17:00:00' AND '18:00:00' THEN 1 ELSE 0 END) AS outgoing_pm2,
    SUM(CASE WHEN status='Outgoing' AND TIME(scanned_at) BETWEEN '18:00:01' AND '19:30:00' THEN 1 ELSE 0 END) AS outgoing_pm3,
    SUM(CASE WHEN status='Outgoing' AND TIME(scanned_at) BETWEEN '19:35:00' AND '20:15:00' THEN 1 ELSE 0 END) AS outgoing_pm4,
    SUM(CASE WHEN status='Outgoing' AND TIME(scanned_at) BETWEEN '20:16:00' AND '21:00:00' THEN 1 ELSE 0 END) AS outgoing_pm5,

    COUNT(*) AS total_trips

FROM trip_data
$where
GROUP BY name
ORDER BY total_trips DESC
";

$r = $conn->query($sql);

if ($r && $r->num_rows > 0) {
    while ($row = $r->fetch_assoc()) {
        $driverTrips[] = $row;
    }
}
    
    

    // ----- DISTRIBUTIONS -----
    $vtArr = [];
    $r = $conn->query("SELECT vehicle_type, COUNT(*) AS total FROM trip_data $condition GROUP BY vehicle_type");
    if ($r) while ($row = $r->fetch_assoc()) $vtArr[] = $row;

    $routeArr = [];
    $r = $conn->query("SELECT route, COUNT(*) AS total FROM trip_data $where GROUP BY route");
    if ($r) while ($row = $r->fetch_assoc()) $routeArr[] = $row;

    // ----- REGULAR VS SPECIAL -----
    $regularRoutes = ["PALAPALA","MALABON","AMADEO","JAVALERA","TRECE","MANGGAHAN"];
    $regularTrips = $specialTrips = 0;
    foreach ($routeArr as $row) {
        if (in_array(strtoupper($row['route']), $regularRoutes)) $regularTrips += (int)$row['total'];
        else $specialTrips += (int)$row['total'];
    }

    // ----- DAILY TREND -----
    $labels = $data_trend = [];
    if ($period === 'today') {
        $ts = $conn->real_escape_string(date('Y-m-d 00:00:00'));
        $te = $conn->real_escape_string(date('Y-m-d 23:59:59'));
        $labels[] = date('Y-m-d');
        $rDay = $conn->query("SELECT COUNT(*) AS total FROM trip_data WHERE scanned_at BETWEEN '$ts' AND '$te' AND (vehicle_type='Van' OR vehicle_type='Bus')");
        $data_trend[] = ($rDay && $rDay->num_rows) ? (int)$rDay->fetch_assoc()['total'] : 0;
    } else {
        $trendDays = ($period === 'week') ? 7 : 30;
        $startDT = $from ? new DateTime($from) : (new DateTime('now'))->modify("-" . ($trendDays-1) . " days");
        $endDT = $to ? new DateTime($to) : new DateTime('now');
        $iter = clone $startDT;
        while ($iter <= $endDT) {
            $dayStart = $conn->real_escape_string($iter->format('Y-m-d 00:00:00'));
            $dayEnd   = $conn->real_escape_string($iter->format('Y-m-d 23:59:59'));
            $labels[] = $iter->format('Y-m-d');
            $rDay = $conn->query("SELECT COUNT(*) AS total FROM trip_data WHERE scanned_at BETWEEN '$dayStart' AND '$dayEnd' AND (vehicle_type='Van' OR vehicle_type='Bus')");
            $data_trend[] = ($rDay && $rDay->num_rows) ? (int)$rDay->fetch_assoc()['total'] : 0;
            $iter->modify('+1 day');
        }
    }

    // ----- JSON OUTPUT -----
    $vtJson = json_encode($vtArr);
    $routeJson = json_encode($routeArr);
    $labelsJson = json_encode($labels);
    $trendJson = json_encode($data_trend);
    $vehicleTypeTable = $vtArr;
    $routeTable = $routeArr;
}

// ---------------- COMBINED ROUTE/VEHICLE BREAKDOWN ----------------
$combinedTable = [];
$sql = "SELECT route,
               SUM(CASE WHEN vehicle_type='Bus' THEN 1 ELSE 0 END) AS bus_count,
               SUM(CASE WHEN vehicle_type='Van' THEN 1 ELSE 0 END) AS van_count
        FROM trip_data
        $where
        GROUP BY route
        ORDER BY route ASC";

$result = $conn->query($sql);
$grandBus = 0;
$grandVan = 0;
$grandTotal = 0;

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $row['total'] = (int)$row['bus_count'] + (int)$row['van_count'];
        $grandBus += (int)$row['bus_count'];
        $grandVan += (int)$row['van_count'];
        $grandTotal += $row['total'];
        $combinedTable[] = $row;
    }
}

// Add Grand Total row
$combinedTable[] = [
    'route' => 'Grand Total',
    'bus_count' => $grandBus,
    'van_count' => $grandVan,
    'total' => $grandTotal
];

// ---------------- CLOSE CONNECTION ----------------
$conn->close();
?>

<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Sub Admin</title>
<style>
/* ===== GLOBAL RESET ===== */
* {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
  font-family: 'Poppins', sans-serif;
}

body {
  display: flex;
  height: 100vh;
  background: linear-gradient(rgba(13,24,63,0.85), rgba(13,24,63,0.85)), 
              url('bus-bg.jpg') center fixed;
  background-size: cover;
  color: white;
  overflow: hidden;
}

/* ===== COLOR SYSTEM ===== */
:root {
  --primary-navy: #0d183f;
  --accent-blue: #4ba3ff;
  --accent-red: #ff4b4b;
  --glass: rgba(255,255,255,0.08);
}

/* ===== SIDEBAR ===== */
.sidebar {
  width: 260px;
  background: var(--primary-navy);
  height: 100vh;
  position: fixed;
  left: 0;
  top: 0;
  padding-top: 90px;
  transform: translateX(-100%);
  transition: 0.3s;
  border-right: 1px solid rgba(255,255,255,0.08);
  z-index: 1000;
  overflow-y: auto;
}

body.sidebar-open .sidebar {
  transform: translateX(0);
}

/* ===== PROFILE ===== */
.profile {
  background: rgba(255,255,255,0.06);
  padding: 12px;
  margin: 0 15px 25px;
  border-radius: 10px;
  font-weight: 600;
}

/* ===== NAVIGATION ===== */
.nav-link {
  display: flex;
  align-items: center;
  padding: 16px 25px;
  color: rgba(255,255,255,0.6);
  font-size: 15px;
  text-decoration: none;
  border-left: 4px solid transparent;
  transition: 0.25s;
  cursor: pointer;
}

.nav-link:hover {
  background: rgba(255,255,255,0.05);
  color: white;
  border-left: 4px solid var(--accent-blue);
}

.nav-link.active {
  background: rgba(255,255,255,0.07);
  border-left: 4px solid var(--accent-blue);
  color: white;
}

/* ===== HAMBURGER ===== */
.hamburger {
  position: fixed;
  top: 15px;
  left: 15px;
  width: 48px;
  height: 48px;
  border-radius: 50%;
  background: var(--accent-blue);
  border: none;
  cursor: pointer;
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  gap: 5px;
  z-index: 2000;
}

.hamburger span {
  width: 20px;
  height: 3px;
  background: white;
  border-radius: 2px;
}

/* ===== MAIN CONTENT ===== */
.main-content {
  flex: 1;
  margin-left: 260px;
  padding: 35px;
  overflow-y: auto;
  transition: 0.3s;
}

body:not(.sidebar-open) .main-content {
  margin-left: 0;
}

/* ===== HEADER ===== */


/* ===== SEARCH BAR ===== */


/* ===== GLASS TABLE ===== */







/* ===== DASHBOARD ANALYTICS CARDS ===== */
.analytics-cards {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); /* at least 200px, fill row */
  gap: 18px; /* spacing between cards */
  margin-top: 24px;
}

.card {
  background: var(--glass);
  backdrop-filter: blur(10px);
  border-radius: 16px;
  padding: 20px;
  border: 1px solid rgba(255, 255, 255, 0.1);
  min-height: 120px;
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  text-align: center;
  transition: 0.25s;
}

.card:hover {
  transform: translateY(-5px);
}

.small {
  font-size: 14px;
  color: rgba(255, 255, 255, 0.6);
  margin-bottom: 8px;
}

.big {
  font-size: 28px;
  color: #fff;
  font-weight: bold;
}



/* ===== MOBILE RESPONSIVE ===== */
@media(max-width:768px) {
  .main-content {
    margin-left: 0;
    padding: 25px;
  }

  body.sidebar-open .main-content {
    margin-left: 260px;
  }

  .analytics-cards {
    flex-direction: column;
  }

  .charts-container {
    flex-direction: column;
  }

  .chart-card {
    flex: 1 1 100%;
  }
}

.chart-section {
  display: flex;
  flex-wrap: wrap;     /* allows charts to move to next row on small screens */
  gap: 12px;           /* spacing between charts */
}

.chart-block {
  flex: 0 0 700px;      /* default width */
  max-width: 90%;        /* never exceed 90% of parent */
  min-width: 300px;      /* never shrink too small */
  height: 500px;
  background: rgba(255, 255, 255, 0.8);
  border-radius: 12px;
  padding: 10px;
}
.chart-section {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-top: 50px; /* push all charts down by 50px */
}

.vehicle-type-chart {
  width: 400px;   /* total container width */
  height: 500px;  /* container height */
  display: flex;  /* allows chart to fit neatly */
}

.vehicle-type-chart h3 {
  text-align: center;  /* center the title */
  margin-bottom: 10px;
  font-size: 18px;
  color: #333;
}



/**** special trip and regular */

.analytics-cards {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 400px)); /* width: 300–400px */
  gap: 18px;
  margin-top: 50px;
}

.regular-card,
.special-card {
  min-height: 140px;   /* keep shorter than width to be rectangular */
  padding: 20px;
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: flex-start; /* optional: align content to left */
  text-align: left;
}

/* ===== Table Card & Chart Matching Analytics Cards ===== */


/* Scrollable table inside card */
.table-card .table-wrapper.scrollable {
  flex: 1;
  overflow-y: auto;
}

/* Table styling */
.table-card table {
  width: 100%;
  border-collapse: collapse;
}

/* Table headers and cells */
.table-card th,
.table-card td {
  padding: 10px 14px;
  text-align: left;
  color: #000; /* adjust for readability */
}





.
/* ===== MOBILE RESPONSIVE DESIGN ===== */
@media (max-width: 768px) {

  body {
    flex-direction: column;
    overflow-x: hidden;
  }

  /* Sidebar */
  .sidebar {
    width: 220px;
  }

  /* Main content */
  .main-content {
    margin-left: 0;
    padding: 15px;
  }

  /* Header */
 

  /* Search bars */
  .search-bar {
    width: 100%;
    max-width: 100%;
  }

  .search-bar input {
    font-size: 14px;
  }

  /* Tables */
  .table-wrapper {
    max-height: 350px;
    overflow-x: auto;
  }

  table {
    font-size: 13px;
  }

  th, td {
    padding: 8px;
  }

  /* Analytics cards */
  .analytics-cards {
    grid-template-columns: 1fr;
  }

  .card {
    width: 100%;
  }

  /* Charts stack vertically */
  .chart-section {
    flex-direction: column;
    gap: 20px;
  }

  .chart-block {
    width: 100%;
    height: 300px;
  }

  .vehicle-type-chart {
    width: 100%;
    height: 300px;
  }

  /* Table cards */
  .table-card {
    width: 100%;
  }

  /* Buttons wrap */
  .db-buttons,
  .table-actions {
    flex-direction: column;
    width: 100%;
  }

  .action-btn,
  .action-button {
    width: 100%;
    text-align: center;
  }

}


/* Common wrapper styling for scrollable tables */
.table-wrapper {
  max-height: 500px;        /* scroll height */
  overflow-y: auto;         /* vertical scroll */
  overflow-x: auto;         /* horizontal scroll if table is wide */
  display: block;           /* ensures max-height works */
  background: transparent;  /* keep transparent */
  border: none;             /* no border */
}

/* Table full width */
.table-wrapper table {
  width: 100%;
  border-collapse: collapse;
  display: table;           /* important for proper layout */
}

/* Table cells */
.table-wrapper th,
.table-wrapper td {
  padding: 8px 12px;
  text-align: left;
  border-bottom: 1px solid rgba(255,255,255,0.1);
  white-space: nowrap;      /* prevents wrapping, allows horizontal scroll */
}

/* Sticky headers */
.table-wrapper th {
  position: sticky;
  top: 0;
  background: rgba(0,0,0,0.2); /* semi-transparent */
  z-index: 2;
}

/* Optional subtle scrollbars */
.table-wrapper::-webkit-scrollbar {
  width: 6px;   /* vertical */
  height: 6px;  /* horizontal */
}

.table-wrapper::-webkit-scrollbar-thumb {
  background-color: rgba(255,255,255,0.2);
  border-radius: 3px;
}

.table-wrapper::-webkit-scrollbar-track {
  background: transparent;
}

/* ===== EXPANDED TABLE DESIGN ===== */
/* ===== Table Wrapper Adjustment ===== */











.logo-container{
position:absolute;
top:40px;
right:40px;
width:180px;
height:180px;
border-radius:50%;
border:2px solid rgba(255,255,255,0.7);
background:rgba(255,255,255,0.1);
backdrop-filter:blur(10px);
display:flex;
align-items:center;
justify-content:center;
box-shadow:0 8px 32px rgba(0,0,0,0.4);
padding:15px;
}

.logo-container img{
width:90%;
filter:brightness(0) invert(1);
object-fit:contain;
}
form#reportsForm {
            max-width: 1400px;
            width: 95%;
            margin: 30px auto;
            padding: 30px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.2);
        }

        /* --- REPORT NAME --- */
        .report-header {
            margin-bottom: 25px;
            text-align: left;
        }

        .report-header h2 {
            margin: 0;
            color: #fff;
            font-size: 28px;
            font-weight: 600;
        }

        /* --- SEARCH BARS --- */
        .search-bar {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            gap: 12px;
        }

        .search-bar input[type="text"],
        .search-bar input[type="date"] {
            flex: 1;
            padding: 12px 16px;
            border-radius: 15px;
            border: 1px solid rgba(255,255,255,0.3);
            background: rgba(255, 255, 255, 0.15);
            color: #fff;
            font-size: 15px;
            backdrop-filter: blur(8px);
        }

        .search-bar button {
            padding: 12px 20px;
            border: none;
            border-radius: 15px;
            cursor: pointer;
            font-size: 15px;
            color: #fff;
            background: rgba(74, 144, 226, 0.6);
            backdrop-filter: blur(8px);
        }

        .search-bar .btn-danger {
            background: rgba(231, 76, 60, 0.6);
        }

        /* --- TABLE STYLING --- */
        .table-wrapper {
            overflow-x: auto;
            max-height: 550px; 
            overflow-y: auto;
            margin-bottom: 25px;
            border-radius: 15px;
            border: 1px solid rgba(255,255,255,0.1);
        }

        .table-wrapper::-webkit-scrollbar {
            width: 8px;
        }
        .table-wrapper::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 10px;
        }

        #reportsTable {
            width: 100%;
            border-collapse: collapse;
            font-size: 15px;
            text-align: left;
            color: #fff;
        }

        #reportsTable thead {
            position: sticky;
            top: 0;
            z-index: 10;
            background: rgba(74, 144, 226, 0.8);
            backdrop-filter: blur(10px);
        }

        #reportsTable th,
        #reportsTable td {
            padding: 16px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        /* --- NAVIGATION BUTTONS (CENTERED) --- */
        .db-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: center; /* Centers the buttons */
            margin-top: 10px;
        }

        .action-btn {
            background: rgba(74, 144, 226, 0.6);
            color: #fff;
            padding: 12px 22px;
            border-radius: 15px;
            border: none;
            cursor: pointer;
            font-size: 15px;
            font-weight: 500;
            text-decoration: none; /* Removes underline */
            display: inline-block;
            transition: 0.3s;
            backdrop-filter: blur(8px);
        }

        .action-btn:hover {
            background: rgba(74, 144, 226, 0.9);
            transform: translateY(-2px);
            text-decoration: none; /* Ensures no underline on hover */
        }
        
        
        
        
        
        
        
        
        
        
        
        
        
     #vehicleForm {
            max-width: 1400px;
            width: 95%;
            margin: 30px auto;
            padding: 30px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.2);
            color: #fff;
        }

        /* --- REPORT NAME --- */
        .report-header {
            margin-bottom: 25px;
            text-align: left;
        }
        .report-header h2 {
            margin: 0;
            font-size: 28px;
            font-weight: 600;
            color: #fff;
        }

        /* --- SEARCH BARS --- */
        .search-bar {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            gap: 10px;
        }
        .search-bar input {
            flex: 1;
            padding: 12px 14px;
            border-radius: 15px;
            border: 1px solid rgba(255,255,255,0.3);
            background: rgba(255, 255, 255, 0.15);
            color: #fff;
            font-size: 15px;
            backdrop-filter: blur(8px);
        }
        .search-bar button {
            padding: 10px 18px;
            border: none;
            border-radius: 15px;
            cursor: pointer;
            background: rgba(231, 76, 60, 0.6);
            color: #fff;
            transition: 0.3s;
        }

        /* --- TABLE RESIZING & STYLING --- */
        .table-wrapper {
            overflow-x: auto;
            max-height: 550px; /* Resized height */
            overflow-y: auto;
            margin-bottom: 25px;
            border-radius: 15px;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .table-wrapper::-webkit-scrollbar { width: 8px; }
        .table-wrapper::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 10px; }

        #vehicleTable {
            width: 100%;
            border-collapse: collapse;
            font-size: 15px;
            text-align: left;
        }
        #vehicleTable thead {
            position: sticky;
            top: 0;
            z-index: 10;
            background: rgba(74, 144, 226, 0.8);
            backdrop-filter: blur(10px);
        }
        #vehicleTable th, #vehicleTable td {
            padding: 16px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        #vehicleTable tbody tr:hover { background: rgba(255,255,255,0.1); }

        /* --- CENTERED BUTTONS --- */
        .table-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: center; /* Centered */
            margin-top: 10px;
        }
        .action-btn, .action-button {
            background: rgba(74, 144, 226, 0.6);
            color: #fff;
            padding: 12px 22px;
            border-radius: 15px;
            border: none;
            cursor: pointer;
            font-size: 15px;
            text-decoration: none; /* No underline */
            display: inline-block;
            transition: 0.3s;
            backdrop-filter: blur(8px);
        }
        .action-btn:hover, .action-button:hover {
            background: rgba(74, 144, 226, 0.9);
            transform: translateY(-2px);
            text-decoration: none;
        }   
        
        
        
        
        
        /* Container for the Summary Card */
        .table-card {
            max-width: 1400px;
            width: 95%;
            margin: 30px auto;
            padding: 25px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.2);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* Centered Header */
        .table-card h4 {
            margin: 0 0 20px 0;
            color: #fff;
            font-size: 24px;
            font-weight: 600;
            text-align: center;
            letter-spacing: 1px;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }

        /* Resized Scrollable Wrapper with White Background */
        .table-wrapper.scrollable {
            overflow-x: auto;
            max-height: 450px; /* Resized height */
            overflow-y: auto;
            border-radius: 15px;
            background: rgba(255, 255, 255, 0.95); /* White "Inside" */
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: inset 0 0 10px rgba(0,0,0,0.05);
        }

        /* Table Styling */
        .table-card table {
            width: 100%;
            border-collapse: collapse;
            font-size: 15px;
            text-align: left;
            color: #2c3e50; /* Dark text for the white background */
        }

        /* Sticky Blue Header */
        .table-card thead {
            position: sticky;
            top: 0;
            z-index: 10;
            background: #4a90e2; /* Solid brand blue */
            color: #ffffff;
        }

        .table-card th {
            padding: 18px 20px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 0.5px;
        }

        .table-card td {
            padding: 16px 20px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        /* Center numbers for better summary visualization */
        .table-card td:not(:first-child), 
        .table-card th:not(:first-child) {
            text-align: center;
        }

        /* Row interactions */
        .table-card tbody tr:nth-child(even) {
            background: rgba(0, 0, 0, 0.02);
        }

        .table-card tbody tr:hover {
            background: rgba(74, 144, 226, 0.08);
            transition: background 0.2s ease;
        }

        /* Scrollbar Styling */
        .table-wrapper.scrollable::-webkit-scrollbar {
            width: 8px;
        }
        .table-wrapper.scrollable::-webkit-scrollbar-track {
            background: transparent;
        }
        .table-wrapper.scrollable::-webkit-scrollbar-thumb {
            background: rgba(74, 144, 226, 0.5);
            border-radius: 10px;
        }
        
</style>
</head>
<body>

<!-- Hamburger Button -->
<button id="hamburgerBtn" class="hamburger" onclick="toggleSidebar()">
  <span></span>
  <span></span>
  <span></span>
</button>

<div class="sidebar">
  <div class="profile"><?= htmlspecialchars($username) ?></div>

  <a class="nav-link reports <?= ($page === 'reports') ? 'active' : '' ?>" href="?page=reports">Reports</a>
  <a class="nav-link vehicle-count <?= ($page === 'vehicle_count') ? 'active' : '' ?>" href="?page=vehicle_count">Vehicle Count</a>
  <a class="nav-link analytics <?= ($page === 'analytics') ? 'active' : '' ?>" href="?page=analytics">Data Analytics</a>
  <a class="nav-link newpage <?= ($page === 'newpage') ? 'active' : '' ?>" href="driver_locations.php">GPS</a>


</a>
  <a class="nav-link logout" href="logout.php" onclick="return confirmLogout(event)">Log Out</a>
</div>

<!-- Main Content -->
<div class="main-content">
 <div class="logo-container">
<img src="NEW_DESIGNS.png" alt="Lucita A Agdon Shuttle Service">
</div>
   

  <?php if($page === 'reports'): ?>
    <form method="POST" id="reportsForm">
        <div class="report-header">
        <h2>Reports</h2>
        <p></p>
    </div>

      <!-- Search Bar -->
      <div class="search-bar">
        <input type="text" placeholder="Search..." id="searchInput" onkeyup="searchTable()" />
        <button type="button" onclick="document.getElementById('searchInput').value=''; searchTable();">&#10006;</button>
      </div>
      
      
      <div class="search-bar">
  <input type="date" id="filterDate" />
  <button type="button" class="action-btn" onclick="filterByDate()">Filter</button>
  <button type="button" class="action-btn" onclick="clearDateFilter()">Clear</button>
</div>


      <!-- Table -->
      <div class="table-wrapper">
        <table id="reportsTable">
          <thead>
            <tr>
              <th>Select</th>
              <th>ID</th>
              <th>Driver Name</th>
              <th>Plate Number</th>
              <th>Route</th>
              <th>Status</th>
              <th>Date Time</th>
              <th>Vehicle</th>
              <th>Count</th>
            </tr>
          </thead>
          <tbody>
            <?php if(!empty($trips)): ?>
              <?php foreach($trips as $trip): ?>
                <tr>
                  <td><input type="checkbox" name="selected_ids[]" class="row-checkbox" value="<?= $trip['id'] ?>" /></td>
                  <td><?= htmlspecialchars($trip['id']) ?></td>
                  <td><?= htmlspecialchars($trip['name']) ?></td>
                  <td><?= htmlspecialchars($trip['plate']) ?></td>
                  <td><?= htmlspecialchars($trip['route']) ?></td>
                  <td><?= htmlspecialchars($trip['status']) ?></td>
                  <td><?= htmlspecialchars($trip['scanned_at']) ?></td>
                  <td><?= htmlspecialchars($trip['vehicle_type']) ?></td>
                  <td><?= htmlspecialchars($trip['count']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="9">No trips found.</td></tr>
            <?php endif; ?>
          </tbody>  
        </table>
      </div>

      <!-- Navigation Buttons -->
      <div class="db-buttons">
        <a href="daily.php" class="action-btn">Daily</a>
        <a href="incoming-am.php" class="action-btn">Incoming AM</a>
        <a href="incoming-pm.php" class="action-btn">Incoming PM</a>
        <a href="am-outgoing.php" class="action-btn">Outgoing AM</a>
        <a href="outgoing-pm.php" class="action-btn">Outgoing PM</a>
        <a href="summary.php" class="action-btn">Summary</a>
      </div>
    </form>

  <?php elseif($page === 'vehicle_count'): ?>
    <form method="POST" id="vehicleForm">
         <div class="report-header">
        <h2>Vehicle</h2>
        <p></p>
    </div>

      <!-- Search Bar -->
      <div class="search-bar">
        <input type="text" placeholder="Search..." id="searchInputVehicle" onkeyup="searchTable('vehicle')" />
        <button type="button" onclick="document.getElementById('searchInputVehicle').value=''; searchTable('vehicle');">&#10006;</button>
      </div>
      
      
      <!-- Date Filter for Vehicle Count -->
<div class="search-bar" ">
  <input type="date" id="filterDateVehicle" />
  <button type="button" class="action-btn" onclick="filterByDateVehicle()">Filter</button>
  <button type="button" class="action-btn" onclick="clearDateFilterVehicle()">Clear</button>
</div>


<div class="table-wrapper">
  <table id="vehicleTable">
    <thead>
      <tr>
        <th>Select</th>
        <th>ID</th>
        <th>Driver Name</th>
        <th>Plate Number</th>
        <th>Vehicle Type</th>
        <th>Route</th>
        <th>Status</th>
        <th>Count</th>
        <th>Scanned At</th>
      </tr>
    </thead>
    <tbody>
            <?php if(!empty($vehicles)): ?>
              <?php foreach($vehicles as $v): ?>
                <tr>
                  <td><input type="checkbox" name="selected_ids[]" class="row-checkbox-vehicle" value="<?= $v['id'] ?>" /></td>
                  <td><?= htmlspecialchars($v['id']) ?></td>
                  <td><?= htmlspecialchars($v['name']) ?></td>
                  <td><?= htmlspecialchars($v['plate']) ?></td>
                  <td><?= htmlspecialchars($v['vehicle_type']) ?></td>
                  <td><?= htmlspecialchars($v['route']) ?></td>
                  <td><?= htmlspecialchars($v['status']) ?></td>
                  <td><?= htmlspecialchars($v['count']) ?></td>
                  <td><?= htmlspecialchars($v['scanned_at']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="9">No vehicle data found.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div class="table-actions">
        <a href="exportAM.php" class="action-button">Export AM</a>
        <a href="exportPM.php" class="action-button">Export PM</a>
        <button type="submit" name="remove_selected" class="action-btn">Remove</button>
        <button type="button" class="action-btn" onclick="toggleSelectAll('vehicle')">Select All</button>
      </div>

    </form>

  <?php elseif($page === 'analytics'): ?>

    <div class="quick-filters-container">

  <div class="filter-buttons">
    <a href="?page=analytics&period=all" class="action-btn">All</a>
    <a href="?page=analytics&period=today" class="action-btn">Today</a>
    <a href="?page=analytics&period=week" class="action-btn">This Week</a>
    <a href="?page=analytics&period=month" class="action-btn">This Month</a>
  </div>

  <form method="GET" class="date-filter">
    <input type="hidden" name="page" value="analytics" />
    <input type="date" name="from" required>
    <input type="date" name="to" required>
    <button type="submit" class="action-btn">Apply</button>
  </form>

</div>

<div class="analytics-cards">
  <!-- Existing total/factory cards -->
  <div class="card">
    <div class="small">Total Trips</div>
    <div class="big"><?= isset($totalTrips) ? (int)$totalTrips : 0 ?></div>
  </div>
  <div class="card">
    <div class="small">Total Vehicles</div>
    <div class="big"><?= isset($totalVehicles) ? (int)$totalVehicles : 0 ?></div>
  </div>
  <div class="card">
    <div class="small">Factory 1 Total</div>
    <div class="big"><?= isset($factory1Total) ? (int)$factory1Total : 0 ?></div>
  </div>
  <div class="card">
    <div class="small">Factory 2 Total</div>
    <div class="big"><?= isset($factory2Total) ? (int)$factory2Total : 0 ?></div>
  </div>
  <div class="card">
    <div class="small">Factory Combined</div>
    <div class="big"><?= isset($factoryTotal) ? (int)$factoryTotal : 0 ?></div>
  </div>
  <div class="card">
    <div class="small">Total Incoming</div>
    <div class="big"><?= $totalIncoming ?></div>
  </div>
  <div class="card">
    <div class="small">Total Outgoing</div>
    <div class="big"><?= $totalOutgoing ?></div>
  </div>

  <!-- Regular & Special Trips cards -->
  <div class="card regular-card">
    <div class="card-header">
      <span>Regular Trips</span>
      <i class="icon">🚌</i>
    </div>
    <div class="card-body">
      <h2><?= $regularTrips ?? 0 ?></h2>
      <p>Total trips on regular routes</p>
    </div>
  </div>

  <div class="card special-card">
    <div class="card-header">
      <span>Special Trips</span>
      <i class="icon">🚐</i>
    </div>
    <div class="card-body">
      <h2><?= $specialTrips ?? 0 ?></h2>
      <p>Total trips on special routes</p>
    </div>
  </div>
</div>

<div class="chart-section">
  <div class="chart-block vehicle-type-chart">
    <canvas id="vehicleTypeChart" height="150"></canvas>
  </div>
  <div class="chart-block route-chart">
    <canvas id="routeChart" height="150"></canvas>
  </div>
  
   <div class="chart-block trend-chart">
    <canvas id="trendChart" height="150"></canvas>
  </div>
</div>



<div class="table-card">
  <h4>Route / Bus / Van / Total</h4>
  <div class="table-wrapper scrollable">
    <table>
      <thead>
        <tr>
          <th>Route</th>
          <th>Bus</th>
          <th>Van</th>
          <th>Total</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($combinedTable)): foreach($combinedTable as $ct): ?>
          <tr>
            <td><?= htmlspecialchars($ct['route']) ?></td>
            <td><?= htmlspecialchars($ct['bus_count']) ?></td>
            <td><?= htmlspecialchars($ct['van_count']) ?></td>
            <td><?= htmlspecialchars($ct['total']) ?></td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="4">No data available</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>



    
    
 

    
    
<div class="search-bar" style="margin-bottom:10px; margin-top:20px;">
  <input type="text" id="searchDriverTrips" placeholder="Search Driver Trips..." onkeyup="searchDriverTrips()" />
  <button type="button" onclick="document.getElementById('searchDriverTrips').value=''; searchDriverTrips();">&#10006;</button>
</div>

<h3 class="section-title">Driver Trip Performance</h3>
<div class="table-wrapper">
<table class="driver-trips-table" border="1">
<tr>
<th>Driver</th>
<th>Incoming AM</th>
<th>Outgoing AM</th>
<th>Incoming PM</th>
<th>Outgoing PM</th>
<th>Total Trips</th>
</tr>

<?php
$totalIncomingAM = 0;
$totalOutgoingAM = 0;
$totalIncomingPM = 0;
$totalOutgoingPM = 0;
$totalTrips = 0;
?>

<?php foreach ($driverTrips as $d): ?>

<?php
$incomingAM = $d['incoming_am1'] + $d['incoming_am2'];

$outgoingAM = $d['outgoing_am1'] + $d['outgoing_am2'] + $d['outgoing_am3'] +
              $d['outgoing_am4'] + $d['outgoing_am5'] + $d['outgoing_am6'];

$incomingPM = $d['incoming_pm1'] + $d['incoming_pm2'];

$outgoingPM = $d['outgoing_pm1'] + $d['outgoing_pm2'] + $d['outgoing_pm3'] +
              $d['outgoing_pm4'] + $d['outgoing_pm5'];

$totalIncomingAM += $incomingAM;
$totalOutgoingAM += $outgoingAM;
$totalIncomingPM += $incomingPM;
$totalOutgoingPM += $outgoingPM;
$totalTrips += $d['total_trips'];
?>

<tr>
<td><?= htmlspecialchars($d['name']) ?></td>

<td><?= $incomingAM ?></td>

<td><?= $outgoingAM ?></td>

<td><?= $incomingPM ?></td>

<td><?= $outgoingPM ?></td>

<td><b><?= $d['total_trips'] ?></b></td>

</tr>

<?php endforeach; ?>

<tr style="background: transparent; font-weight: bold;">

<td>OVERALL TOTAL</td>
<td><?= $totalIncomingAM ?></td>
<td><?= $totalOutgoingAM ?></td>
<td><?= $totalIncomingPM ?></td>
<td><?= $totalOutgoingPM ?></td>
<td><?= $totalTrips ?></td>
</tr>

</table>

  <?php endif; ?>
</div>






<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Sidebar toggle
function toggleSidebar(){
document.body.classList.toggle("sidebar-open");
}

const hamburger = document.querySelector('.hamburger');
const body = document.body;

hamburger.addEventListener('click', () => {
  hamburger.classList.toggle('active');
  body.classList.toggle('sidebar-open');
  const expanded = hamburger.getAttribute('aria-expanded') === 'true';
  hamburger.setAttribute('aria-expanded', String(!expanded));
});

// Confirm Logout
function confirmLogout(e) {
  e.preventDefault();
  if (confirm("Are you sure you want to log out?")) {
    window.location.href = "index.php";
  }
  return false;
}

// Select / Clear
function selectAllRows(type='reports') {
  const selector = type === 'vehicle' ? ".row-checkbox-vehicle" : ".row-checkbox";
  document.querySelectorAll(selector).forEach(cb => cb.checked = true);
}

function clearSelection(type='reports') {
  const selector = type === 'vehicle' ? ".row-checkbox-vehicle" : ".row-checkbox";
  document.querySelectorAll(selector).forEach(cb => cb.checked = false);
}

function toggleSelectAll(type='reports') {
  const selector = type === 'vehicle' ? ".row-checkbox-vehicle" : ".row-checkbox";
  const checkboxes = document.querySelectorAll(selector);
  if (checkboxes.length === 0) return; 
  const allChecked = Array.from(checkboxes).every(cb => cb.checked);
  const newState = !Array.from(checkboxes).every(cb => cb.checked);
  checkboxes.forEach(cb => cb.checked = newState);
}

// Table search
function searchTable(type='reports') {
  const inputId = type === 'vehicle' ? "searchInputVehicle" : "searchInput";
  const input = document.getElementById(inputId);
  if (!input) return;
  const filter = input.value.toLowerCase();

  // select the correct table
  const tableId = type === 'vehicle' ? 'vehicleTable' : 'reportsTable';
  const table = document.getElementById(tableId);
  if (!table) return;
  const tbody = table.tBodies[0] || table;
  const rows = tbody.getElementsByTagName("tr");

  for (let i = 0; i < rows.length; i++) {
    const cells = rows[i].getElementsByTagName("td");
    let match = false;
    for (let j = 0; j < cells.length; j++) {
      if (cells[j]) {
        const textValue = cells[j].textContent || cells[j].innerText;
        if (textValue.toLowerCase().indexOf(filter) > -1) {
          match = true;
          break;
        }
      }
    }
    rows[i].style.display = match ? "" : "none";
  }
}

document.addEventListener("DOMContentLoaded", () => {
  const hamburger = document.querySelector('.hamburger');
  if (hamburger) {
    hamburger.setAttribute('aria-expanded', false);
    hamburger.addEventListener('click', toggleSidebar);
  }

  const sidebar = document.querySelector('.sidebar');
  if (sidebar) {
    sidebar.addEventListener('click', function (e) {
      if (window.innerWidth <= 768) {
        document.body.classList.remove('sidebar-open');
        hamburger.classList.remove('active');
      }
    });
  }
});

<?php if ($page === 'analytics'): ?>
// Analytics charts
const vtData = <?= $vtJson ?? '[]' ?>;
const routeData = <?= $routeJson ?? '[]' ?>;
const labels = <?= $labelsJson ?? '[]' ?>;
const trend = <?= $trendJson ?? '[]' ?>;

// Vehicle type chart
const vLabels = vtData.map(x => x.vehicle_type || 'Unknown');
const vCounts = vtData.map(x => parseInt(x.total) || 0);
const colors = ['#42a5f5','#66bb6a','#ffa726','#ab47bc','#ec407a','#26c6da','#ff7043','#9e9d24'];
const vehicleTypeChartCtx = document.getElementById('vehicleTypeChart');
if (vehicleTypeChartCtx) {
  new Chart(vehicleTypeChartCtx, {
    type: 'pie',
    data: {
      labels: vLabels,       // ['Bus', 'Van']
      datasets: [{
        data: vCounts,       // e.g., [12, 7]
        backgroundColor: colors.slice(0, vLabels.length) // Bus & Van colors
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        title: {
          display: true,
          text: 'Bus & Van Count',
          font: { size: 20, weight: 'normal' },
          padding: { top: 10, bottom: 10 },
          color: '#000000'   // title text color black
        },
        legend: {
          display: true,
          position: 'top',  // legend above pie chart
          align: 'center',  // horizontally center
          labels: {
            color: '#000000',  // legend text color black
            font: { size: 20 },
            boxWidth: 20,
            padding: 5
          }
        }
      }
    }
  });
}
// Routes chart
const rLabels = routeData.map(x => x.route || 'Unknown');
const rCounts = routeData.map(x => parseInt(x.total) || 0);
const routeChartCtx = document.getElementById('routeChart');
if (routeChartCtx) {
  new Chart(routeChartCtx, {
    type: 'bar',
    data: {
      labels: rLabels,
      datasets: [{ label: 'Trips per Route', data: rCounts, backgroundColor: '#4caf50' }]
    },
    options: { scales: { y: { beginAtZero: true } } }
  });
}

// Trend chart
const trendCtx = document.getElementById('trendChart');
if (trendCtx) {
  new Chart(trendCtx, {
    type: 'line',
    data: {
      labels: labels,
      datasets: [{
        label: 'Trips per Day',
        data: trend,
        fill: false,
        borderColor: '#1976d2',
        tension: 0.2
      }]
    },
    options: { scales: { y: { beginAtZero: true } } }
  });
}
<?php endif; ?>
//report filter
function filterByDate(type='reports') {
  const dateInput = document.getElementById('filterDate');
  if (!dateInput) return;
  const filterDate = dateInput.value;
  if (!filterDate) return;

  const tableId = type === 'vehicle' ? 'vehicleTable' : 'reportsTable';
  const table = document.getElementById(tableId);
  if (!table) return;
  const tbody = table.tBodies[0] || table;
  const rows = tbody.getElementsByTagName("tr");

  // Remove old "no data" row if exists
  const existingNoDataRow = tbody.querySelector('.no-data-row');
  if (existingNoDataRow) {
    existingNoDataRow.remove();
  }

  let visibleCount = 0;

  for (let i = 0; i < rows.length; i++) {
    // skip any "no data" row just in case
    if (rows[i].classList.contains('no-data-row')) continue;

    const dateCellIndex = type === 'vehicle' ? 8 : 6; // Scanned At column
    const cell = rows[i].getElementsByTagName("td")[dateCellIndex];
    if (cell) {
      const cellDate = cell.textContent.trim().split(' ')[0]; // Only YYYY-MM-DD
      if (cellDate === filterDate) {
        rows[i].style.display = "";
        visibleCount++;
      } else {
        rows[i].style.display = "none";
      }
    }
  }

  // If no rows visible, show "No data found" row
  if (visibleCount === 0) {
    const colSpan = type === 'vehicle' ? 9 : 9; // number of columns in each table
    const noDataRow = document.createElement('tr');
    noDataRow.classList.add('no-data-row');

    const td = document.createElement('td');
    td.colSpan = colSpan;
    td.textContent = "No data found for selected date.";
    td.style.textAlign = "center";
    td.style.fontStyle = "italic";

    noDataRow.appendChild(td);
    tbody.appendChild(noDataRow);
  }
}

function clearDateFilter(type='reports') {
  const tableId = type === 'vehicle' ? 'vehicleTable' : 'reportsTable';
  const table = document.getElementById(tableId);
  if (!table) return;
  const tbody = table.tBodies[0] || table;
  const rows = tbody.getElementsByTagName("tr");

  // Clear date input
  const dateInput = document.getElementById('filterDate');
  if (dateInput) dateInput.value = '';

  // Remove "no data" row if exists
  const existingNoDataRow = tbody.querySelector('.no-data-row');
  if (existingNoDataRow) {
    existingNoDataRow.remove();
  }

  // Show all normal rows again
  for (let i = 0; i < rows.length; i++) {
    if (!rows[i].classList.contains('no-data-row')) {
      rows[i].style.display = "";
    }
  }

  // Optional: also clear text search for this table
  if (type === 'reports') {
    const s = document.getElementById('searchInput');
    if (s) { s.value = ''; }
  } else if (type === 'vehicle') {
    const s = document.getElementById('searchInputVehicle');
    if (s) { s.value = ''; }
  }
}

//Vehicle filter

function filterByDateVehicle() {
  const dateInput = document.getElementById('filterDateVehicle');
  if (!dateInput) return;

  const filterDate = dateInput.value; // YYYY-MM-DD
  if (!filterDate) return;

  const table = document.getElementById('vehicleTable');
  if (!table) return;

  const tbody = table.tBodies[0] || table;
  const rows = tbody.getElementsByTagName('tr');

  // Remove any old "no data" row
  const existingNoDataRow = tbody.querySelector('.no-data-row');
  if (existingNoDataRow) {
    existingNoDataRow.remove();
  }

  let visibleCount = 0;

  for (let i = 0; i < rows.length; i++) {
    // Skip a previous no-data row if still there
    if (rows[i].classList.contains('no-data-row')) continue;

    const cells = rows[i].getElementsByTagName('td');
    if (!cells.length) continue;

    // In your vehicleTable header:
    // 0 Select | 1 ID | 2 Driver | 3 Plate | 4 Vehicle Type | 5 Route | 6 Status | 7 Count | 8 Scanned At
    const dateCellIndex = 8;
    const cell = cells[dateCellIndex];
    if (!cell) continue;

    const text = (cell.textContent || cell.innerText || '').trim();
    const cellDate = text.split(' ')[0]; // take only YYYY-MM-DD

    if (cellDate === filterDate) {
      rows[i].style.display = '';
      visibleCount++;
    } else {
      rows[i].style.display = 'none';
    }
  }

  // If nothing visible, show "No data" row
  if (visibleCount === 0) {
    const noDataRow = document.createElement('tr');
    noDataRow.classList.add('no-data-row');

    const td = document.createElement('td');
    td.colSpan = 9; // total columns in vehicle table
    td.textContent = 'No data found for selected date.';
    td.style.textAlign = 'center';
    td.style.fontStyle = 'italic';

    noDataRow.appendChild(td);
    tbody.appendChild(noDataRow);
  }
}

function clearDateFilterVehicle() {
  const dateInput = document.getElementById('filterDateVehicle');
  if (dateInput) {
    dateInput.value = '';
  }

  const table = document.getElementById('vehicleTable');
  if (!table) return;

  const tbody = table.tBodies[0] || table;
  const rows = tbody.getElementsByTagName('tr');

  // Remove "no data" row
  const existingNoDataRow = tbody.querySelector('.no-data-row');
  if (existingNoDataRow) {
    existingNoDataRow.remove();
  }

  // Show all rows again
  for (let i = 0; i < rows.length; i++) {
    if (!rows[i].classList.contains('no-data-row')) {
      rows[i].style.display = '';
    }
  }

  // Also reset text search for vehicle table
  const s = document.getElementById('searchInputVehicle');
  if (s) {
    s.value = '';
  }
  // Reapply search (will show all, since search text is empty)
  if (typeof searchTable === 'function') {
    searchTable('vehicle');
  }
}

function searchDriverTrips() {
  const input = document.getElementById("searchDriverTrips");
  const filter = input.value.toLowerCase();
  const table = document.querySelector(".driver-trips-table");
  if (!table) return;
  
  const rows = table.getElementsByTagName("tr");
  for (let i = 1; i < rows.length; i++) { // skip header
    const cells = rows[i].getElementsByTagName("td");
    let match = false;
    for (let j = 0; j < cells.length - 1; j++) { // exclude TOTAL row maybe
      if (cells[j]) {
        const text = cells[j].textContent || cells[j].innerText;
        if (text.toLowerCase().indexOf(filter) > -1) {
          match = true;
          break;
        }
      }
    }
    rows[i].style.display = match ? "" : "none";
  }
}






</script>
</body>
</html>

