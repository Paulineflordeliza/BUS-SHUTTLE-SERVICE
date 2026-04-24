<?php

// ------------------
// SECURE SESSION SETTINGS
// ------------------
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);

if(isset($_SERVER['HTTPS'])){
    ini_set('session.cookie_secure', 1);
}

session_start();

// ------------------
// SECURITY HEADERS
// ------------------
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer");

// ------------------
// SESSION TIMEOUT (30 MIN)
// ------------------
if(isset($_SESSION['login_time'])){
    if(time() - $_SESSION['login_time'] > 1800){
        session_unset();
        session_destroy();
        header("Location: index.php");
        exit();
    }
}

// ------------------
// CSRF TOKEN
// ------------------
if(empty($_SESSION['csrf_token'])){
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ------------------
// LOGIN ATTEMPT LIMIT
// ------------------
if(!isset($_SESSION['login_attempts'])){
    $_SESSION['login_attempts'] = 0;
}

// ------------------
// DATABASE CONNECTION
// ------------------
$conn = new mysqli(
    "localhost",
    "u963598864_importantdata",
    "u963598864_Importantdata",
    "u963598864_importantdata"
);

$error_message = "";
$success_message = "";

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ------------------
// HANDLE LOGIN
// ------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if($_SESSION['login_attempts'] >= 5){
        $error_message = "Too many login attempts. Try again later.";
    }

    if(!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']){
        die("Invalid CSRF token");
    }

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {

        $error_message = "❌ Please fill in all fields.";

    } else {

        if(strlen($username) > 50){
            die("Username too long");
        }

        $sql = "SELECT * FROM users WHERE username = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();

            if (password_verify($password, $user['password'])) {

                // reset attempts
                $_SESSION['login_attempts'] = 0;

                // regenerate session
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['login_time'] = time();

                $redirect = match($user['role']) {
                    'admin' => 'admin.php',
                    'subadmin' => 'subadmin.php',
                    'employee' => 'employee.php',
                    'driver' => 'driver.php',
                    default => ''
                };

                if ($redirect) {
                    header("Location: $redirect");
                    exit();
                } else {
                    $error_message = "❌ Unauthorized role.";
                }

            } else {

                $_SESSION['login_attempts']++;

                $error_message = "❌ Incorrect password!";
            }

        } else {

            $_SESSION['login_attempts']++;

            $error_message = "❌ Username not found!";
        }

        $stmt->close();
    }

    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | Smart Transport</title>

<style>

*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:'Arial Black', Gadget, sans-serif;
}

body{
height:100vh;
background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)),
url('bus-bg.jpg') no-repeat center center;
background-size:cover;
display:flex;
align-items:center;
color:white;
padding-left:8%;
overflow:hidden;
position:relative;
}

.logo-container{
position:absolute;
top:40px;
right:40px;
width:250px;
height:250px;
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

.login-box{
width:100%;
max-width:500px;
}

.tagline{
font-size:12px;
font-weight:900;
letter-spacing:2px;
margin-bottom:10px;
color:#00a8ff;
text-transform:uppercase;
}

h1{
font-size:140px;
font-weight:900;
margin-bottom:40px;
letter-spacing:-3px;
line-height:1;
}

.message{
margin-bottom:20px;
font-weight:bold;
}

.error{
color:#ff6b6b;
}

.success{
color:#2ecc71;
}

.input-group{
margin-bottom:45px;
}

.input-group label{
display:block;
font-size:13px;
font-weight:900;
margin-bottom:5px;
letter-spacing:2px;
color:rgba(255,255,255,0.7);
}

.input-group input{
width:100%;
background:transparent;
border:none;
border-bottom:2px solid rgba(255,255,255,0.4);
padding:10px 0;
font-size:18px;
color:white;
outline:none;
}

.input-group input:focus{
border-bottom:2px solid #00a8ff;
}

button{
width:100%;
padding:20px;
background-color:#003d7e;
color:white;
border:none;
font-size:18px;
font-weight:900;
cursor:pointer;
letter-spacing:3px;
}

button:hover{
background-color:#0056b3;
}

.signup-section{
margin-top:30px;
font-size:14px;
font-weight:700;
text-align:center;
}

.signup-section a{
color:#00a8ff;
text-decoration:none;
font-weight:900;
margin-left:5px;
}

@media (max-width:600px){

body{
padding:20px;
}

h1{
font-size:70px;
}

.logo-container{
width:130px;
height:130px;
top:15px;
right:15px;
}

}

</style>
</head>

<body>

<div class="logo-container">
<img src="NEW_DESIGNS.png" alt="Lucita A Agdon Shuttle Service">
</div>

<div class="login-box">

<p class="tagline">Smart Transport Starts Here</p>
<h1>LOGIN</h1>

<?php if(!empty($error_message)): ?>
<div class="message error"><?php echo htmlspecialchars($error_message); ?></div>
<?php endif; ?>

<?php if(!empty($success_message)): ?>
<div class="message success"><?php echo htmlspecialchars($success_message); ?></div>
<?php endif; ?>

<form method="POST" autocomplete="off">

<input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

<div class="input-group">
<label>USERNAME</label>
<input type="text" name="username" placeholder="Your identifier" required>
</div>

<div class="input-group">
<label>PASSWORD</label>
<input type="password" name="password" placeholder="••••••••" required>
</div>

<button type="submit">LOG IN</button>

<div class="signup-section">
Don't have an account? <a href="signup.php">SIGN UP</a>
</div>

</form>

</div>

</body>
</html>