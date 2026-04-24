<?php
header("Content-Type: application/json; charset=UTF-8");
session_start();

// ----------------- DB CONNECTION -----------------
$host = "localhost";
$user = "u963598864_importantdata";
$pass = "u963598864_Importantdata";
$db   = "u963598864_importantdata";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    echo json_encode([
        "error" => "DB Connection Failed",
        "details" => $conn->connect_error
    ]);
    exit;
}

// ----------------- HOLIDAY FUNCTION -----------------
function getPhilippineHolidays($year = null) {
    $year = $year ?? date('Y');
    $url = "https://date.nager.at/api/v3/PublicHolidays/$year/PH";

    $response = @file_get_contents($url);
    if (!$response) return [];

    $holidays = json_decode($response, true);
    $holidayMap = [];

    foreach ($holidays as $holiday) {
        $holidayMap[$holiday['date']] = $holiday['name'];
    }

    return $holidayMap;
}

// ----------------- SEARCH PARAMETER -----------------
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : "";

// ----------------- FETCH TRIP DATA -----------------
$sql = "SELECT 
            id, 
            name, 
            plate,
            factory1_count,
            factory2_count,
            vehicle_type, 
            route, 
            status, 
            count, 
            scanned_at 
        FROM trip_data";

if ($search !== "") {
    $sql .= " WHERE 
        name LIKE '%$search%' OR 
        plate LIKE '%$search%' OR 
        vehicle_type LIKE '%$search%' OR 
        route LIKE '%$search%' OR 
        status LIKE '%$search%'";
}

$sql .= " ORDER BY scanned_at DESC";

$result = $conn->query($sql);

if (!$result) {
    echo json_encode([
        "error" => "SQL Error",
        "details" => $conn->error,
        "query" => $sql
    ]);
    exit;
}

// ----------------- GET HOLIDAYS -----------------
$holidays = getPhilippineHolidays();

$data = [];
while ($row = $result->fetch_assoc()) {
    $tripDate = date('Y-m-d', strtotime($row['scanned_at']));

    if (isset($holidays[$tripDate])) {
        $row['is_holiday'] = true;
        $row['holiday_name'] = $holidays[$tripDate];

        // Update database
        $stmt = $conn->prepare("UPDATE trip_data SET is_holiday = 1, holiday_name = ? WHERE id = ?");
        $stmt->bind_param("si", $holidays[$tripDate], $row['id']);
        $stmt->execute();
    } else {
        $row['is_holiday'] = false;
        $row['holiday_name'] = null;

        // Update database
        $stmt = $conn->prepare("UPDATE trip_data SET is_holiday = 0, holiday_name = NULL WHERE id = ?");
        $stmt->bind_param("i", $row['id']);
        $stmt->execute();
    }

    $data[] = $row;
}
// ----------------- RETURN JSON -----------------
echo json_encode($data, JSON_PRETTY_PRINT);

$conn->close();