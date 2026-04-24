<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header("Content-Type: application/json; charset=UTF-8");

    // --- DB connection ---
    $conn = new mysqli(
        "localhost",
        "u963598864_importantdata",
        "u963598864_Importantdata",
        "u963598864_importantdata"
    );

    if ($conn->connect_error) {
        http_response_code(500);
        echo json_encode(["success" => false, "error" => "DB Connection Failed"]);
        exit();
    }

    // --- Inputs ---
    $name = $_POST['name'] ?? '';
    $plate = $_POST['plate'] ?? '';
    $type = $_POST['type'] ?? '';
    $route = $_POST['route'] ?? '';
    $status = strtoupper(trim($_POST['status'] ?? ''));
    $scanned_at = $_POST['scanned_at'] ?? '';

    if (empty($scanned_at)) {
        date_default_timezone_set("Asia/Manila");
        $scanned_at = date("Y-m-d H:i:s");
    }

    $count = (strtolower($type) === 'bus') ? 2 : 1;
    $profileName = $_SESSION['username'] ?? '';

    // --- Coordinator Access Rules ---
    $accessRules = [
        'coordinator11' => ['allowed' => ['INCOMING'], 'blocked' => ['OUTGOING']],
        'coordinator22' => ['allowed' => ['OUTGOING'], 'blocked' => ['INCOMING']],
        'coordinator33' => ['allowed' => ['OUTGOING'], 'blocked' => ['INCOMING']],
    ];

    // --- Check coordinator access ---
    if (isset($accessRules[$profileName])) {
        if (!in_array($status, $accessRules[$profileName]['allowed'])) {
            echo json_encode([
                "success" => false,
                "message" => "⚠️ {$profileName} is not allowed to scan {$status}"
            ]);
            $conn->close();
            exit();
        }
    }

    // --- Factory counts ---
    $factory1_count = null;
    $factory2_count = null;

    if ($status !== 'INCOMING') {
        if ($profileName === 'coordinator1') {
            $factory1_count = $count;
        } elseif ($profileName === 'coordinator2' || $profileName === 'coordinator3') {
            $factory2_count = $count;
        }
    }

    // Add factory counts for new coordinators
    if ($status === 'OUTGOING') {
        if ($profileName === 'coordinator22') {
            $factory2_count = $count; // Factory 2 only
        } elseif ($profileName === 'coordinator33') {
            $factory1_count = $count; // Factory 1 only
        }
        // coordinator11 does not add factory count for outgoing
    }

    // --- Choose table ---
    if ($status === 'CHECKING') {
        $table = 'vehicle_count';
        $successMessage = "CHECKING saved to vehicle_count";
    } elseif (in_array($status, ['INCOMING', 'OUTGOING'])) {
        $table = 'trip_data';
        $successMessage = "$status saved to trip_data";
    } else {
        echo json_encode(["success" => false, "message" => "Invalid status: $status"]);
        $conn->close();
        exit();
    }

    // --- 3 minute rule: check last scan for this plate + status ---
    $check = $conn->prepare(
        "SELECT scanned_at FROM $table WHERE plate = ? AND status = ? ORDER BY scanned_at DESC LIMIT 1"
    );
    $check->bind_param("ss", $plate, $status);
    $check->execute();
    $check->bind_result($lastScan);
    $check->fetch();
    $check->close();

    if ($lastScan) {
        $now = new DateTime($scanned_at);
        $last = new DateTime($lastScan);
        $diff = $now->getTimestamp() - $last->getTimestamp();

        if ($diff < 180) { // 180 seconds = 3 minutes
            echo json_encode([
                "success" => false,
                "message" => "⚠️ Plate {$plate} already scanned as {$status}. Try again in " . (180 - $diff) . "s"
            ]);
            $conn->close();
            exit();
        }
    }

    // --- Insert new scan ---
    $sql = "INSERT INTO $table (name, plate, vehicle_type, route, status, count, scanned_at, factory1_count, factory2_count) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        http_response_code(500);
        echo json_encode(["success" => false, "error" => $conn->error]);
        $conn->close();
        exit();
    }

    $stmt->bind_param(
        "sssssisii",
        $name,
        $plate,
        $type,
        $route,
        $status,
        $count,
        $scanned_at,
        $factory1_count,
        $factory2_count
    );

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => $successMessage]);
    } else {
        error_log("SQL Error: " . $stmt->error);
        echo json_encode(["success" => false, "error" => $stmt->error]);
    }

    $stmt->close();
    $conn->close();
}
?>