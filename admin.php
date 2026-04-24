<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

/* ================= AES CONFIG ================= */
define('AES_KEY', 'my_super_secret_32_characters_key!!'); // 32 chars
define('AES_IV', '1234567890123456'); // 16 chars

function decryptAES($data) {
    return openssl_decrypt(
        base64_decode($data),
        'AES-256-CBC',
        AES_KEY,
        0,
        AES_IV
    );
}
/* ============================================== */

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

// Determine if the session is encrypted (admin)
if (isset($_SESSION['role']) && strlen($_SESSION['role']) > 20) {

    $loggedInUser = decryptAES($_SESSION['username'] ?? '');
    $userRole     = decryptAES($_SESSION['role'] ?? '');
    $userId       = decryptAES($_SESSION['user_id'] ?? '');

} else {

    $loggedInUser = $_SESSION['username'] ?? '';
    $userRole     = $_SESSION['role'] ?? '';
    $userId       = $_SESSION['user_id'] ?? '';

}

// Only admin can access
if ($userRole !== 'admin') {
    header("Location: index.php");
    exit();
}

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

// Database connection
function getDBConnection() {
    $conn = new mysqli(
        "localhost",
        "u963598864_importantdata",
        "u963598864_Importantdata",
        "u963598864_importantdata"
    );

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    return $conn;
}

// Add new user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_admin'])) {
    $conn = getDBConnection();

    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];
    $role     = $_POST['role'];

    if ($password !== $confirm) {
        echo "<script>alert('❌ Passwords do not match.');</script>";
    } elseif (!in_array($role, ['admin', 'subadmin', 'employee'])) {
        echo "<script>alert('❌ Invalid role selected.');</script>";
    } else {
        $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $check->bind_param("s", $username);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            echo "<script>alert('❌ Username already exists. Please choose another one.');</script>";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $username, $hashedPassword, $role);

            if ($stmt->execute()) {
                echo "<script>alert('✅ $role added successfully!');</script>";
                logAction($conn, $loggedInUser, "Added new user: $username ($role)");
            } else {
                echo "<script>alert('❌ Failed to add user.');</script>";
            }
            $stmt->close();
        }
        $check->close();
    }
    $conn->close();
}

// Change user password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $conn = getDBConnection();

    $username       = trim($_POST['change_username']);
    $newPassword    = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];

    if (empty($username) || empty($newPassword) || empty($confirmPassword)) {
        echo "<script>alert('❌ All fields are required.');</script>";
    } elseif ($newPassword !== $confirmPassword) {
        echo "<script>alert('❌ Passwords do not match.');</script>";
    } elseif (strlen($newPassword) < 8) {
        echo "<script>alert('❌ Password must be at least 8 characters long.');</script>";
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 0) {
            echo "<script>alert('❌ Username does not exist.');</script>";
        } else {
            $stmt->close();
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

            $updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
            $updateStmt->bind_param("ss", $hashedPassword, $username);

            if ($updateStmt->execute()) {
                echo "<script>alert('✅ Password updated successfully.');</script>";
                logAction($conn, $loggedInUser, "Changed password for user: $username");
            } else {
                echo "<script>alert('❌ Failed to update password.');</script>";
            }

            $updateStmt->close();
        }
    }
    $conn->close();
}

// Log activity
function logAction($conn, $username, $action) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
    $stmt = $conn->prepare("INSERT INTO activity_logs (username, action, ip_address) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $username, $action, $ip);
    $stmt->execute();
    $stmt->close();
}
?>


<style>
/* GLOBAL - PRESERVED */
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Poppins',sans-serif;
}

:root{
    --primary-navy:#0d183f;
    --accent-blue:#4ba3ff;
    --accent-red:#ff4b4b;
    --glass:rgba(255,255,255,0.08);
}

body{
    background: linear-gradient(rgba(13,24,63,0.85),rgba(13,24,63,0.85)), url('bus-bg.jpg');
    background-size:cover;
    background-position:center;
    min-height:100vh;
    display:flex;
    color:white;
}

/* --- MODERN SIDEBAR UPDATE --- */
.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    width: 300px;
    height: 100vh;
    background: var(--primary-navy);
    padding: 30px 20px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    border-right: 1px solid rgba(255, 255, 255, 0.05);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    z-index: 999;
    overflow-y: auto;
}

/* Hide scrollbar for clean look */
.sidebar::-webkit-scrollbar { display: none; }

.sidebar.closed { 
    transform: translateX(-100%); 
}

.profile {
    display: flex;
    justify-content: space-between;
    align-items: center;
    
    /* 1. Sizing & Spacing */
    padding: 24px 32px;
    max-width: 550px;
    width: 95%;
    margin: 40px auto;

    /* 2. Glassmorphism Core */
    background: rgba(255, 255, 255, 0.08); /* Ultra-thin white tint */
    backdrop-filter: blur(16px) saturate(180%); /* Blur + Color Boost */
    -webkit-backdrop-filter: blur(16px) saturate(180%); /* Safari Support */
    
    /* 3. The "Inner Glow" Border */
    border: 1px solid rgba(255, 255, 255, 0.125);
    border-radius: 24px; /* Super rounded corners are very 2024-2026 */

    /* 4. Soft Depth Shadow */
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1), 
                inset 0 0 0 1px rgba(255, 255, 255, 0.05);

    /* 5. Smooth Entrance Animation */
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Modern Hover State */
.profile:hover {
    transform: translateY(-4px);
    background: rgba(255, 255, 255, 0.12);
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
}

.close-btn {
    cursor: pointer;
    font-size: 1.4rem;
    color: rgba(255, 255, 255, 0.6); /* Muted by default */
    transition: color 0.3s ease, transform 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    border-radius: 50%; /* Circular hit area */
}

.close-btn:hover {
    color: #ffffff; /* Lights up on hover */
    background: rgba(255, 255, 255, 0.1);
    transform: rotate(90deg); /* Modern interaction detail */
}

/* Base Navigation Link */
.nav-link {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 15px 18px;
    border-radius: 10px;
    cursor: pointer;
    position: relative;
    overflow: hidden; /* Keeps the internal animations contained */
    
    /* Typography */
    color: rgba(255, 255, 255, 0.7);
    font-size: 0.95rem;
    font-weight: 500;
    letter-spacing: -0.01em;
    text-decoration: none;
    
    /* Transitions: Using a Swift Out curve for a premium feel */
    background: transparent;
    border: 1px solid transparent;
    transition: 
        color 0.2s ease,
        background 0.3s ease,
        border-color 0.3s ease,
        transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), /* Custom spring */
        box-shadow 0.3s ease;
}

/* Hover State: The Lift & Glow */
.nav-link:hover {
    color: #ffffff;
    background: rgba(255, 255, 255, 0.06);
    border-color: rgba(255, 255, 255, 0.12);
    transform: translateY(-2px) scale(1.01);
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
}

/* Active State */
.nav-link.active {
    color: #ffffff;
    background: rgba(255, 255, 255, 0.1);
    border-color: rgba(255, 255, 255, 0.2);
    font-weight: 600;
}

/* Animated Side Indicator (The blue bar) */
.nav-link::before {
    content: "";
    position: absolute;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    width: 4px;
    height: 0; /* Hidden by default */
    background: #3b82f6;
    border-radius: 0 4px 4px 0;
    opacity: 0;
    transition: 
        height 0.3s cubic-bezier(0.4, 0, 0.2, 1),
        opacity 0.2s ease;
}

/* Show indicator slightly on hover */
.nav-link:hover::before {
    height: 12px;
    opacity: 0.5;
}

/* Fully expand indicator when active */
.nav-link.active::before {
    height: 24px;
    opacity: 1;
}

/* Interaction for Icons (optional) */
.nav-link svg, .nav-link i {
    transition: transform 0.3s ease;
}

.nav-link:hover svg, .nav-link:hover i {
    transform: scale(1.1);
    color: #3b82f6; /* Pops the icon color to match accent */
}

/* Press State: Physical feedback when clicked */
.nav-link:active {
    transform: translateY(0) scale(0.97);
    transition: all 0.1s ease;
}


/* --- MAIN LAYOUT --- */
.main {
    flex: 1;
    margin-left: 350px;
    padding: 30px;
    transition: margin-left 0.4s ease;
}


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


/* --- MODERN HAMBURGER --- */
.hamburger {
    position: fixed;
    top: 25px;
    left: 25px;
    width: 55px;
    height: 55px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 15px;
    background: rgba(13, 24, 63, 0.8);
    backdrop-filter: blur(10px);
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    z-index: 1001;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

/* HIDE HAMBURGER IF SIDEBAR IS OPEN */
.sidebar:not(.closed) ~ .hamburger {
    opacity: 0;
    visibility: hidden;
    transform: translateX(-20px);
}

.hamburger span {
    display: block;
    width: 28px;
    height: 3px;
    background: white;
    border-radius: 10px;
    transition: 0.3s;
}

/* MODERN CLOSE BUTTON INSIDE SIDEBAR */
.close-sidebar-wrapper {
    padding: 10px 0;
    margin-bottom: 20px;
    display: flex;
    justify-content: flex-end; /* Pushes the X to the right */
}

.close-btn {
    width: 45px;
    height: 45px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255, 75, 75, 0.1);
    color: var(--accent-red);
    border-radius: 12px;
    cursor: pointer;
    font-size: 1.2rem;
    transition: all 0.3s ease;
    border: 1px solid rgba(255, 75, 75, 0.2);
}

.close-btn:hover {
    background: var(--accent-red);
    color: white;
    transform: rotate(90deg); /* Modern spin effect */
}

/* --- QR GENERATOR DESIGN (PRESERVED & REFINED) --- */
/* --- QR GENERATOR SECTION --- */
/* Glass Container - Right Aligned */
/* --- QR GENERATOR SECTION & ALIGNMENT --- */
#qr-generator.section.active {
    display: flex;
    justify-content: flex-end; /* ALIGNMENT FIX: Move entire content to the right side */
    align-items: center; /* Center vertically */
    min-height: 100vh;
    padding: 60px 5vw; /* Fixed vertical pad, % right gutter */
    background: url('../path-to-your/bus-background.jpg') no-repeat center center fixed; /* Keep your background */
    background-size: cover;
    box-sizing: border-box;
    position: relative;
    overflow-x: hidden;
}

/* Section Title - Updated to align with the box */
.section-title {
    width: 65vw; /* Matches the width of your glass panel */
    max-width: 1200px;
    margin-right: 20px; /* Slight offset from the very right edge */
    margin-bottom: 20px; /* Space between title and the glass box */
    
    color: white;
    font-size: 16px; /* Small, professional, consistent with your UI */
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 2px;
    opacity: 0.8;
}

/* --- GLASS CONTAINER (The actual form box) --- */
/* 1. Main Section Container */
#qr-generator.section.active {
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: flex-end; /* Keeps everything right-aligned */
    min-height: 100vh;
    
    /* Accounting for your sidebar width (approx 260px) + 2% right margin */
    padding: 60px 20px;
    box-sizing: border-box;
    background: #0f172a; /* Fallback color */
    overflow-x: hidden;
}

/* 2. Section Title */
.section-title {
    width: 100%;
    max-width: 1200px;
    margin-bottom: 20px;
    color: white;
    font-size: 16px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 2px;
    opacity: 0.8;
    text-align: left; /* Align text to start of the glass box */
}

/* 3. The Glass Card */
#qr-generator .qr-generator {
    display: grid;
    grid-template-columns: 1.2fr 1fr;
    gap: 60px;
    background: rgba(255, 255, 255, 0.04);
    backdrop-filter: blur(25px);
    -webkit-backdrop-filter: blur(25px);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 40px;
    box-shadow: 0 40px 100px rgba(0, 0, 0, 0.5);
    width: 100%;
    max-width: 1100px;
    padding: 70px;
    position: relative;
    z-index: 10;

    /* --- THE MOVE --- */
    margin-left: 1%;  /* This pushes it away from the far left/sidebar */
    margin-right: 700px;
    margin-top: 50px;/* This lets the rest of the space sit on the right */
}
/* 4. Form Styling */
.form-section {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.input-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.input-group label {
    color: rgba(255, 255, 255, 0.7);
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
}

#qr-generator input, 
#qr-generator select {
    width: 100%;
    padding: 14px 18px;
    background: rgba(0, 0, 0, 0.3);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    color: white;
    font-size: 15px;
    outline: none;
    transition: all 0.3s ease;
}

#qr-generator input:focus, 
#qr-generator select:focus {
    border-color: #3b82f6;
    background: rgba(0, 0, 0, 0.5);
    box-shadow: 0 0 15px rgba(59, 130, 246, 0.2);
}

/* 5. QR Display Section */
.qr-section {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    background: rgba(255, 255, 255, 0.02);
    border-radius: 30px;
    padding: 30px;
    border: 1px solid rgba(255, 255, 255, 0.05);
}

#qrCode {
    width: 280px !important;
    height: 280px !important;
    background: white;
    padding: 15px;
    border-radius: 20px;
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
}

/* 6. Download Button */
.qr-section button {
    margin-top: 25px;
    width: 100%;
    max-width: 200px;
    background: #3b82f6;
    color: white;
    border: none;
    padding: 14px;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 700;
    text-transform: uppercase;
    cursor: pointer;
    transition: 0.3s;
}

.qr-section button:hover {
    background: #2563eb;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(37, 99, 235, 0.3);
}

/* 7. Responsive Tablet View */
@media(max-width: 1200px) {
    #qr-generator.section.active {
        padding-left: 20px; /* Collapse sidebar space on mobile/tablet if needed */
        align-items: center;
    }
    #qr-generator .qr-generator {
        grid-template-columns: 1fr;
        padding: 40px;
        max-width: 600px;
    }
}
/* ================= QR SCANNER CONTAINER ================= */
/* vehicle css */


#vehicle-data {
    position: absolute; /* allows free movement */
    top: 40%;           /* vertical center */
    left: 50%;          /* horizontal center */
    transform: translate(-50%, -50%); /* truly centers */
    padding: 25px;
    border-radius: 20px;
    background: rgba(255, 255, 255, 0.08);
    backdrop-filter: blur(15px);
    -webkit-backdrop-filter: blur(15px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    box-shadow: 0 8px 32px rgba(0,0,0,0.25);
    color: #fff;
    font-family: 'Segoe UI', Tahoma, sans-serif;
    transition: all 0.3s ease;
    max-height: 85vh;
    overflow-y: auto;
}



  #vehicle-data:hover {
    
    box-shadow: 0 12px 40px rgba(0,0,0,0.35);
  }

  /* Section Title */
  #vehicle-data > .section:first-child {
    font-size: 28px;
    font-weight: 600;
    margin-bottom: 20px;
    color: #fff;
  }

  /* Toolbar */
  .toolbar {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    margin-bottom: 15px;
    gap: 10px;
  }

  .search-bar {
    display: flex;
    align-items: center;
    gap: 12px;                 /* more space between icon and input */
    background: rgba(255, 255, 255, 0.1);
    border-radius: 16px;       /* slightly bigger corners */
    padding: 10px 14px;        /* taller and wider search bar */
    backdrop-filter: blur(10px);
}

.search-bar input {
    border: none;
    background: transparent;
    color: #fff;
    outline: none;
    font-size: 16px;           /* bigger text */
    width: 250px;              /* wider input box */
    padding: 6px 10px;         /* vertical padding inside input */
}

/* Filter Container */
.filter-container {
    display: flex;
    align-items: center;
    gap: 12px;                 /* space between date input & buttons */
}

.filter-container input,
.filter-container button {
    padding: 10px 16px;        /* taller buttons and date input */
    font-size: 15px;           /* bigger text */
    border-radius: 12px;       /* slightly bigger corners */
    border: none;
    cursor: pointer;
}

.filter-container input {
    background: rgba(255, 255, 255, 0.1);
    color: #fff;
    backdrop-filter: blur(10px);
    width: 180px;              /* wider date input */
}

.filter-container button {
    background: #3498db;
    color: #fff;
    transition: 0.3s;
}

.filter-container button:hover {
    background: #2980b9;
}
  /* Info Box */
  #vehicleDataBox {
    background: rgba(255,255,255,0.1);
    padding: 10px;
    border-radius: 12px;
    font-size: 13px;
    color: #fff;
    margin-bottom: 15px;
    backdrop-filter: blur(10px);
  }

  /* Table */
  .table-container {
    overflow-x: auto;
    border-radius: 12px;
    margin-bottom: 15px;
  }

  table.vehicle-datas {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
    color: #fff;
    min-width: 800px;
  }

  table.vehicle-datas th,
  table.vehicle-datas td {
    padding: 12px 10px;
    text-align: left;
    border-bottom: 1px solid rgba(255,255,255,0.1);
  }

  table.vehicle-datas th {
    background: rgba(255,255,255,0.05);
    font-weight: 600;
  }

  .status-pill {
    padding: 3px 8px;
    border-radius: 12px;
    font-size: 12px;
    background: #2ecc71;
    color: #fff;
    font-weight: 500;
  }

  /* Buttons Section */
 /* Buttons */
#buttonContainer {
    display: flex;
    justify-content: center;  /* center all button groups */
    gap: 20px;      
    flex-wrap: wrap;
}


#buttonContainer .export-section {
    display: flex;
    gap: 20px;  /* space between buttons inside each section */
    
}
#buttonContainer .remove-section {
    display: flex;
    gap: 20px;          /* space between buttons */
    margin-left: 230px;
     margin-top: 20px;
    justify-content: flex-end; /* pushes remove-section to the right */
}

  .action-button {
    padding: 15px 20px;
    border-radius: 12px;
    border: none;
    background: #3498db;
    color: #fff;
    cursor: pointer;
    font-size: 13px;
    transition: 0.3s;
    text-decoration: none;
    display: inline-block;
  }

  .action-button:hover {
    background: #2980b9;
  }

  /* Checkbox Label */
  .checkbox-label {
    display: flex;
    align-items: center;
    gap: 5px;
    font-size: 13px;
    color: #fff;
  }

  /* Responsive */
  @media (max-width: 768px) {
    #vehicle-data {
      padding: 15px;
    }
    .search-bar input {
      width: 120px;
    }
    .filter-container {
      flex-wrap: wrap;
      gap: 5px;
    }
    table.vehicle-datas {
      min-width: 600px;
      font-size: 12px;
    }
  }
  
  
  
  
  #vehicle-data .table-container {
    overflow-x: auto;
    border-radius: 12px;
    margin-bottom: 15px;
     max-height: 350px;
    overflow-y: auto;
    overflow-x: auto;
}

#vehicle-data table.vehicle-datas {
    width: 100%;
    border-collapse: collapse;
    font-size: 20px;       /* bigger text */
    min-width: 1000px;      /* allow table to be wider */
    color: #fff;
    background-color: #1e293b; /* your color */
}

#vehicle-data table.vehicle-datas th,
#vehicle-data table.vehicle-datas td {
    padding: 20px 40px;    /* bigger cells */
    text-align: left;
    border-bottom: 1px solid rgba(255,255,255,0.1);
    
}

#vehicle-data table.vehicle-datas th {
    background: rgba(255,255,255,0.05);
    font-weight: 600;
    font-size: 14px;
    
}

#vehicle-data .status-pill {
    padding: 5px 12px;      /* bigger pill */
    font-size: 13px;
    border-radius: 14px;
}

@media (max-width: 768px) {
    #vehicle-data table.vehicle-datas {
        min-width: 600px;
        font-size: 14px;
        
    }

    #vehicle-data table.vehicle-datas th,
    #vehicle-data table.vehicle-datas td {
        padding: 12px 10px;
        
    }
}
#vehicleTableHeader th {
    background-color: #1e293b;
}


/* ====================== */
/* Trip Table Content Styling */
/* ====================== */

/* 1. MAIN SECTION CONTAINER */
      /* 1. MAIN SECTION CONTAINER */
#trip-data {
    background: linear-gradient(135deg, #1b1e32 0%, #252943 100%);
    padding: 10px 16px; /* Spacious internal layout */
    border-radius: 25px;
    color: #ffffff;
    font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
    box-shadow: 0 15px 45px rgba(0, 0, 0, 0.6);
    border: 1px solid rgba(255, 255, 255, 0.1);
    margin-top: 30px;
    margin-right: 250px; /* Moves the container as requested */
    max-width: 1400px;
    position: relative;
}

/* 2. HEADER & CONTROLS */
.section-title {
    font-size: 1.6rem;
    font-weight: 800;
    text-transform: uppercase;
    color: #cbd5e0;
    margin-bottom: 25px;
    letter-spacing: 2px;
}

.search-bar {
    display: inline-flex;
    align-items: center;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 25px;
    padding: 12px 20px;
    width: 420px;
}

#tripSearchInput {
    background: transparent;
    border: none;
    color: #ffffff;
    margin-left: 10px;
    outline: none;
    width: 100%;
    font-size: 1.1rem;
}

/* Aligning filters to the right to match image */
.filter-container {
    float: right;
    margin-top: -65px; 
    display: flex;
    align-items: center;
    gap: 15px;
}

#filterDate {
    background: rgba(255, 255, 255, 0.15);
    border: none;
    border-radius: 10px;
    padding: 10px 15px;
    color: white;
    font-size: 1rem;
}

/* 3. THE SIGNATURE THICK WHITE BAR */
#trip-data::after {
    content: "";
    display: block;
   
    border-radius: 10px;
    margin: 30px 0 50px 0;
    clear: both;
}

/* 4. TABLE LETTERING & DESIGN */
.trip-table-container {
    max-height: 550px;
    overflow-y: auto;
    border-radius: 15px;
    background: rgba(0, 0, 0, 0.2);
}

.data-table {
    width: 100%;
    border-collapse: collapse;
}

/* The "Letters" inside the header */
.data-table thead th {
    position: sticky;
    top: 0;
    background: #1b1e32;
    z-index: 10;
    padding: 22px 15px;
    text-transform: uppercase;
    font-size: 0.85rem;
    font-weight: 700;
    letter-spacing: 2px; /* Professional dashboard spacing */
    color: #a0aec0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

/* The "Letters" inside the table cells */
.data-table td {
    padding: 28px 15px; /* Large vertical space for a "Big" look */
    text-align: center;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    font-size: 1.1rem;
    font-weight: 500;
    letter-spacing: 0.8px;
    color: #ffffff;
    transition: all 0.2s ease;
}

/* 5. TABLE HOVER EFFECTS */
.data-table tbody tr {
    transition: background 0.3s ease;
    cursor: pointer;
}

.data-table tbody tr:hover {
    background: rgba(255, 255, 255, 0.08); /* Frosted glass effect */
}

.data-table tbody tr:hover td {
    color: #3498db; /* Text turns blue on hover to match buttons */
    transform: scale(1.02); /* Very subtle pop effect */
}

/* 6. BUTTONS */
.action-btn, .db-action-button, .remove-button {
    background: #3498db !important;
    color: white !important;
    border: none !important;
    padding: 14px 28px !important;
    border-radius: 12px !important;
    cursor: pointer;
    text-decoration: none;
    font-size: 1rem;
    font-weight: 600;
    display: inline-block;
    transition: all 0.2s ease;
}

.action-btn:hover, .db-action-button:hover {
    background: #2980b9 !important;
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(52, 152, 219, 0.4);
}

.dashboard-buttons-container {
    display: flex;
    justify-content: center;
    gap: 15px;
    margin-top: 50px;
    flex-wrap: wrap;
}

.remove-button {
    background: #4a90e2 !important;
    padding: 16px 40px !important;
}

/* Glass Custom Scrollbar */
.trip-table-container::-webkit-scrollbar { width: 8px; }
.trip-table-container::-webkit-scrollbar-track { background: transparent; }
.trip-table-container::-webkit-scrollbar-thumb { 
    background: rgba(255, 255, 255, 0.2); 
    border-radius: 10px; 
}


/* 1. CONTAINER STYLING */
#add-admin {
    background: linear-gradient(135deg, #1b1e32 0%, #252943 100%);
    padding: 60px 100px;
    border-radius: 25px;
    color: #ffffff;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    box-shadow: 0 15px 45px rgba(0, 0, 0, 0.6);
    border: 1px solid rgba(255, 255, 255, 0.1);
    margin-top: 50px;
    margin-right: 150px;
    max-width: 800px; /* Slimmer for form readability */
}

/* 2. TITLE (Matches Trip Data) */
.section-title {
    font-size: 1.6rem;
    font-weight: 800;
    text-transform: uppercase;
    color: #cbd5e0;
    margin-bottom: 35px;
    letter-spacing: 2px;
}

/* 3. FORM LAYOUT */
.form-add-admin {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

/* 4. LABEL DESIGN (The "Letters") */
.form-add-admin label {
    font-size: 0.85rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    color: #a0aec0;
    margin-bottom: 5px;
}

/* 5. GLASSMORPHISM INPUTS & SELECT */
.form-add-admin input, 
.form-add-admin select {
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    padding: 15px 20px;
    color: #ffffff;
    font-size: 1.05rem;
    outline: none;
    transition: all 0.3s ease;
}

.form-add-admin input:focus, 
.form-add-admin select:focus {
    background: rgba(255, 255, 255, 0.15);
    border-color: #3498db;
    box-shadow: 0 0 10px rgba(52, 152, 219, 0.3);
}

/* Styling the Select dropdown options */
.form-add-admin select option {
    background: #1b1e32;
    color: white;
}

/* 6. SUBMIT BUTTON (Matching your blue theme) */
.form-add-admin button[name="add_admin"] {
    background: #3498db !important;
    color: white !important;
    border: none !important;
    padding: 18px !important;
    border-radius: 12px !important;
    font-size: 1.1rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    cursor: pointer;
    margin-top: 20px;
    transition: all 0.3s ease;
}

.form-add-admin button[name="add_admin"]:hover {
    background: #2980b9 !important;
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(52, 152, 219, 0.4);
}

/* Placeholder color */
.form-add-admin input::placeholder {
    color: rgba(255, 255, 255, 0.3);
}




/* 1. MAIN SECTION CONTAINER */
#change-password {
    background: linear-gradient(135deg, #1b1e32 0%, #252943 100%);
    padding: 60px 100px; /* Spacious internal layout matching your request */
    border-radius: 25px;
    color: #ffffff;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    box-shadow: 0 15px 45px rgba(0, 0, 0, 0.6);
    border: 1px solid rgba(255, 255, 255, 0.1);
    margin-top: 50px;
    margin-right: 150px;
    max-width: 800px; /* Slimmer max-width for forms compared to tables */
}

/* 2. HEADER */
.section-title {
    font-size: 1.6rem;
    font-weight: 800;
    text-transform: uppercase;
    color: #cbd5e0;
    margin-bottom: 35px;
    letter-spacing: 2px;
}

/* 3. FORM LAYOUT */
.form-change-password {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

/* 4. LABEL DESIGN (The "Letters") */
.form-change-password label {
    font-size: 0.85rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    color: #a0aec0;
    margin-bottom: 5px;
}

/* 5. GLASSMORPHISM INPUTS */
.form-change-password input {
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    padding: 15px 20px;
    color: #ffffff;
    font-size: 1.05rem;
    outline: none;
    transition: all 0.3s ease;
}

.form-change-password input:focus {
    background: rgba(255, 255, 255, 0.15);
    border-color: #3498db;
    box-shadow: 0 0 12px rgba(52, 152, 219, 0.3);
}

.form-change-password input::placeholder {
    color: rgba(255, 255, 255, 0.3);
}

/* 6. SUBMIT BUTTON (High-Tech Blue) */
.form-change-password button[name="change_password"] {
    background: #3498db !important;
    color: white !important;
    border: none !important;
    padding: 18px !important;
    border-radius: 12px !important;
    font-size: 1.1rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    cursor: pointer;
    margin-top: 25px;
    transition: all 0.3s ease;
}

.form-change-password button[name="change_password"]:hover {
    background: #2980b9 !important;
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(52, 152, 219, 0.4);
}




#backup-panel {
    background: rgba(255, 255, 255, 0.08);
    backdrop-filter: blur(15px);
    -webkit-backdrop-filter: blur(15px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 20px;
    padding: 25px;
    color: #fff;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.25);
    font-family: 'Segoe UI', Tahoma, sans-serif;
    margin-right:250px ;
}

/* 2. Section Title */
.section-title {
    font-size: 24px;
    font-weight: 600;
    margin-bottom: 20px;
    letter-spacing: 1px;
}

/* 3. Search Bar Modern Look */
.search-bar {
    display: flex;
    align-items: center;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    padding: 8px 15px;
    margin-bottom: 15px;
    width: fit-content;
}

.search-bar input {
    background: transparent;
    border: none;
    color: #fff;
    outline: none;
    margin-right: 10px;
    width: 250px;
}

/* 4. BUTTONS - Inline and Uniform */
#backup-panel div:has(> #backupRemoveSelected) {
    display: flex;
    gap: 12px;
    margin-bottom: 20px;
    align-items: center;
}

#backupRemoveSelected, #backupRestoreSelected {
    padding: 10px 20px;
    border-radius: 10px;
    border: none;
    color: white;
    font-weight: 500;
    cursor: pointer;
    transition: 0.3s ease;
    display: flex;
    align-items: center;
    gap: 8px;
}

#backupRemoveSelected {
    background: #e74c3c; /* Red for Delete */
}

#backupRestoreSelected {
    background: #27ae60; /* Green for Restore */
}

#backupRemoveSelected:hover, #backupRestoreSelected:hover {
    filter: brightness(1.2);
    transform: translateY(-2px);
}

/* 5. Table Styling */
.backup-table-container {
    overflow-x: auto;
    border-radius: 12px;
}

table.vehicle-datas {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
    
}

table.vehicle-datas th {
    background: rgba(255, 255, 255, 0.05);
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    color: #cbd5e0;
    
}

table.vehicle-datas td {
    padding: 12px 15px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}

/* Zebra striping for better readability */
table.vehicle-datas tr:hover {
    background: rgba(255, 255, 255, 0.03);
}









/* 1. Main Panel Styling */
#trip-backup-panel {
    background: rgba(255, 255, 255, 0.08);
    backdrop-filter: blur(15px);
    -webkit-backdrop-filter: blur(15px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 20px;
    padding: 25px;
    color: #fff;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
    font-family: 'Segoe UI', Tahoma, sans-serif;
    margin-right: 280px;
}

/* 2. Toolbar Alignment (Search + Buttons in one line) */
.backup-toolbar {
    display: flex;
    align-items: center; /* Pantay ang gitna horizontally */
    justify-content: flex-start; 
    gap: 15px;           /* Distansya sa pagitan ng search at buttons */
    margin-bottom: 20px;
    flex-wrap: wrap;     /* Para hindi masira sa maliit na screen */
}

/* 3. Search Bar Styling */
.search-bar {
    display: flex;
    align-items: center;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    padding: 8px 15px;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.search-bar input {
    background: transparent;
    border: none;
    color: #fff;
    outline: none;
    width: 250px;
}

/* 4. Button Group & Design */
.button-group {
    display: flex;
    gap: 10px;
}

#tripBackupRemoveSelected, 
#tripBackupRestoreSelected {
    padding: 10px 18px;
    border-radius: 10px;
    border: none;
    color: white;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: 0.3s;
    white-space: nowrap;
}

#tripBackupRemoveSelected { background: #FF4C4C; }
#tripBackupRestoreSelected { background: #4CAF50; }

#tripBackupRemoveSelected:hover, 
#tripBackupRestoreSelected:hover {
    filter: brightness(1.2);
    transform: translateY(-1px);
}

/* 5. Scrollable Table & Sticky Header */
.trip-backup-table-container {
    max-height: 450px;        /* Limitadong taas para hindi mahaba ang page */
    overflow-y: auto;         /* Vertical scroll */
    overflow-x: auto;         /* Horizontal scroll para sa maraming columns */
    border-radius: 12px;
    background: rgba(0, 0, 0, 0.2);
}

.vehicle-datas {
    width: 100%;
    border-collapse: collapse;
}

/* Sticky Header Logic */
.vehicle-datas thead th {
    position: sticky;
    top: 0;
    background: #1b1e32;      /* Kulay ng header para hindi transparent habang nag-scroll */
    z-index: 5;
    padding: 15px;
    text-align: left;
    border-bottom: 2px solid rgba(255, 255, 255, 0.1);
}

.vehicle-datas td {
    padding: 12px 15px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}

/* Scrollbar Style */
.trip-backup-table-container::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}
.trip-backup-table-container::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.2);
    border-radius: 10px;
}

</style>


</head>
<script src="https://cdn.jsdelivr.net/npm/jsqr/dist/jsQR.js"></script>

<body>
    
 <div class="sidebar closed" id="sidebar">
    <div class="profile">
        <div class="close-btn" onclick="toggleSidebar()">✕</div>
        
        <span><?php echo htmlspecialchars($loggedInUser); ?></span>
    </div>

    <div class="nav-container" style="flex: 1; display: flex; flex-direction: column;">
        <div class="nav-link active" onclick="setActive(this); showSection('qr-generator');" id="nav-qr-generator">QR Generator</div>  
        <div class="nav-link" onclick="setActive(this); showSection('qr-scanner');" id="nav-qr-scanner">QR Scanner</div>
        <div class="nav-link" onclick="setActive(this); showSection('vehicle-data');" id="nav-vehicle-data">Vehicle Data</div>
        <div class="nav-link" onclick="setActive(this); showSection('trip-data');" id="nav-trip-data">Trip Data</div>
        <div class="nav-link" onclick="setActive(this); showSection('backup-panel');" id="nav-backup-panel">Vehicle Backup</div>
        <div class="nav-link" onclick="setActive(this); showSection('trip-backup-panel');" id="nav-trip-backup">Trip Backup</div>
        
        

        <hr style="border: 0; border-top: 1px solid rgba(255,255,255,0.05); margin: 15px 0;">

        <div class="nav-link" onclick="setActive(this); showSection('add-admin');" id="nav-add-admin">Add Admin</div>
        <div class="nav-link" onclick="setActive(this); showSection('change-password');" id="nav-change-password">Password</div>
        <div class="nav-link" onclick="window.location.href='driver_locations.php';" id="nav-gps">GPS Tracking</div>
        <!-- New Information Button -->
<div class="nav-link" onclick="setActive(this); window.location.href='Information.php';" id="nav-info">Information</div>
        <div class="nav-link" onclick="window.location='actlog.php';" id="nav-activity-log">Activity Log</div>
        
        
        <div class="nav-link logout-link" id="nav-logout" onclick="confirmLogout();">Log Out</div>
    </div>
</div>

<button id="hamburgerBtn" class="hamburger" onclick="toggleSidebar()">
    <span></span>
    <span></span>
    <span></span>
</button>

  <div class="main">
    <div class="logo-container">
<img src="NEW_DESIGNS.png" alt="Lucita A Agdon Shuttle Service">
</div>

    <div id="qrContainer" style="display: flex; gap: 40px; flex-wrap: wrap; justify-content: center; padding: 50px;">
  <!-- ================= QR GENERATOR ================= -->
  <div id="qr-generator" class="section">
    <div class="section-title">QR Generator</div>
    <div class="qr-generator">
      <div class="form-section">
        <label>Full Name:</label>
        <input type="text" id="fullName" placeholder="Enter full name" />

        <label>Plate Number:</label>
        <input type="text" id="plateNumber" placeholder="Enter plate number" />

        <label>Type Vehicle:</label>
        <select id="vehicleType">
          <option value="">-- Select Vehicle --</option>
          <option value="Van">Van</option>
          <option value="Bus">Bus</option>
        </select>

        <label>Route:</label>
        <select id="route">
          <option value="">Select a route</option>
          <option value="Palapala">PALAPALA</option>
          <option value="Imus">IMUS</option>
          <option value="Walter">WALTER</option>
          <option value="Kadiwa">KADIWA</option>
          <option value="Bayan">BAYAN</option>
          <option value="Parklane">PARKLANE</option>
          <option value="GMA">GMA</option>
          <option value="Paliparan">PALIPARAN</option>
          <option value="Silang Church">SILANG CHURCH</option>
          <option value="Silang Premiere">SILANG PREMIER</option>
          <option value="Langkaan">LANGKAAN</option>
          <option value="Monterey">MONTEREY</option>
          <option value="Sunnybrook">SUNNYBROOK</option>
          <option value="Malabon">MALABON</option>
          <option value="Tejero">TEJERO</option>
          <option value="Amadeo">AMADEO</option>
          <option value="Javalera">JAVALERA</option>
          <option value="Tagaytay">TAGAYTAY</option>
          <option value="Trece">TRECE</option>
          <option value="Hugo Perez">HUGO PEREZ</option>
          <option value="Indang">INDANG</option>
          <option value="Naic">NAIC</option>
          <option value="Cabuco">CABUCO</option>
          <option value="Paradahan">PARADAHAN</option>
          <option value="Manggahan">MANGGAHAN</option>
          <option value="Biclatan">BICLATAN</option>
        </select>

        <label>Status:</label>
        <select id="status">
          <option value="">-- Select Status --</option>
          <option value="INCOMING">INCOMING</option>
          <option value="OUTGOING">OUTGOING</option>
          <option value="Checking">CHECKING</option>
        </select>
      </div>

      <div class="qr-section">
        <img id="qrCode" src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=Hello" alt="QR Code" />
        <button onclick="generateAndDownloadQRCode()">Download QR</button>
      </div>
    </div>
  </div>

  <!-- ================= QR SCANNER ================= -->
  
      
<div id="qr-scanner" class="section"
style="
display:flex;
flex-wrap:wrap;
gap:40px;
background: rgba(30,41,59,0.4);
backdrop-filter: blur(20px);
border-radius:32px;
padding:50px;
width:950px;
max-width:95vw;
margin:auto;
">

    <div class="qrTitle"
    style="
    width:100%;
    color:white;
    font-size:18px;
    font-weight:700;
    text-transform:uppercase;
    ">
    QR Scanner
    </div>

    <!-- LEFT SIDE -->
    <div class="qrForm"
    style="
    flex:1;
    display:flex;
    flex-direction:column;
    gap:12px;
    ">

      <label style="font-size:10px;font-weight:700;color:rgba(255,255,255,0.4);text-transform:uppercase;">Full Name:</label>
      <input type="text" id="scanFullName" readonly
      style="background:rgba(15,23,42,0.6);border:1px solid rgba(255,255,255,0.05);border-radius:10px;padding:12px;color:white;">

      <label style="font-size:10px;font-weight:700;color:rgba(255,255,255,0.4);text-transform:uppercase;">Plate Number:</label>
      <input type="text" id="scanPlateNumber" readonly
      style="background:rgba(15,23,42,0.6);border:1px solid rgba(255,255,255,0.05);border-radius:10px;padding:12px;color:white;">

      <label style="font-size:10px;font-weight:700;color:rgba(255,255,255,0.4);text-transform:uppercase;">Type Vehicle:</label>
      <input type="text" id="scanVehicleType" readonly
      style="background:rgba(15,23,42,0.6);border:1px solid rgba(255,255,255,0.05);border-radius:10px;padding:12px;color:white;">

      <label style="font-size:10px;font-weight:700;color:rgba(255,255,255,0.4);text-transform:uppercase;">Route:</label>
      <input type="text" id="scanRoute" readonly
      style="background:rgba(15,23,42,0.6);border:1px solid rgba(255,255,255,0.05);border-radius:10px;padding:12px;color:white;">

      <label style="font-size:10px;font-weight:700;color:rgba(255,255,255,0.4);text-transform:uppercase;">Status:</label>
      <input type="text" id="scanStatus" readonly
      style="background:rgba(15,23,42,0.6);border:1px solid rgba(255,255,255,0.05);border-radius:10px;padding:12px;color:white;">

    </div>

    <!-- RIGHT SIDE -->
    <div class="qrCamera"
    style="
    flex:1;
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    background:rgba(255,255,255,0.02);
    border-radius:24px;
    padding:30px;
    ">

      <video id="video" width="320" height="240"
      style="
      background:white;
      border-radius:20px;
      margin-bottom:20px;
      "></video>

      <p id="qrResult" style="color:white;"></p>

      <div class="qrButtons"
      style="
      display:flex;
      gap:12px;
      width:100%;
      ">

        <button onclick="startScanner()"
        style="
        flex:1;
        padding:12px;
        background:#3b82f6;
        color:white;
        border:none;
        border-radius:12px;
        cursor:pointer;
        ">
        Start Camera Scanner
        </button>

        <button onclick="stopScanner()"
        style="
        flex:1;
        padding:12px;
        background:#3b82f6;
        color:white;
        border:none;
        border-radius:12px;
        cursor:pointer;
        ">
        Stop Camera Scanner
        </button>

      </div>
    </div>

</div>




<div class="app-viewport">
    

<div id="vehicle-data" class="section">
  <div class="section-title">Vehicle Management</div>

  <div class="toolbar">
    <div class="search-bar">
      <span id="searchIcon">🔍</span>
      <input type="text" id="searchInput" placeholder="Search vehicles, drivers, or routes...">
      <i id="clearSearch" title="Clear Search" style="display:none; cursor:pointer;">❌</i>
    </div>

    <div class="filter-container">
      <input type="date" id="filterDateVehicle">
      <button type="button" class="action-btn" onclick="filterByDateVehicle()">Filter</button>
      <button type="button" class="action-btn" onclick="clearDateFilterVehicle()">Clear</button>
    </div>
  </div>

  <div id="vehicleDataBox" style="padding: 10px; background: #f1f5f9; border-radius: 8px; font-size: 13px; color: #64748b; margin-bottom: 15px;">
    ℹ️ Showing all active vehicle records.
  </div>

  <div class="table-container">
    <table class="vehicle-datas" id="vehicleTable">
      <thead>
        <tr>
          <th><input id="vehicleSelectAll" type="checkbox"></th>
          <th>ID</th>
          <th>Driver Name</th>
          <th>Plate Number</th>
          <th>Type</th>
          <th>Route</th>
          <th>Status</th>
          <th>Count</th>
          <th>Date & Time</th>
        </tr>
      </thead>
      <tbody id="vehicleTableBody">
        <tr>
          <td><input type="checkbox"></td>
          <td>001</td>
          <td>Juan Dela Cruz</td>
          <td>ABC-1234</td>
          <td>Truck</td>
          <td>North Loop</td>
          <td><span class="status-pill">Active</span></td>
          <td>12</td>
          <td>2024-05-20 10:30 AM</td>
        </tr>
      </tbody>
    </table>
  </div>

  <div id="buttonContainer">
    <div class="grid-buttons">
      
   

      <div class="export-section">
        <a href="#" id="exportAM" class="action-button">Export AM</a>
        <a href="#" id="exportPM" class="action-button">Export PM</a>
         <button id="removeVehicleButton" class="action-button">Remove Selected</button>
      </div>

    </div>
  </div>
</div>
</div>







<div id="trip-data" class="section">
  <div class="section-title">Trip Data</div>

  <div class="search-bar">
    <i>🔍</i>
    <input id="tripSearchInput" placeholder="Search" onkeyup="searchTrips(this.value)">
    <i id="tripClearSearch" style="display:none; cursor:pointer;" onclick="clearSearch()">❌</i>
  </div>

  <div class="filter-container" style="display: flex; align-items: center; gap: 10px;">
    <input type="date" id="filterDate" style="margin-bottom:0px;" />
    <div class="button-container">
      <button type="button" class="action-btn" onclick="filterTripByDate()">Filter</button>
      <button type="button" class="action-btn" onclick="clearTripDateFilter()">Clear</button>
    </div>
  </div>

  <div id="searchResults"></div>

  <div class="data-box" id="tripDataBox">Trip data will display here.</div>

  <div class="trip-table-container">
    <table class="data-table" id="tripTable" style="display:none;">
      <thead>
        <tr>
          <th><input id="tripSelectAll" type="checkbox"></th>
          <th>ID</th>
          <th>DRIVER_NAME</th>
          <th>PLATE_NUMBER</th>
          <th>FACTORY</th>
          <th>VEHICLE_TYPE</th>
          <th>ROUTE</th>
          <th>STATUS</th>
          <th>COUNT</th>
          <th>DATE AND TIME</th>
        </tr>
      </thead>
      <tbody id="tripTableBody"></tbody>
    </table>
  </div>
  


  <div class="dashboard-buttons-container">
    <a href="daily.php" class="db-action-button">Daily</a>
    <a href="daily-cut.php" class="db-action-button">Daily Cutoff</a>
    <a href="cuttoff.php" class="db-action-button">Cutoff</a>
    <a href="incoming-am.php" class="db-action-button">Incoming AM</a>
    <a href="incoming-pm.php" class="db-action-button">Incoming PM</a>
    <a href="am-outgoing.php" class="db-action-button">Outgoing AM</a>
    <a href="outgoing-pm.php" class="db-action-button">Outgoing PM</a>
    <a href="summary.php" class="db-action-button">Summary</a>
    <button id="removeButton" class="remove-button">Remove Selected</button>
  </div>
</div>



 




<div class="container">
    <div id="add-admin" class="section">
      <div class="section-title">Add New Admin</div>
      <form method="POST" action="" class="form-add-admin">
        <label>Full Name:</label>
        <input type="text" name="username" placeholder="Enter full name" required />

        <label>Password:</label>
        <input type="password" name="password" placeholder="Enter password" 
               pattern="(?=.*[A-Z]).{8,}" 
               title="Password must be at least 8 characters and include at least 1 uppercase letter" 
               required />

        <label>Confirm Password:</label>
        <input type="password" name="confirm_password" placeholder="Confirm password" 
               pattern="(?=.*[A-Z]).{8,}" 
               title="Password must be at least 8 characters and include at least 1 uppercase letter" 
               required />

        <label>Role:</label>
        <select name="role" required>
          <option value="">-- Select Role --</option>
          <option value="admin">Admin</option>
          <option value="subadmin">SubAdmin</option>
          <option value="employee">Coordinator</option>
        </select>

        <button type="submit" name="add_admin">Add Admin</button>
      </form>
    </div>

    <div id="change-password" class="section">
      <div class="section-title">Change Password</div>
      <form method="POST" action="" class="form-change-password">
        <label>Username:</label>
        <input type="text" name="change_username" placeholder="Enter username" required />

        <label>New Password:</label>
        <input type="password" name="new_password" placeholder="Enter new password"
               pattern="(?=.*[A-Z]).{8,}"
               title="Password must be at least 8 characters and include at least 1 uppercase letter"
               required />

        <label>Confirm New Password:</label>
        <input type="password" name="confirm_password" placeholder="Confirm new password"
               pattern="(?=.*[A-Z]).{8,}"
               title="Password must be at least 8 characters and include at least 1 uppercase letter"
               required />

        <button type="submit" name="change_password">Change Password</button>
      </form>
    </div>





<div id="backup-panel" class="section">
  <div class="section-title">Vehicle Backup</div>

  <div class="search-bar">
    <input type="text" id="backupSearchInput" placeholder="Search vehicles...">
    <i id="clearBackupSearch" title="Clear Search">❌</i>
  </div>

  <div>
    <button id="backupRemoveSelected">
      🗑 Remove Selected
    </button>

    <button id="backupRestoreSelected">
      ♻ Restore Selected
    </button>
  </div>

  <div class="backup-table-container">
    <table class="vehicle-datas" id="backupTableV">
      <thead>
        <tr>
          <th><input type="checkbox" id="backupSelectAllV"></th>
          <th>Backup ID</th>
          <th>Trip ID</th>
          <th>Name</th>
          <th>Plate</th>
          <th>Vehicle Type</th>
          <th>Route</th>
          <th>Status</th>
          <th>Count</th>
          <th>Deleted At</th>
          <th>Scanned At</th>
          <th>Factory 1</th>
          <th>Factory 2</th>
        </tr>
      </thead>
      <tbody id="backupTableBodyV"></tbody>
    </table>
  </div>
</div>



<div id="trip-backup-panel" class="section" style="display:none;">
  <div class="section-title">Trip Backup</div>

  <div class="backup-toolbar">
    
    <div class="search-bar">
      <input type="text" id="tripBackupSearch" placeholder="Search...">
      <span id="tripBackupClear" title="Clear Search">❌</span>
    </div>

    <div class="button-group">
      <button id="tripBackupRemoveSelected">
        🗑 Remove all backup
      </button>

      <button id="tripBackupRestoreSelected">
        ♻ Restore all backup
      </button>
    </div>

  </div>

  <div class="trip-backup-table-container">
    <table id="tripBackupTable" class="vehicle-datas">
      <thead>
        <tr>
          <th><input type="checkbox" id="tripBackupSelectAll"></th>
          <th>Backup ID</th>
          <th>Trip ID</th>
          <th>Driver Name</th>
          <th>Plate</th>
          <th>Vehicle Type</th>
          <th>Route</th>
          <th>Status</th>
          <th>Count</th>
          <th>Deleted At</th>
          <th>Scanned At</th>
          <th>Factory 1</th>
          <th>Factory 2</th>
        </tr>
      </thead>
      <tbody id="tripBackupTableBody"></tbody>
    </table>
  </div>
</div>






  <script src="https://cdn.jsdelivr.net/npm/jsqr/dist/jsQR.js"></script>

    <script>

  
  const vehicleSearchInput = document.getElementById("searchInput");
  const vehicleClearBtn = document.getElementById("clearSearch");
  const vehicleTable = document.getElementById("vehicleTable");
  const vehicleTbody = document.getElementById("vehicleTableBody");
  const vehicleDataBox = document.getElementById("vehicleDataBox");

  function filterVehicleTable() {
      const query = vehicleSearchInput.value.trim().toLowerCase();

      vehicleClearBtn.style.display = query ? "inline" : "none";
      vehicleTable.style.display = "table"; 
      vehicleDataBox.style.display = "none";

      let hasMatch = false;

      Array.from(vehicleTbody.rows).forEach(row => {
          const rowText = Array.from(row.cells)
              .map(cell => cell.textContent.toLowerCase())
              .join(" ");
          if (rowText.includes(query)) {
              row.style.display = "";
              hasMatch = true;
          } else {
              row.style.display = "none";
          }
      });

      if (!hasMatch) {
          vehicleDataBox.textContent = "No results found.";
          vehicleDataBox.style.display = "block";
          vehicleTable.style.display = "none";
      }
  }

  function clearVehicleSearch() {
      vehicleSearchInput.value = "";
      vehicleClearBtn.style.display = "none";
      Array.from(vehicleTbody.rows).forEach(row => row.style.display = "");
      vehicleTable.style.display = "table";
      vehicleDataBox.style.display = "none";
  }

  vehicleSearchInput.addEventListener("input", filterVehicleTable);
  vehicleClearBtn.addEventListener("click", clearVehicleSearch);


  
  const tripSearchInput = document.getElementById("tripSearchInput");
  const tripClearBtn = document.getElementById("tripClearSearch");
  const tripTable = document.getElementById("tripTable");
  const tripTbody = document.getElementById("tripTableBody");
  const tripDataBox = document.getElementById("tripDataBox");

  function searchTrips(query) {
      const q = query.trim().toLowerCase();

      tripClearBtn.style.display = q ? "inline" : "none";
      tripTable.style.display = "table"; 
      tripDataBox.style.display = "none";

      let hasMatch = false;

      Array.from(tripTbody.rows).forEach(row => {
          const rowText = Array.from(row.cells)
              .map(cell => cell.textContent.toLowerCase())
              .join(" ");
          if (rowText.includes(q)) {
              row.style.display = "";
              hasMatch = true;
          } else {
              row.style.display = "none";
          }
      });

      if (!hasMatch) {
          tripDataBox.textContent = "No results found.";
          tripDataBox.style.display = "block";
          tripTable.style.display = "none";
      }
  }

  function clearTripSearch() {
      tripSearchInput.value = "";
      tripClearBtn.style.display = "none";
      Array.from(tripTbody.rows).forEach(row => row.style.display = "");
      tripTable.style.display = "table";
      tripDataBox.style.display = "none";
  }

  tripSearchInput.addEventListener("input", (e) => searchTrips(e.target.value));
  tripClearBtn.addEventListener("click", clearTripSearch);


  
  
  function showSection(sectionId) {

    // hide all sections
    const sections = document.querySelectorAll('.section');
    sections.forEach(section => {
        section.style.display = "none";
    });

    // show selected section
    const activeSection = document.getElementById(sectionId);
    if(activeSection){
        activeSection.style.display = "block";
    }
}

// highlight active menu
function setActive(element){
    const links = document.querySelectorAll('.nav-link');
    links.forEach(link => link.classList.remove('active'));

    element.classList.add('active');
}

// default page
document.addEventListener("DOMContentLoaded", function(){
    showSection('vehicle-data'); 
});
  
  
  
  //---revised
 // ------------------- LOG FUNCTION -------------------
function logAction(action) {
    fetch('log_action.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=' + encodeURIComponent(action)
    }).catch(err => console.error('Logging failed:', err));
}

// ------------------- QR GENERATOR -------------------
function generateAndDownloadQRCode() {
    const fullName = document.getElementById('fullName').value;
    const plateNumber = document.getElementById('plateNumber').value;
    const vehicleType = document.getElementById('vehicleType').value;
    const route = document.getElementById('route').value;
    const status = document.getElementById('status').value;

    if (!fullName || !plateNumber || !vehicleType || !route || !status) {
        alert("Please fill in all fields before generating QR.");
        return;
    }

    // Create QR data string
    const qrData = `Name: ${fullName}\nPlate: ${plateNumber}\nVehicle: ${vehicleType}\nRoute: ${route}\nStatus: ${status}`;
    const qrURL = `https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=${encodeURIComponent(qrData)}`;

    // ------------------- LOG GENERATION -------------------
    logAction(`Generated QR for ${fullName}, Plate: ${plateNumber}, Vehicle: ${vehicleType}, Route: ${route}, Status: ${status}`);

    // Load image and convert to canvas to bypass CORS
    const img = new Image();
    img.crossOrigin = "anonymous"; 
    img.src = qrURL;
    img.onload = function() {
        const canvas = document.createElement('canvas');
        canvas.width = img.width;
        canvas.height = img.height;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(img, 0, 0);

        // Show QR in page
        const dataURL = canvas.toDataURL('image/png');
        document.getElementById('qrCode').src = dataURL;

        // Create downloadable link
        const a = document.createElement('a');
        a.href = dataURL;
        a.download = `${fullName}_QR.png`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);

        // ------------------- OPTIONAL: LOG DOWNLOAD -------------------
        logAction(`Downloaded QR for ${fullName}, Plate: ${plateNumber}`);
    }
}


// ------------------- VIDEO & STATE -------------------
let video = document.getElementById('video');
let qrResult = document.getElementById('qrResult');
let scanning = false;
let stream = null;
const cooldown = 3 * 60 * 1000; // 3 minutes
const scannedCodes = {};

// ------------------- LOG FUNCTION -------------------
function logAction(action) {
    fetch('log_action.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=' + encodeURIComponent(action)
    }).catch(err => console.error('Logging failed:', err));
}

// ------------------- BEEP SOUND -------------------
function playBeep() {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const oscillator = ctx.createOscillator();
        const gainNode = ctx.createGain();
        oscillator.type = 'square';
        oscillator.frequency.setValueAtTime(1000, ctx.currentTime);
        gainNode.gain.setValueAtTime(0.2, ctx.currentTime);
        oscillator.connect(gainNode);
        gainNode.connect(ctx.destination);
        oscillator.start();
        oscillator.stop(ctx.currentTime + 0.15);
    } catch (e) {
        console.warn('Beep sound not supported', e);
    }
}

// ------------------- HANDLE SCANNED QR -------------------
function handleQRData(qrData) {
    if (!qrData) return;

    const now = Date.now();
    let history = JSON.parse(localStorage.getItem("scannedCodes") || "{}");

    // Cleanup expired scans
    for (let code in history) {
        if (now - history[code] > cooldown) delete history[code];
    }

    // Check cooldown
    if (history[qrData] && now - history[qrData] < cooldown) {
        const remaining = Math.ceil((cooldown - (now - history[qrData])) / 1000);
        qrResult.textContent = `QR already scanned! Wait ${remaining} sec.`;
        return;
    }

    // Save new scan
    history[qrData] = now;
    localStorage.setItem("scannedCodes", JSON.stringify(history));

    playBeep();

    // Parse QR data
    const lines = qrData.split('\n');
    if (lines.length < 5) {
        qrResult.textContent = 'Invalid QR format!';
        return;
    }

    const fullName = lines[0].split(':')[1]?.trim() || '';
    const plateNumber = lines[1].split(':')[1]?.trim() || '';
    const vehicleType = lines[2].split(':')[1]?.trim() || '';
    const route = lines[3].split(':')[1]?.trim() || '';
    const status = (lines[4].split(':')[1]?.trim() || '').toUpperCase();

    document.getElementById('scanFullName').value = fullName;
    document.getElementById('scanPlateNumber').value = plateNumber;
    document.getElementById('scanVehicleType').value = vehicleType;
    document.getElementById('scanRoute').value = route;
    document.getElementById('scanStatus').value = status;

    qrResult.textContent = ['INCOMING', 'OUTGOING', 'CHECKING'].includes(status) 
        ? status + ' Checking...' 
        : 'Unknown Status!';

    // Send to backend
    fetch('save_trip.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ 
            name: fullName, 
            plate: plateNumber, 
            type: vehicleType, 
            route, 
            status 
        })
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            qrResult.textContent = status + ' Saved!';
            loadTripData();

            // Log scan action
            logAction(`Scanned QR for ${fullName}, Plate: ${plateNumber}, Vehicle: ${vehicleType}, Route: ${route}, Status: ${status}`);
        } else {
            qrResult.textContent = status + ' Error saving!';
        }
    })
    .catch(() => qrResult.textContent = status + ' Error saving!');
}

// ------------------- START SCANNER -------------------
function startScanner() {
    if (scanning) return;
    stopScanner();

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        alert('Camera not supported on this browser.');
        return;
    }

    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
        .then(s => {
            stream = s;
            video.srcObject = stream;
            video.setAttribute('playsinline', true);
            video.play();
            scanning = true;
            qrResult.textContent = 'Scanning...';

            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d');

            function scanFrame() {
                if (!scanning) return;

                if (video.readyState === video.HAVE_ENOUGH_DATA) {
                    canvas.width = video.videoWidth;
                    canvas.height = video.videoHeight;
                    context.drawImage(video, 0, 0, canvas.width, canvas.height);
                    const imageData = context.getImageData(0, 0, canvas.width, canvas.height);
                    const code = jsQR(imageData.data, imageData.width, imageData.height, { inversionAttempts: "dontInvert" });

                    if (code) handleQRData(code.data);
                }

                requestAnimationFrame(scanFrame);
            }

            scanFrame();
        })
        .catch(err => {
            console.error('Camera error:', err);
            alert('Camera permission denied or not available.');
        });
}

// ------------------- STOP SCANNER -------------------
function stopScanner() {
    if (!scanning && !stream) return;
    if (stream) {
        stream.getTracks().forEach(track => track.stop());
        video.srcObject = null;
        stream = null;
    }
    scanning = false;
    qrResult.textContent = 'Camera scanner stopped.';
}

// ------------------- AUTO START -------------------
document.addEventListener('DOMContentLoaded', () => {
    startScanner();
});



// ---------- vehicle data ====
  
  function loadVehicleData({ initialLoad = true } = {}) {
      const dataBox = document.getElementById("vehicleDataBox");
      const table = document.getElementById("vehicleTable");
      const tbody = document.getElementById("vehicleTableBody");

      if (initialLoad) {
          dataBox.innerText = "Loading vehicle data...";
          table.style.display = "none";
      }

      fetch("fetch_vehicle_data.php")
          .then(res => res.json())
          .then(rows => {
              tbody.innerHTML = "";
              if (!rows.length) {
                  dataBox.innerText = "No vehicle data found.";
                  table.style.display = "none";
                  return;
              }

              dataBox.innerText = "";
              table.style.display = "table";

              rows.forEach(r => {
                  const tr = document.createElement("tr");
                  tr.dataset.id = r.id;
                  tr.innerHTML = `
                      <td><input type="checkbox" class="vehicleRowSelect"></td>
                      <td>${r.id}</td>
                      <td>${r.name}</td>
                      <td>${r.plate}</td>
                      <td>${r.vehicle_type || r.type}</td>
                      <td>${r.route}</td>
                      <td>${r.status}</td>
                      <td>${r.count}</td>
                      <td>${r.scanned_at}</td>
                  `;
                  tbody.appendChild(tr);
              });

              initVehicleSelectAll(); 
          })
          .catch(err => {
              dataBox.innerText = "Error loading vehicle data.";
              console.error(err);
          });
  }

  
  window.addEventListener("DOMContentLoaded", () => loadVehicleData({ initialLoad: true }));

  
  function initVehicleRemove() {
      const removeBtn = document.getElementById("removeVehicleButton");
      const tableBody = document.getElementById("vehicleTableBody");

      if (!removeBtn) return;

      
      const newRemoveBtn = removeBtn.cloneNode(true);
      removeBtn.parentNode.replaceChild(newRemoveBtn, removeBtn);

      newRemoveBtn.addEventListener("click", () => {
          const selectedRows = [...tableBody.querySelectorAll(".vehicleRowSelect:checked")];
          const idsToDelete = selectedRows.map(cb => cb.closest("tr").dataset.id);

          if (!idsToDelete.length) {
              alert("No vehicles selected.");
              return;
          }

          fetch("delete_vehicle.php", {
              method: "POST",
              headers: { "Content-Type": "application/json" },
              body: JSON.stringify({ ids: idsToDelete })
          })
          .then(res => res.json())
          .then(resp => {
              if (resp.success) {
                  alert(resp.message); 
              } else {
                  alert("Error deleting vehicles: " + (resp.message || "Unknown error"));
              }

              
              if (typeof loadVehicleData === "function") {
                  loadVehicleData({ initialLoad: false });
              }

             
              initVehicleSelectAll();
          })
          .catch(err => {
              alert("Network or JS error: " + err);
              console.error(err);
          });
      });
  }

  
  function initVehicleSelectAll() {
      const selectAll = document.getElementById("vehicleRemoveSelectAll");
      const tableBody = document.getElementById("vehicleTableBody");
      if (!selectAll || !tableBody) return;

     
      selectAll.checked = false;

      
      selectAll.addEventListener("change", () => {
          const rowCheckboxes = tableBody.querySelectorAll(".vehicleRowSelect");
          rowCheckboxes.forEach(cb => cb.checked = selectAll.checked);
      });

      
      tableBody.addEventListener("change", (e) => {
          if (e.target.classList.contains("vehicleRowSelect")) {
              const rowCheckboxes = tableBody.querySelectorAll(".vehicleRowSelect");
              selectAll.checked = [...rowCheckboxes].every(chk => chk.checked);
          }
      });
  }

  
  document.addEventListener("DOMContentLoaded", () => {
      initVehicleRemove();
      initVehicleSelectAll();
  });

function loadTripData(search = "") {
  const dataBox = document.getElementById("tripDataBox");
  const table = document.getElementById("tripTable");
  const tbody = document.getElementById("tripTableBody");

  dataBox.innerText = "Loading trip data...";
  table.style.display = "none";

  fetch("fetch_trip_data.php?search=" + encodeURIComponent(search))
    .then(res => res.json())
    .then(rows => {
      tbody.innerHTML = "";
      if (!rows.length) {
        dataBox.innerText = "No trip data found.";
        return;
      }

      dataBox.innerText = "";
      table.style.display = "table";

      rows.forEach(r => {
        const tr = document.createElement("tr");
        tr.dataset.id = r.id;
        tr.innerHTML = `
          <td><input type="checkbox" class="tripRowSelect"></td>
          <td>${r.id}</td>
          <td>${r.name}</td>
          <td>${r.plate}</td>
          <td>
            ${[r.factory1_count, r.factory2_count]
                .filter(f => f !== null)
                .map(f => f == 1 ? 'First' : f == 2 ? 'Second' : f)
                .join(' / ') || '-'}
          </td>
          <td>${r.vehicle_type}</td>
          <td>${r.route}</td>
          <td>${r.status}</td>
          <td>${r.count}</td>
          <td>${r.scanned_at}</td>
        `;
        tbody.appendChild(tr);
      });

      initTripSelectAll(); 
    })
    .catch(err => {
      dataBox.innerText = "Error loading trip data.";
      console.error(err);
    });
}


function initTripRemove() {
  const removeBtn = document.getElementById("removeButton");
  const tableBody = document.getElementById("tripTableBody");
  removeBtn?.addEventListener("click", () => {
    const selectedRows = [...tableBody.querySelectorAll(".tripRowSelect:checked")];
    const idsToDelete = selectedRows.map(cb => cb.closest("tr").dataset.id);

    if (!idsToDelete.length) {
      alert("No trips selected.");
      return;
    }

    fetch("delete_trip.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ ids: idsToDelete })
    })
      .then(res => res.json())
      .then(resp => {
        alert(resp.message || "Trips deleted.");
        loadTripData();
      })
      .catch(err => {
        alert("Error deleting trips.");
        console.error(err);
      });
  });
}


function initTripSelectAll() {
  const selectAll = document.getElementById("tripSelectAll");
  const rowCheckboxes = document.querySelectorAll(".tripRowSelect");
  if (!selectAll) return;
  selectAll.checked = false;

  selectAll.addEventListener("change", () => {
    rowCheckboxes.forEach(cb => (cb.checked = selectAll.checked));
  });

  rowCheckboxes.forEach(cb => {
    cb.addEventListener("change", () => {
      selectAll.checked = [...rowCheckboxes].every(chk => chk.checked);
    });
  });
}


function searchTrips(value) {
  const clearBtn = document.getElementById("tripClearSearch");
  if (value.trim() !== "") {
    clearBtn.style.display = "inline";
    loadTripData(value);
  } else {
    clearBtn.style.display = "none";
    loadTripData();
  }
}

function clearSearch() {
  document.getElementById("tripSearchInput").value = "";
  document.getElementById("tripClearSearch").style.display = "none";
  loadTripData();
}


document.addEventListener("DOMContentLoaded", () => {
  loadTripData();
  initTripRemove();
});




function loadVehicleBackupData(tableBodyId = "backupTableBodyV", selectAllId = "backupSelectAllV") {
    const tableBody = document.getElementById(tableBodyId);
    if (!tableBody) return;

    fetch("get_vehicle_backup.php")
        .then(res => {
            if (!res.ok) throw new Error("Failed to fetch backup data");
            return res.json();
        })
        .then(data => {
            tableBody.innerHTML = "";
            data.forEach(row => {
                const tr = document.createElement("tr");
                tr.dataset.id = row.backup_id;
                tr.innerHTML = `
                    <td><input type="checkbox" class="backupRowSelect"></td>
                    <td>${row.backup_id}</td>
                    <td>${row.trip_id}</td>
                    <td>${row.name}</td>
                    <td>${row.plate}</td>
                    <td>${row.vehicle_type}</td>
                    <td>${row.route}</td>
                    <td>${row.status}</td>
                    <td>${row.count}</td>
                    <td>${row.deleted_at}</td>
                    <td>${row.scanned_at}</td>
                    <td>${row.factory1_count}</td>
                    <td>${row.factory2_count}</td>
                    <td></td>
                `;
                tableBody.appendChild(tr);
            });
            initSelectAll(tableBodyId, selectAllId);
            updateBulkButtonsState();
        })
        .catch(err => alert("Error loading backup data: " + err.message));
}


function initSelectAll(tableBodyId = "backupTableBodyV", selectAllId = "backupSelectAllV") {
    const selectAll = document.getElementById(selectAllId);
    const tableBody = document.getElementById(tableBodyId);
    if (!selectAll || !tableBody) return;

    selectAll.checked = false;

    selectAll.addEventListener("change", () => {
        tableBody.querySelectorAll(".backupRowSelect").forEach(cb => cb.checked = selectAll.checked);
        updateBulkButtonsState();
    });

    tableBody.addEventListener("change", e => {
        if (e.target.classList.contains("backupRowSelect")) {
            const all = tableBody.querySelectorAll(".backupRowSelect");
            selectAll.checked = [...all].every(chk => chk.checked);
            updateBulkButtonsState();
        }
    });
}


function updateBulkButtonsState() {
    const tableBody = document.getElementById("backupTableBodyV");
    const selected = tableBody.querySelectorAll(".backupRowSelect:checked").length > 0;
    const restoreBtn = document.getElementById("backupRestoreSelected");
    const deleteBtn = document.getElementById("backupRemoveSelected");
    if (restoreBtn) restoreBtn.disabled = !selected;
    if (deleteBtn) deleteBtn.disabled = !selected;
}


function handleBackupAction(action, backupIds) {
    if (!backupIds.length) return alert(`Please select at least one backup to ${action}.`);

    const count = backupIds.length;
    const plural = count > 1 ? 's' : '';

    if (!confirm(`Are you sure you want to ${action} ${count} backup${plural}?`)) return;

    const url = action === 'restore' ? 'restore.php' : 'delete_vehicle_backup.php';

    fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ backup_ids: backupIds })
    })
    .then(res => {
        if (!res.ok) throw new Error("Server error");
        return res.json();
    })
    .then(data => {
        if (data.success) {
            alert(`${count} backup${plural} ${action}d successfully!`);
            loadVehicleBackupData();
        } else {
            alert(`${action.charAt(0).toUpperCase() + action.slice(1)} failed: ${data.message}`);
        }
    })
    .catch(err => alert(`An error occurred while ${action}ing backup${plural}: ${err.message}`));
}


document.addEventListener('click', e => {
    if (e.target.classList.contains('backup-restore-btn')) {
        e.preventDefault();
        handleBackupAction('restore', [e.target.dataset.backupId]);
    }
    if (e.target.classList.contains('backup-delete-btn')) {
        e.preventDefault();
        handleBackupAction('delete', [e.target.dataset.backupId]);
    }
});


function setupBulkButtons() {
    const tableBody = document.getElementById("backupTableBodyV");

    ['backupRestoreSelected', 'backupRemoveSelected'].forEach(btnId => {
        const oldBtn = document.getElementById(btnId);
        if (!oldBtn) return;

       
        const newBtn = oldBtn.cloneNode(true);
        oldBtn.replaceWith(newBtn);

        
        newBtn.addEventListener("click", () => {
            const selectedIds = Array.from(tableBody.querySelectorAll(".backupRowSelect:checked"))
                                     .map(cb => cb.closest("tr").dataset.id);
            const action = btnId.includes("Restore") ? 'restore' : 'delete';
            handleBackupAction(action, selectedIds);
        });
    });
}


function setupSearch() {
    const input = document.getElementById("backupSearchInput");
    const clearBtn = document.getElementById("clearBackupSearch");
    const tableBody = document.getElementById("backupTableBodyV");
    if (!input || !clearBtn || !tableBody) return;

    input.addEventListener("input", () => {
        const filter = input.value.toLowerCase();
        Array.from(tableBody.rows).forEach(row => {
            row.style.display = Array.from(row.cells).some(td => td.textContent.toLowerCase().includes(filter)) ? "" : "none";
        });
        updateBulkButtonsState();
    });

    clearBtn.addEventListener("click", () => {
        input.value = '';
        input.dispatchEvent(new Event('input'));
    });
}


document.addEventListener("DOMContentLoaded", () => {
    loadVehicleBackupData();
    setupBulkButtons(); 
    setupSearch();
});









function loadTripBackupData(tableBodyId = "tripBackupTableBody", selectAllId = "tripBackupSelectAll") {
    const tableBody = document.getElementById(tableBodyId);
    if (!tableBody) return;

    fetch("trip_backup.php")
        .then(res => res.json())
        .then(data => {
            tableBody.innerHTML = ""; 
            data.forEach(row => {
                const tr = document.createElement("tr");
                tr.dataset.id = row.backup_id;
                tr.innerHTML = `
                    <td><input type="checkbox" class="tripBackupRowCheckbox" data-backup-id="${row.backup_id}"></td>
                    <td>${row.backup_id}</td>
                    <td>${row.trip_id}</td>
                    <td>${row.name}</td>
                    <td>${row.plate}</td>
                    <td>${row.vehicle_type}</td>
                    <td>${row.route}</td>
                    <td>${row.status}</td>
                    <td>${row.count}</td>
                    <td>${row.deleted_at}</td>
                    <td>${row.scanned_at}</td>
                    <td>${row.factory1_count}</td>
                    <td>${row.factory2_count}</td>
                    <td></td>
                    
                `;
                tableBody.appendChild(tr);
            });

          
            const selectAll = document.getElementById(selectAllId);
            if (selectAll) selectAll.checked = false;
        })
        .catch(err => console.error("Error loading trip backup data:", err));
}


document.getElementById("tripBackupSelectAll").addEventListener("change", function () {
    document.querySelectorAll("#tripBackupTableBody .tripBackupRowCheckbox")
        .forEach(cb => cb.checked = this.checked);
});


document.getElementById("tripBackupSearch").addEventListener("keyup", function () {
    const filter = this.value.toLowerCase();
    document.querySelectorAll("#tripBackupTableBody tr").forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(filter) ? "" : "none";
    });
});


document.getElementById("tripBackupClear").addEventListener("click", function () {
    const searchInput = document.getElementById("tripBackupSearch");
    searchInput.value = "";
    searchInput.dispatchEvent(new Event("keyup"));
});


document.getElementById("tripBackupRemoveSelected").addEventListener("click", function () {
    const selected = Array.from(document.querySelectorAll(".tripBackupRowCheckbox:checked"));
    if (selected.length === 0) { alert("Select at least one backup."); return; }
    if (!confirm("Permanently delete selected backups?")) return;

    const ids = selected.map(cb => cb.dataset.backupId);

    fetch("remove_trip.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ backup_ids: ids }) 
    })
    .then(res => res.json())
    .then(result => {
        if (result.success) {
            alert("Selected backups permanently deleted.");
            loadTripBackupData();
        } else {
            alert("Error: " + result.message);
        }
    })
    .catch(err => console.error("Error deleting backups:", err));
});


document.getElementById("tripBackupRestoreSelected").addEventListener("click", function () {
    const selected = Array.from(document.querySelectorAll(".tripBackupRowCheckbox:checked"));
    if (selected.length === 0) { alert("Select at least one backup."); return; }
    if (!confirm("Restore selected backups?")) return;

    const ids = selected.map(cb => cb.dataset.backupId);

    fetch("restore_trip.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ backup_ids: ids }) 
    })
    .then(res => res.json())
    .then(result => {
        if (result.success) {
            alert("Selected backups restored successfully.");
            loadTripBackupData();
        } else {
            alert("Error: " + result.message);
            console.error(result.results || result);
        }
    })
    .catch(err => console.error("Error restoring backups:", err));
});


document.addEventListener("DOMContentLoaded", function () {
    loadTripBackupData();
});





  
  function styleTripBackupRows() {
      const rows = tripBackupTableBody.querySelectorAll("tr");
      rows.forEach((row, index) => {
          row.style.background = index % 2 === 0 ? "#FFFFFF" : "#F2F2F2"; 
      });
  }


  document.addEventListener("DOMContentLoaded", () => {
      loadTripBackupData();
      
      setTimeout(styleTripBackupRows, 100);
  });

  
  function loadTripBackupDataWithStyle() {
      loadTripBackupData();
      setTimeout(styleTripBackupRows, 100);
  }


document.addEventListener("DOMContentLoaded", () => {
  const sidebar = document.querySelector(".sidebar");
  const hamburger = document.querySelector(".hamburger");
  const navLinks = document.querySelectorAll(".nav-link");

 
  hamburger.addEventListener("click", () => {
    sidebar.classList.toggle("closed");
  });

  
  navLinks.forEach(link => {
    link.addEventListener("click", () => {
      if (window.innerWidth <= 768) {
        sidebar.classList.add("closed");
      }
    });
  });

 
  window.addEventListener("resize", () => {
    if (window.innerWidth > 768) {
      sidebar.classList.remove("closed");
    }
  });
});

function confirmLogout() {
  if (confirm("Are you sure you want to log out?")) {
   
    window.location.href = "index.php";
  }
}


function setActive(element) {
   
    document.querySelectorAll('.nav-link').forEach(link => {
      link.classList.remove('active');
    });
   
    element.classList.add('active');
  }
  
  function setActive(element) {
  
    document.querySelectorAll(".sidebar .nav-link").forEach(link => {
      link.classList.remove("active");
    });

    
    element.classList.add("active");

   
    localStorage.setItem("activeSection", element.id);
  }

 
  function showSection(sectionId) {
    document.querySelectorAll(".section").forEach(sec => {
      sec.style.display = "none";
    });
    document.getElementById(sectionId).style.display = "block";
  }

  
  window.addEventListener("DOMContentLoaded", () => {
    let savedSection = localStorage.getItem("activeSection");

    if (!savedSection) {
  
      savedSection = "nav-qr-generator";
    }

    const activeNav = document.getElementById(savedSection);
    if (activeNav) {
      activeNav.classList.add("active");

      
      const sectionMatch = activeNav.getAttribute("onclick").match(/showSection\('(.+)'\)/);
      if (sectionMatch) {
        showSection(sectionMatch[1]);
      }
    }
  });
  
function getPHTime() {
    const now = new Date();

  
    return now.toLocaleString("en-PH", {
        timeZone: "Asia/Manila",
        year: "numeric",
        month: "2-digit",
        day: "2-digit",
        hour: "2-digit",
        minute: "2-digit",
        second: "2-digit",
        hour12: false
    }).replace(',', '');
}

function updateClock() {
    const clockInput = document.getElementById("scanTime");
    if(clockInput) clockInput.value = getPHTime();
}


setInterval(updateClock, 1000);
updateClock();


function removeSelectedBackups() {
    const selected = document.querySelectorAll("#backupTableBodyV .backupRowSelect:checked");
    
    if (selected.length === 0) {
        alert("Please select at least one backup to remove.");
        return;
    }

    
    const ids = Array.from(selected).map(chk => chk.closest("tr").dataset.id);

    if (!confirm("Are you sure you want to delete the selected vehicle backups?")) {
        return;
    }

    
    fetch("remove_vehicle.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ ids: ids })
    })
    .then(res => res.json())
    .then(result => {
        if (result.success) {
            alert("Selected backups removed successfully.");
            loadBackupData(); 
        } else {
            alert("Error removing backups: " + (result.message || "Unknown error"));
        }
    })
    .catch(err => {
        console.error("Remove error:", err);
        alert("An error occurred while removing backups.");
    });
}


const backupRemoveBtn = document.getElementById("backupRemoveSelected");
if (backupRemoveBtn) {
    backupRemoveBtn.addEventListener("click", removeSelectedBackups);
}


function restoreSelectedBackups() {
    const selected = document.querySelectorAll("#backupTableBodyV .backupRowSelect:checked");

    if (selected.length === 0) {
        alert("Please select at least one backup to restore.");
        return;
    }

    if (!confirm("Are you sure you want to restore the selected vehicle backups?")) {
        return;
    }

   
    const backupIds = Array.from(selected).map(chk => chk.closest("tr").dataset.id);

  
    fetch("restore_data.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ backup_id: backupIds })
    })
    .then(res => res.json())
    .then(results => {
        const failed = results.filter(r => !r.success);
        if (failed.length === 0) {
            alert("Selected backups restored successfully.");
        } else {
            alert("Some backups failed to restore.");
            console.error("Failed restores:", failed);
        }
        loadBackupData(); 
    })
    .catch(err => {
        console.error("Restore error:", err);
        alert("An error occurred while restoring backups.");
    });
}


const backupRestoreBtn = document.getElementById("backupRestoreSelected");
if (backupRestoreBtn) {
    backupRestoreBtn.addEventListener("click", restoreSelectedBackups);
}
function generateAndDownloadQRCode() {
  const fullName = document.getElementById('fullName').value;
  const plateNumber = document.getElementById('plateNumber').value;
  const vehicleType = document.getElementById('vehicleType').value;
  const route = document.getElementById('route').value;
  const status = document.getElementById('status').value;

  if (!fullName || !plateNumber || !vehicleType || !route || !status) {
    alert("Please fill in all fields before generating QR.");
    return;
  }

  // Create QR data string
  const qrData = `Name: ${fullName}\nPlate: ${plateNumber}\nVehicle: ${vehicleType}\nRoute: ${route}\nStatus: ${status}`;
  const qrURL = `https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=${encodeURIComponent(qrData)}`;

  // Load image and convert to canvas to bypass CORS
  const img = new Image();
  img.crossOrigin = "anonymous"; // Important para makuha ang image data
  img.src = qrURL;
  img.onload = function() {
    const canvas = document.createElement('canvas');
    canvas.width = img.width;
    canvas.height = img.height;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(img, 0, 0);

    // Create downloadable link
    const dataURL = canvas.toDataURL('image/png');
    const a = document.createElement('a');
    a.href = dataURL;
    a.download = `${fullName}_QR.png`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);

    // Show QR in page
    document.getElementById('qrCode').src = dataURL;

    // ------------------- LOG ACTION -------------------
    logAction(`Generated QR for ${fullName}, Plate: ${plateNumber}, Vehicle: ${vehicleType}, Route: ${route}, Status: ${status}`);
  }
}

// Make sure you have this function somewhere in your JS
function logAction(action) {
  fetch('log_action.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'action=' + encodeURIComponent(action)
  }).catch(err => console.error('Logging failed:', err));
}



















// vehicle filter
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




























// Filter Trip Table by Date
function filterTripByDate() {
  const dateInput = document.getElementById('filterDate');
  if (!dateInput) return;

  const filterDate = dateInput.value;
  if (!filterDate) return;

  const table = document.getElementById('tripTable');
  const tbody = document.getElementById('tripTableBody');
  const rows = tbody.getElementsByTagName("tr");

  // Remove old "no data" row
  const existingNoDataRow = tbody.querySelector('.no-data-row');
  if (existingNoDataRow) {
    existingNoDataRow.remove();
  }

  let visibleCount = 0;
  const dateCellIndex = 9; // "DATE AND TIME" column

  for (let i = 0; i < rows.length; i++) {
    const cell = rows[i].getElementsByTagName("td")[dateCellIndex];
    if (cell) {
      const cellDate = cell.textContent.trim().split(' ')[0]; // Only yyyy-mm-dd
      if (cellDate === filterDate) {
        rows[i].style.display = "";
        visibleCount++;
      } else {
        rows[i].style.display = "none";
      }
    }
  }

  // If no visible data
  if (visibleCount === 0) {
    const noDataRow = document.createElement('tr');
    noDataRow.classList.add('no-data-row');
    const td = document.createElement('td');

    td.colSpan = 10; 
    td.textContent = "No data found for selected date.";
    td.style.textAlign = "center";
    td.style.fontStyle = "italic";

    noDataRow.appendChild(td);
    tbody.appendChild(noDataRow);
  }

  table.style.display = "table";
}



// Clear Trip Date Filter
function clearTripDateFilter() {
  const table = document.getElementById('tripTable');
  const tbody = document.getElementById('tripTableBody');
  const rows = tbody.getElementsByTagName("tr");

  // Clear date input
  const dateInput = document.getElementById('filterDate');
  if (dateInput) dateInput.value = '';

  // Remove "no data" row
  const existingNoDataRow = tbody.querySelector('.no-data-row');
  if (existingNoDataRow) {
    existingNoDataRow.remove();
  }

  // Reset row visibility
  for (let i = 0; i < rows.length; i++) {
    rows[i].style.display = "";
  }

  // Clear search text
  const s = document.getElementById('tripSearchInput');
  if (s) {
    s.value = '';
    clearSearch();
  }

  table.style.display = "table";
}




function logAction(action) {
    fetch('log_action.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: 'action=' + encodeURIComponent(action)
    })
    .then(response => {
        // Optional: you can log the result for debugging
        // console.log('Action logged:', action);
    })
    .catch(err => console.error('Logging failed:', err));
}


































function getTodayDate(){
  const today = new Date();
  const yyyy = today.getFullYear();
  const mm = String(today.getMonth()+1).padStart(2,'0');
  const dd = String(today.getDate()).padStart(2,'0');
  return `${yyyy}-${mm}-${dd}`;
}

const buttons = document.querySelectorAll(".db-action-button");

buttons.forEach(button => {

  button.addEventListener("click", function(e){

    e.preventDefault();

    let date = document.getElementById("filterDate").value;

    if(!date){
      date = getTodayDate();
    }

    const page = this.getAttribute("href");

    window.location.href = page + "?date=" + date;

  });

});


const filterDate = document.getElementById('filterDateVehicle');
const exportAM = document.getElementById('exportAM');
const exportPM = document.getElementById('exportPM');

function updateExportLinks() {
    const date = filterDate.value; // YYYY-MM-DD
    if(date) {
        exportAM.href = `exportAM.php?date=${date}`;
        exportPM.href = `exportPM.php?date=${date}`;
    } else {
        exportAM.href = 'exportAM.php';
        exportPM.href = 'exportPM.php';
    }
}

// Update links when date changes
filterDate.addEventListener('change', updateExportLinks);

// Also run once on page load
updateExportLinks();












// ------------------- SIDEBAR & NAVIGATION -------------------
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    if (!sidebar) return;
    sidebar.classList.toggle('closed');
}

function setActiveNav(element) {
    if (!element) return;

    // Remove 'active' from all nav links
    document.querySelectorAll(".sidebar .nav-link").forEach(link => {
        link.classList.remove("active");
    });

    // Add 'active' to clicked nav link
    element.classList.add("active");

    // Save active nav in localStorage
    localStorage.setItem("activeSection", element.id);
}

function showSection(sectionId) {
    if (!sectionId) return;

    // Hide all sections
    document.querySelectorAll(".section").forEach(sec => {
        sec.style.display = "none";
    });

    // Show the selected section
    const section = document.getElementById(sectionId);
    if (section) section.style.display = "block";
}

// Initialize sidebar and nav links
document.addEventListener("DOMContentLoaded", () => {
    const sidebar = document.querySelector(".sidebar");
    const hamburger = document.querySelector(".hamburger");
    const navLinks = document.querySelectorAll(".nav-link");

    // Hamburger click
    if (hamburger) {
        hamburger.addEventListener("click", toggleSidebar);
    }

    // Nav link click
    navLinks.forEach(link => {
        link.addEventListener("click", () => {
            setActiveNav(link);

            // Extract section ID from onclick or data-section
            let sectionId = link.getAttribute("onclick")?.match(/showSection\('(.+)'\)/)?.[1] 
                            || link.dataset.section;
            showSection(sectionId);

            // Close sidebar on small screens
            if (window.innerWidth <= 768 && sidebar) {
                sidebar.classList.add("closed");
            }
        });
    });

    // Restore last active section from localStorage
    let savedNavId = localStorage.getItem("activeSection") || "nav-qr-generator";
    const savedNav = document.getElementById(savedNavId);
    if (savedNav) {
        setActiveNav(savedNav);

        let sectionId = savedNav.getAttribute("onclick")?.match(/showSection\('(.+)'\)/)?.[1]
                        || savedNav.dataset.section;
        showSection(sectionId);
    }

    // Responsive behavior: auto-open sidebar on large screens
    window.addEventListener("resize", () => {
        if (window.innerWidth > 768 && sidebar) {
            sidebar.classList.remove("closed");
        }
    });
});
















</script>

</body>
</html>
