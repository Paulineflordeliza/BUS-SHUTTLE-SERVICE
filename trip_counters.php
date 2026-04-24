<?php
// --- Connect to DB ---
$conn = new mysqli(
    "localhost",
    "u963598864_importantdata",
    "u963598864_Importantdata",
    "u963598864_importantdata"
);

if ($conn->connect_error) {
    die("DB connection failed: " . $conn->connect_error);
}

// --- Get Philippine Holidays ---
// You can fetch this dynamically via API or hardcode for now
$phHolidays = [
    "2026-01-01", // New Year
    "2026-02-25", // EDSA People Power
    "2026-04-09", // Araw ng Kagitingan
    "2026-12-25", // Christmas
    "2026-12-30"  // Rizal Day
    // Add more holidays here
];

// --- Define bad weather types ---
$badWeatherTypes = ['rainy', 'stormy', 'typhoon'];

// --- Fetch all trips ---
$sql = "SELECT id, name, plate, vehicle_type, route, status, scanned_at, weather FROM trip_data";
$result = $conn->query($sql);

if (!$result) {
    echo json_encode([
        "error" => "SQL Error",
        "details" => $conn->error
    ]);
    exit;
}

$holidayCount = 0;
$badWeatherCount = 0;

while ($row = $result->fetch_assoc()) {
    // Convert scanned_at to date format YYYY-MM-DD
    $tripDate = date("Y-m-d", strtotime($row['scanned_at']));

    // --- Check Holiday ---
    if (in_array($tripDate, $phHolidays)) {
        $holidayCount++;
    }

    // --- Check Bad Weather ---
    if (!empty($row['weather']) && in_array(strtolower($row['weather']), $badWeatherTypes)) {
        $badWeatherCount++;
    }
}

// --- Return JSON so your dashboard can read it ---
echo json_encode([
    "holiday_trips" => $holidayCount,
    "bad_weather_trips" => $badWeatherCount
], JSON_PRETTY_PRINT);

$conn->close();
?>