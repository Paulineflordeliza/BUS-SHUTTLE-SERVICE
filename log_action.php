<?php
session_start();
define('AES_KEY', 'my_super_secret_32_characters_key!!');
define('AES_IV',  '1234567890123456');

function decryptAES($data) {
    if (!$data) return null;
    return openssl_decrypt(base64_decode($data), 'AES-256-CBC', AES_KEY, 0, AES_IV);
}

if (!isset($_SESSION['username'])) exit();

$username = decryptAES($_SESSION['username']);
$role     = decryptAES($_SESSION['role']);
if (!$username || empty($_POST['action'])) exit();

$conn = new mysqli(
    "localhost",
    "u963598864_importantdata",
    "u963598864_Importantdata",
    "u963598864_importantdata"
);
if ($conn->connect_error) exit();

$action = trim($_POST['action']);
$stmt = $conn->prepare("
    INSERT INTO activity_logs (username, role, action, ip_address, timestamp)
    VALUES (?, ?, ?, ?, NOW())
");
$stmt->bind_param("ssss", $username, $role, $action, $_SERVER['REMOTE_ADDR']);
$stmt->execute();
$stmt->close();
$conn->close();
?>