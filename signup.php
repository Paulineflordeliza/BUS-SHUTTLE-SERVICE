<?php
session_start();

$conn = new mysqli("localhost", "u963598864_importantdata", "u963598864_Importantdata", "u963598864_importantdata");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$message = "";
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $acceptedTerms = isset($_POST['terms']);

    if (empty($username) || empty($password) || !$acceptedTerms) {
        $message = "⚠️ All fields are required.";
    } else {
        if (strlen($password) < 8) {
            $message = "❌ Password must be at least 8 characters long.";
        } elseif (!preg_match('/^[A-Z]/', $password)) {
            $message = "❌ Password must start with an uppercase letter.";
        } else {
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $message = "❌ Username already taken.";
            } else {
                $stmt->close();
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'driver')");
                $stmt->bind_param("ss", $username, $hashedPassword);

                if ($stmt->execute()) {
                    $success = true;
                    $message = "✅ Success! <a href='index.php' style='color:white;'>Log in here</a>";
                } else {
                    $message = "❌ Error: " . $stmt->error;
                }
            }
            $stmt->close();
        }
    }
}
$conn->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>AGDONBUSSERVICE | Sign Up</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
* {
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
    margin: 0;
    padding: 0;
}

body {
    background: linear-gradient(rgba(0,0,0,0.8), rgba(0,0,0,0.8)), url('bus-bg.jpg'); 
    background-size: cover;
    background-position: center;
    background-attachment: fixed;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    color: white;
}

header {
    display: flex;
    justify-content: flex-end; 
    align-items: center;
    padding: 15px 60px;
    border-bottom: 3px solid white;
    background: rgba(0,0,0,0.5);
}

/* Move logo to left, smaller, slightly lower */
.logo-container {
    position: absolute;
    top: 80px;
    left: 40px;
    width: 200px;
    height: 200px;
    border-radius: 50%;
    border: 2px solid rgba(255,255,255,0.7);
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(10px);
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 8px 32px rgba(0,0,0,0.4);
    padding: 15px;
}

.logo-container img {
    width: 90%;
    filter: brightness(0) invert(1);
    object-fit: contain;
}

.header-nav {
    display: flex;
    gap: 20px;
}

.nav-btn {
    padding: 10px 25px;
    font-size: 16px;
    font-weight: 700;
    text-transform: uppercase;
    text-decoration: none;
    color: white;
    border: 2px solid white;
    border-radius: 5px;
    transition: 0.3s;
}

.nav-btn.active {
    background-color: white;
    color: black;
}

main {
    flex: 1;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
    margin-top: 60px;
}

.form-container {
    width: 100%;
    max-width: 550px;
    text-align: center;
}

form label {
    display: block;
    text-align: left;
    font-size: 20px; 
    font-weight: 700;
    text-transform: uppercase;
    margin-top: 40px;
    color: #ffffff;
    letter-spacing: 1.5px;
}

.input-wrapper {
    position: relative;
    background: transparent !important;
}

.input-wrapper input {
    width: 100%;
    background: transparent !important;
    border: none !important;
    border-bottom: 3px solid white !important; 
    padding: 15px 0;
    color: white !important;
    font-size: 24px;
    outline: none;
    border-radius: 0;
}

input:-webkit-autofill,
input:-webkit-autofill:hover, 
input:-webkit-autofill:focus {
    -webkit-text-fill-color: white !important;
    -webkit-box-shadow: 0 0 0px 1000px rgba(0,0,0,0) inset !important;
    transition: background-color 5000s ease-in-out 0s;
}

.input-wrapper i {
    position: absolute;
    right: 0;
    top: 50%;
    transform: translateY(-50%);
    font-size: 24px;
    color: white;
    cursor: pointer;
}

#passwordChecklist p {
    font-size: 16px;
    text-align: left;
    margin-top: 12px;
    transition: all 0.4s ease;
}

.valid {
    color: #2ecc71;
    font-weight: 600;
}

.invalid {
    color: #e74c3c;
    opacity: 0.8;
}

.submit-btn {
    background-color: #003366; 
    color: white;
    border: none;
    width: 100%;
    padding: 22px;
    font-size: 24px; 
    font-weight: 800;
    margin-top: 50px;
    cursor: pointer;
    text-transform: uppercase;
    letter-spacing: 2px;
    transition: 0.3s;
}

.submit-btn:hover {
    background-color: #004a94;
}

.extra-links {
    display: flex;
    align-items: center;
    margin-top: 30px;
    font-size: 18px;
}

input[type="checkbox"] {
    width: 22px;
    height: 22px;
    margin-right: 15px;
    cursor: pointer;
    accent-color: #007bff;
}

/* Transparent logo */
.logo {
    background: transparent;
    opacity: 0.95;
}

/* --------- MOBILE RESPONSIVE --------- */
@media (max-width: 768px) {
    .logo-container {
        top: 110px;
        left: 15px;
        width: 120px;
        height: 120px;
        padding: 5px;
    }

    main {
        margin-top: 120px;
        padding: 15px;
    }

    .form-container {
        max-width: 90%;
    }

    form label {
        font-size: 18px;
    }

    .input-wrapper input {
        font-size: 20px;
        padding: 12px 0;
    }

    .submit-btn {
        font-size: 20px;
        padding: 18px;
    }

    .header-nav {
        gap: 10px;
        padding: 10px 20px;
    }

    .nav-btn {
        padding: 8px 15px;
        font-size: 14px;
    }

    #passwordChecklist p {
        font-size: 14px;
    }

    .extra-links {
        font-size: 16px;
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
    }

    input[type="checkbox"] {
        width: 18px;
        height: 18px;
    }
}
/* Pop-up style */
#passwordChecklist.popup {
    position: absolute;
    background: rgba(0,0,0,0.85);
    padding: 10px 15px;
    border-radius: 10px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.6);
    display: none; /* hidden by default */
    top: 60px; /* adjust below password field */
    right: 0;
    width: 200px;
    font-size: 14px;
    z-index: 100;
}

#passwordChecklist.popup p {
    margin: 5px 0;
}
</style>
</head>
<body>

<header>
    <nav class="header-nav">
        <a href="index.php" class="nav-btn">Log In</a>
        <a href="signup.php" class="nav-btn active">Sign Up</a>
    </nav>
</header>

<div class="logo-container">
    <img src="NEW_DESIGNS.png" alt="Logo" class="logo">
</div>

<main>
<div class="form-container">
<form method="POST">

<label>Username</label>
<div class="input-wrapper">
<input type="text" name="username" placeholder="Your Username" required autocomplete="off">
</div>

<label>Password</label>
<div class="input-wrapper">
<input type="password" id="password" name="password" placeholder="Your Password" required>
<i class="fas fa-eye" id="toggleIcon" onclick="togglePassword()"></i>
</div>

<!-- PASSWORD CHECKLIST POPUP -->
<div id="passwordChecklist" class="popup">
    <p id="checkLength" class="invalid">✖ 8 characters</p>
    <p id="checkUpper" class="invalid">✖ Start with Uppercase</p>
</div>

<div class="extra-links">
<input type="checkbox" name="terms" id="terms" required> 
<label for="terms" style="margin-top:0; font-size:16px; font-weight:400; text-transform:none; cursor: pointer;">
I Accept Terms & Policy
</label>
</div>

<button type="submit" class="submit-btn">Create Account</button>

<?php if ($message): ?>
<div style="margin-top:25px; font-size: 20px; font-weight:bold; text-align:center; color: <?= $success ? '#2ecc71' : '#ff3b3b' ?>;">
<?= $message ?>
</div>
<?php endif; ?>

</form>
</div>
</main>
    <script>
        function togglePassword() {
            const pw = document.getElementById('password');
            const icon = document.getElementById('toggleIcon');
            if (pw.type === 'password') {
                pw.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                pw.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        const passwordField = document.getElementById("password");
        const checkLength = document.getElementById("checkLength");
        const checkUpper = document.getElementById("checkUpper");

        passwordField.addEventListener("input", function () {
            const val = passwordField.value;
            
            if (val.length >= 8) {
                checkLength.className = "valid";
                checkLength.innerHTML = "✔ 8 characters";
            } else {
                checkLength.className = "invalid";
                checkLength.innerHTML = "✖ 8 characters";
            }

            if (/^[A-Z]/.test(val)) {
                checkUpper.className = "valid";
                checkUpper.innerHTML = "✔ Start with Uppercase";
            } else {
                checkUpper.className = "invalid";
                checkUpper.innerHTML = "✖ Start with Uppercase";
            }
        });
        
        
        
        
    </script>
</body>
</html>