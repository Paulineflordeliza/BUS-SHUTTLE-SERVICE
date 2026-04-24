<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'driver') {
    echo json_encode(["reply"=>"Unauthorized"]);
    exit();
}

$driver = trim($_SESSION['username']);
$message = strtolower(trim($_POST['message'] ?? ""));

$conn = new mysqli(
"localhost",
"u963598864_importantdata",
"u963598864_Importantdata",
"u963598864_importantdata"
);

if ($conn->connect_error) {
    echo json_encode(["reply"=>"Database error"]);
    exit();
}

$response = "Sorry, I didn't understand that.";

# ---------------- TRIPS TODAY ----------------
if (strpos($message,"trip")!==false && strpos($message,"today")!==false){

$stmt=$conn->prepare("
SELECT COUNT(*)
FROM trip_data
WHERE LOWER(TRIM(name))=LOWER(?)
AND DATE(scanned_at)=CURDATE()
");

$stmt->bind_param("s",$driver);
$stmt->execute();
$stmt->bind_result($count);
$stmt->fetch();

$response="You completed $count trips today.";

$stmt->close();
}

# ---------------- TRIPS YESTERDAY ----------------
elseif(strpos($message,"yesterday")!==false){

$stmt=$conn->prepare("
SELECT COUNT(*)
FROM trip_data
WHERE LOWER(TRIM(name))=LOWER(?)
AND DATE(scanned_at)=CURDATE()-INTERVAL 1 DAY
");

$stmt->bind_param("s",$driver);
$stmt->execute();
$stmt->bind_result($count);
$stmt->fetch();

$response="You completed $count trips yesterday.";

$stmt->close();
}

# ---------------- TRIPS THIS WEEK ----------------
elseif(strpos($message,"week")!==false){

$stmt=$conn->prepare("
SELECT COUNT(*)
FROM trip_data
WHERE LOWER(TRIM(name))=LOWER(?)
AND YEARWEEK(scanned_at,1)=YEARWEEK(CURDATE(),1)
");

$stmt->bind_param("s",$driver);
$stmt->execute();
$stmt->bind_result($count);
$stmt->fetch();

$response="You completed $count trips this week.";

$stmt->close();
}

# ---------------- TRIPS THIS MONTH ----------------
elseif(strpos($message,"month")!==false){

$stmt=$conn->prepare("
SELECT COUNT(*)
FROM trip_data
WHERE LOWER(TRIM(name))=LOWER(?)
AND MONTH(scanned_at)=MONTH(CURDATE())
AND YEAR(scanned_at)=YEAR(CURDATE())
");

$stmt->bind_param("s",$driver);
$stmt->execute();
$stmt->bind_result($count);
$stmt->fetch();

$response="You completed $count trips this month.";

$stmt->close();
}

# ---------------- SPECIFIC DATE ----------------
elseif(preg_match('/\d{4}-\d{2}-\d{2}/',$message,$match)){

$date=$match[0];

$stmt=$conn->prepare("
SELECT COUNT(*)
FROM trip_data
WHERE LOWER(TRIM(name))=LOWER(?)
AND DATE(scanned_at)=?
");

$stmt->bind_param("ss",$driver,$date);
$stmt->execute();
$stmt->bind_result($count);
$stmt->fetch();

$response="You completed $count trips on $date.";

$stmt->close();
}

# ---------------- LAST TRIP ----------------
elseif(strpos($message,"last trip")!==false){

$stmt=$conn->prepare("
SELECT route, scanned_at
FROM trip_data
WHERE LOWER(TRIM(name))=LOWER(?)
ORDER BY scanned_at DESC
LIMIT 1
");

$stmt->bind_param("s",$driver);
$stmt->execute();
$stmt->bind_result($route,$time);
$stmt->fetch();

$response="Your last trip was on route $route at $time.";

$stmt->close();
}

# ---------------- BUSIEST ROUTE ----------------
elseif(strpos($message,"busiest")!==false){

$stmt=$conn->prepare("
SELECT route, COUNT(*) as trips
FROM trip_data
WHERE LOWER(TRIM(name))=LOWER(?)
GROUP BY route
ORDER BY trips DESC
LIMIT 1
");

$stmt->bind_param("s",$driver);
$stmt->execute();
$stmt->bind_result($route,$trips);
$stmt->fetch();

$response="Your busiest route is $route with $trips trips.";

$stmt->close();
}

# ---------------- LAST 5 TRIPS ----------------
elseif(strpos($message,"last 5")!==false){

$stmt=$conn->prepare("
SELECT route, scanned_at
FROM trip_data
WHERE LOWER(TRIM(name))=LOWER(?)
ORDER BY scanned_at DESC
LIMIT 5
");

$stmt->bind_param("s",$driver);
$stmt->execute();
$result=$stmt->get_result();

$list="Your last 5 trips:<br>";

while($row=$result->fetch_assoc()){
$list .= $row['route']." - ".$row['scanned_at']."<br>";
}

$response=$list;

$stmt->close();
}

$conn->close();

echo json_encode(["reply"=>$response]);
?>