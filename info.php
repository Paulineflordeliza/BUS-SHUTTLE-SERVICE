<?php
session_start();

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'driver') {
    header("Location: index.php");
    exit();
}

$driverName = $_SESSION['username'];

// Connect to database
$conn = new mysqli("localhost", "u963598864_importantdata", "u963598864_Importantdata", "u963598864_importantdata");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Fetch driver info if exists
$stmt = $conn->prepare("SELECT * FROM driver_info WHERE full_name LIKE ? LIMIT 1");
$searchName = "%$driverName%";
$stmt->bind_param("s", $searchName);
$stmt->execute();
$result = $stmt->get_result();
$driverData = $result->fetch_assoc(); 

$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<title>Registration Form</title>
<style>
    :root {
        --primary-navy: #0d183f;
        --accent-blue: #4ba3ff;
        --accent-green: #2ecc71;
        --glass: rgba(255, 255, 255, 0.08);
    }

    body {
        margin: 0;
        min-height: 100vh;
        background: linear-gradient(rgba(13, 24, 63, 0.9), rgba(13, 24, 63, 0.9)), url('bus-bg.jpg') no-repeat center center fixed;
        background-size: cover;
        font-family: 'Poppins', sans-serif;
        color: white;
        padding: 40px 20px;
    }

    .container {
        max-width: 900px;
        margin: auto;
    }

    .header-area {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
    }

    h1 {
        font-size: 32px;
        font-weight: 600;
        margin: 0;
        letter-spacing: -1px;
    }

    .back-button {
        text-decoration: none;
        color: rgba(255,255,255,0.6);
        font-size: 14px;
        font-weight: 500;
        transition: 0.3s;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .back-button:hover { color: white; }

    form {
        background: var(--glass);
        backdrop-filter: blur(15px);
        padding: 40px;
        border-radius: 20px;
        border: 1px solid rgba(255,255,255,0.1);
        box-shadow: 0 20px 40px rgba(0,0,0,0.3);
    }

    .section-title {
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 2px;
        color: var(--accent-blue);
        margin-bottom: 25px;
        font-weight: 700;
        border-bottom: 1px solid rgba(255,255,255,0.1);
        padding-bottom: 10px;
    }

    .form-group {
        margin-bottom: 25px;
        position: relative;
    }

    label {
        font-size: 12px;
        color: rgba(255,255,255,0.5);
        display: block;
        margin-bottom: 8px;
        font-weight: 500;
    }

    /* Minimalist Line Inputs */
    input[type="text"], 
    input[type="date"], 
    input[type="number"], 
    input[type="tel"], 
    input[type="email"], 
    select, 
    textarea {
        background: transparent;
        border: none;
        border-bottom: 1px solid rgba(255,255,255,0.2);
        border-radius: 0;
        padding: 10px 0;
        color: white;
        font-size: 16px;
        width: 100%;
        font-family: inherit;
        transition: 0.3s;
    }

    input:focus, select:focus, textarea:focus {
        outline: none;
        border-bottom-color: var(--accent-blue);
    }

    /* Select Dropdown Styling */
    select option {
        background: var(--primary-navy);
        color: white;
    }

    .form-row {
        display: flex;
        gap: 30px;
        flex-wrap: wrap;
    }

    .form-row .form-group {
        flex: 1;
        min-width: 200px;
    }

    .submit-btn {
        background: var(--accent-blue);
        color: white;
        border: none;
        padding: 16px 40px;
        font-size: 15px;
        font-weight: 600;
        border-radius: 10px;
        cursor: pointer;
        transition: 0.3s;
        width: 100%;
        margin-top: 20px;
    }

    .submit-btn:hover {
        background: #3a8ee6;
        transform: translateY(-2px);
    }

    @media (max-width: 600px) {
        body { padding: 20px 15px; }
        form { padding: 25px; }
        h1 { font-size: 24px; }
        .form-row { gap: 10px; }
    }
</style>
</head>
<body>

<div class="container">
    <div class="header-area">
        <a href="driver.php" class="back-button">← Dashboard</a>
        <h1>Driver Info</h1>
    </div>

    <form action="submit_passenger.php" method="POST">

        <div class="section-title">Personal Information</div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" required
                value="<?= isset($driverData['full_name']) ? htmlspecialchars($driverData['full_name']) : '' ?>">
            </div>

            <div class="form-group">
                <label for="date_of_birth">Date of Birth</label>
                <input type="date" id="date_of_birth" name="date_of_birth" required
                value="<?= isset($driverData['date_of_birth']) ? htmlspecialchars($driverData['date_of_birth']) : '' ?>">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="age">Age</label>
                <input type="number" id="age" name="age" readonly
                value="<?= isset($driverData['age']) ? htmlspecialchars($driverData['age']) : '' ?>">
            </div>

            <div class="form-group">
                <label for="gender">Gender</label>
                <select id="gender" name="gender" required>
                    <option value="">Select</option>
                    <option value="Male" <?= (isset($driverData['gender']) && $driverData['gender']=='Male')?'selected':'' ?>>Male</option>
                    <option value="Female" <?= (isset($driverData['gender']) && $driverData['gender']=='Female')?'selected':'' ?>>Female</option>
                    <option value="Other" <?= (isset($driverData['gender']) && $driverData['gender']=='Other')?'selected':'' ?>>Other</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="nationality">Nationality</label>
            <select id="nationality" name="nationality" required>
                <option value="">Select Nationality</option>
                <option value="Filipino" <?= (isset($driverData['nationality']) && $driverData['nationality']=='Filipino')?'selected':'' ?>>Filipino</option>
                <option value="Other" <?= (isset($driverData['nationality']) && $driverData['nationality']=='Other')?'selected':'' ?>>Other</option>
            </select>
        </div>

        <div class="form-group">
            <label for="home_address">Home Address</label>
            <textarea id="home_address" name="home_address" rows="2"><?= isset($driverData['home_address']) ? htmlspecialchars($driverData['home_address']) : '' ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="phone_number">Phone Number</label>
                <input type="tel" id="phone_number" name="phone_number" placeholder="09XXXXXXXXX"
                pattern="^(63[0-9]{10}|09[0-9]{9})$" maxlength="12" inputmode="numeric"
                oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                value="<?= isset($driverData['phone_number']) ? htmlspecialchars($driverData['phone_number']) : '' ?>">
            </div>

            <div class="form-group">
                <label for="email_address">Email Address</label>
                <input type="email" id="email_address" name="email_address"
                value="<?= isset($driverData['email_address']) ? htmlspecialchars($driverData['email_address']) : '' ?>">
            </div>
        </div>

        <div class="section-title">Vehicle Information</div>

        <div class="form-row">
            <div class="form-group">
                <label for="vehicle_plate_number">Vehicle Plate Number</label>
                <input type="text" id="vehicle_plate_number" name="vehicle_plate_number" required
                value="<?= isset($driverData['vehicle_plate_number']) ? htmlspecialchars($driverData['vehicle_plate_number']) : '' ?>">
            </div>

            <div class="form-group">
                <label for="vehicle_make_model">Vehicle Type</label>
                <select id="vehicle_make_model" name="vehicle_make_model" required>
                    <option value="">Select Vehicle Type</option>
                    <option value="Bus" <?= (isset($driverData['vehicle_make_model']) && $driverData['vehicle_make_model']=='Bus')?'selected':'' ?>>Bus</option>
                    <option value="Van" <?= (isset($driverData['vehicle_make_model']) && $driverData['vehicle_make_model']=='Van')?'selected':'' ?>>Van</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="route_destination">Route / Destination</label>
            <select id="route_destination" name="route_destination" required>
                <option value="">Select Destination</option>
                <?php
                $routes = ["PALAPALA","IMUS","WALTER","KADIWA","BAYAN","PARKLANE","GMA","PALIPARAN","SILANG CHURCH","SILANG PREMIER","LANGKAAN","MONTEREY","SUNNYBROOK","MALABON","TEJERO","AMADEO","JAVALERA","TAGAYTAY","TRECE","HUGO PEREZ","INDANG","NAIC","CABUCO","PARADAHAN","MANGGAHAN","BICLATAN"];
                foreach($routes as $route){
                    $selected = (isset($driverData['route_destination']) && $driverData['route_destination']==$route)?'selected':'';
                    echo "<option value=\"$route\" $selected>$route</option>";
                }
                ?>
            </select>
        </div>

        <div class="section-title">Emergency Contacts</div>

        <?php
        for($i=1;$i<=2;$i++){ 
            $name = isset($driverData["emergency_contact{$i}_name"]) ? $driverData["emergency_contact{$i}_name"] : '';
            $rel  = isset($driverData["emergency_contact{$i}_relationship"]) ? $driverData["emergency_contact{$i}_relationship"] : '';
            $phone = isset($driverData["emergency_contact{$i}_phone"]) ? $driverData["emergency_contact{$i}_phone"] : '';
            
            echo '<div class="form-row">';
            echo '  <div class="form-group"><label>Contact '.$i.' Name</label><input type="text" name="emergency_contact'.$i.'_name" value="'.htmlspecialchars($name).'"></div>';
            echo '  <div class="form-group"><label>Relationship</label><input type="text" name="emergency_contact'.$i.'_relationship" value="'.htmlspecialchars($rel).'"></div>';
            echo '  <div class="form-group"><label>Phone</label><input type="tel" name="emergency_contact'.$i.'_phone" value="'.htmlspecialchars($phone).'" pattern="^(63[0-9]{10}|09[0-9]{9})$" maxlength="12" inputmode="numeric" oninput="this.value=this.value.replace(/[^0-9]/g, \'\')"></div>';
            echo '</div>';
        }
        ?>

        <input type="submit" class="submit-btn" value="Save Information">

    </form>
</div>

<script>
const dobInput = document.getElementById('date_of_birth');
const ageInput = document.getElementById('age');

dobInput.addEventListener('change', () => {
    if(!dobInput.value) return;
    const dob = new Date(dobInput.value);
    const diff = Date.now() - dob.getTime();
    const age = new Date(diff).getUTCFullYear() - 1970;
    ageInput.value = age >= 0 ? age : 0;
});
</script>

</body>
</html>