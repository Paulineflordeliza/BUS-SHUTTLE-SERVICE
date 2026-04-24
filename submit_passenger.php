<?php
$servername = "localhost";
$username = "u963598864_importantdata";
$password = "u963598864_Importantdata";
$dbname = "u963598864_importantdata";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Prepare SQL
$stmt = $conn->prepare("INSERT INTO driver_info (
    full_name, date_of_birth, age, gender, nationality, home_address,
    phone_number, email_address,
    vehicle_plate_number, vehicle_make_model, route_destination,
    emergency_contact1_name, emergency_contact1_relationship, emergency_contact1_phone,
    emergency_contact2_name, emergency_contact2_relationship, emergency_contact2_phone
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

// Bind parameters
$stmt->bind_param(
    "ssissssssssssssss",
    $_POST['full_name'],
    $_POST['date_of_birth'],
    $_POST['age'],
    $_POST['gender'],
    $_POST['nationality'],
    $_POST['home_address'],
    $_POST['phone_number'],
    $_POST['email_address'],
    $_POST['vehicle_plate_number'],
    $_POST['vehicle_make_model'],
    $_POST['route_destination'],
    $_POST['emergency_contact1_name'],
    $_POST['emergency_contact1_relationship'],
    $_POST['emergency_contact1_phone'],
    $_POST['emergency_contact2_name'],
    $_POST['emergency_contact2_relationship'],
    $_POST['emergency_contact2_phone']
);

if ($stmt->execute()) {
    echo "<script>alert('Passenger Registered Successfully!'); window.location='driver.php';</script>";
} else {
    echo "Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>