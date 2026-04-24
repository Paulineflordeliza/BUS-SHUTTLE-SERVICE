<?php
$conn = new mysqli("localhost", "u963598864_importantdata", "u963598864_Importantdata", "u963598864_importantdata");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$result = $conn->query("SELECT * FROM driver_info ORDER BY full_name ASC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin - Driver Search</title>
    <style>
      <title>Admin - Driver Search</title>
    <style>
    * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        :root {
            --primary-navy: #0d1117;
            --accent-blue: #4ba3ff;
            --accent-red: #ff4b4b;
            /* Glass Transparency Settings */
            --glass-bg: rgba(255, 255, 255, 0.07);
            --glass-border: rgba(255, 255, 255, 0.12);
            --text-main: #ffffff;
            --text-muted: #94a3b8;
        }

        body {
            /* MAIN BACKGROUND IMAGE */
            background: 
                linear-gradient(180deg, rgba(13, 17, 23, 0.85) 0%, rgba(10, 14, 20, 0.95) 100%), 
                url('bus-bg.jpg'); /* Replace with your background */
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            color: var(--text-main);
            min-height: 100vh;
            padding: 40px 20px;
        }

        .container {
            max-width: 1100px;
            margin: 0 auto;
        }

        /* --- MODERN SEARCH BAR (PILL STYLE) --- */
        .search-box {
            background: var(--glass-bg);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            padding: 12px 25px;
            border-radius: 50px;
            border: 1px solid var(--glass-border);
            display: flex;
            align-items: center;
            margin-bottom: 30px;
            transition: all 0.3s ease;
        }

        .search-box:focus-within {
            border-color: var(--accent-blue);
            background: rgba(255, 255, 255, 0.12);
            box-shadow: 0 0 20px rgba(75, 163, 255, 0.2);
        }

        .search-box input {
            flex: 1;
            background: transparent;
            border: none;
            color: white;
            font-size: 16px;
            padding: 5px 15px;
            outline: none;
        }

        .search-box input::placeholder {
            color: rgba(255, 255, 255, 0.4);
        }

        /* --- BACK BUTTON --- */
        .back-button {
            display: inline-flex;
            align-items: center;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 14px;
            margin-bottom: 20px;
            transition: color 0.2s;
        }

        .back-button:hover {
            color: var(--accent-blue);
        }

        /* --- TRANSPARENT TABLE --- */
        .table-container {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 16px;
            border: 1px solid var(--glass-border);
            padding: 10px;
            overflow: hidden;
            margin-bottom: 40px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: rgba(255, 255, 255, 0.03);
        }

        thead th {
            padding: 18px 20px;
            text-align: left;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--accent-blue);
            font-weight: 700;
        }

        tbody tr {
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            transition: background 0.3s ease;
            cursor: pointer;
        }

        tbody tr:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        tbody td {
            padding: 18px 20px;
            font-size: 14px;
            color: rgba(255, 255, 255, 0.8);
        }

        /* --- DRIVER INFO CARD (IMAGE MATCHED) --- */
        .driver-card {
            display: none; /* Toggle this via JS */
            background: #1e2640;
            border-radius: 12px;
            padding: 40px;
            border: 1px solid var(--glass-border);
            position: relative;
            overflow: hidden;
        }

        .driver-card.active {
            display: block;
            animation: fadeIn 0.4s ease forwards;
        }

        /* Card Watermark Photo */
        .driver-card::before {
            content: "";
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            width: 60%; height: 60%;
            background-image: url('driver-placeholder.png'); /* Driver photo here */
            background-repeat: no-repeat;
            background-position: center;
            background-size: contain;
            opacity: 0.04;
            z-index: 0;
            pointer-events: none;
        }

        .section-header {
            color: var(--accent-blue);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin: 30px 0 15px 0;
            padding-bottom: 8px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            position: relative;
            z-index: 1;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px 40px;
            position: relative;
            z-index: 1;
        }

        .info-group {
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding-bottom: 8px;
        }

        .info-group label {
            display: block;
            font-size: 11px;
            color: var(--text-muted);
            margin-bottom: 8px;
            font-weight: 600;
        }

        .info-group span {
            font-size: 15px;
            color: var(--text-main);
        }

        .full-width { grid-column: span 2; }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 768px) {
            .info-grid { grid-template-columns: 1fr; }
            .full-width { grid-column: span 1; }
        }
    </style>
</head>
<body>

<div class="container">

    <div class="search-box">
        <input type="text" id="searchInput" placeholder="Search by Name" onkeyup="filterTable()">
    </div>

    <a href="admin.php" class="back-button">← Back to Dashboard</a>

    <div class="table-container">
        <table id="driverTable">
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Phone</th>
                    <th>Plate Number</th>
                </tr>
            </thead>
            <tbody>
            <?php while($row = $result->fetch_assoc()) { ?>
                <tr onclick='showDriverCard(this)'
                    data-dob="<?= $row['date_of_birth'] ?>"
                    data-age="<?= $row['age'] ?>"
                    data-gender="<?= $row['gender'] ?>"
                    data-nationality="<?= $row['nationality'] ?>"
                    data-address="<?= $row['home_address'] ?>"
                    data-email="<?= $row['email_address'] ?>"
                    data-make="<?= $row['vehicle_make_model'] ?>"
                    data-route="<?= $row['route_destination'] ?>"
                    data-c1name="<?= $row['emergency_contact1_name'] ?>"
                    data-c1rel="<?= $row['emergency_contact1_relationship'] ?>"
                    data-c1phone="<?= $row['emergency_contact1_phone'] ?>"
                    data-c2name="<?= $row['emergency_contact2_name'] ?>"
                    data-c2rel="<?= $row['emergency_contact2_relationship'] ?>"
                    data-c2phone="<?= $row['emergency_contact2_phone'] ?>"
                >
                    <td><?= $row['full_name'] ?></td>
                    <td><?= $row['phone_number'] ?></td>
                    <td><?= $row['vehicle_plate_number'] ?></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>

    <div class="driver-card" id="driverCard">
        <h2>Driver Information</h2>
        <div class="driver-info">
            <div class="info-group"><label>Full Name:</label> <span id="fullName"></span></div>
            <div class="info-group"><label>Date of Birth:</label> <span id="dob"></span></div>
            <div class="info-group"><label>Age:</label> <span id="age"></span></div>
            <div class="info-group"><label>Gender:</label> <span id="gender"></span></div>
            <div class="info-group"><label>Nationality:</label> <span id="nationality"></span></div>
            <div class="info-group"><label>Home Address:</label> <span id="address"></span></div>
            <div class="info-group"><label>Phone:</label> <span id="phone"></span></div>
            <div class="info-group"><label>Email:</label> <span id="email"></span></div>
            <div class="info-group"><label>Plate Number:</label> <span id="plate"></span></div>
            <div class="info-group"><label>Make/Model:</label> <span id="make"></span></div>
            <div class="info-group"><label>Route:</label> <span id="route"></span></div>
            <div class="info-group"><label>Contact 1 Name:</label> <span id="contact1Name"></span></div>
            <div class="info-group"><label>Contact 1 Relationship:</label> <span id="contact1Rel"></span></div>
            <div class="info-group"><label>Contact 1 Phone:</label> <span id="contact1Phone"></span></div>
            <div class="info-group"><label>Contact 2 Name:</label> <span id="contact2Name"></span></div>
            <div class="info-group"><label>Contact 2 Relationship:</label> <span id="contact2Rel"></span></div>
            <div class="info-group"><label>Contact 2 Phone:</label> <span id="contact2Phone"></span></div>
        </div>
    </div>

</div>

<script>
function filterTable() {
    const input = document.getElementById('searchInput').value.toUpperCase();
    const table = document.getElementById('driverTable');
    const tr = table.getElementsByTagName('tr');
    for (let i = 1; i < tr.length; i++) {
        const td = tr[i].getElementsByTagName('td')[0];
        tr[i].style.display = td && td.textContent.toUpperCase().includes(input) ? '' : 'none';
    }
}

function showDriverCard(row) {
    document.getElementById('driverCard').style.display = 'block';

    document.getElementById('fullName').textContent = row.cells[0].textContent;
    document.getElementById('phone').textContent = row.cells[1].textContent;
    document.getElementById('plate').textContent = row.cells[2].textContent;

    document.getElementById('dob').textContent = row.dataset.dob;
    document.getElementById('age').textContent = row.dataset.age;
    document.getElementById('gender').textContent = row.dataset.gender;
    document.getElementById('nationality').textContent = row.dataset.nationality;
    document.getElementById('address').textContent = row.dataset.address;
    document.getElementById('email').textContent = row.dataset.email;
    document.getElementById('make').textContent = row.dataset.make;
    document.getElementById('route').textContent = row.dataset.route;

    document.getElementById('contact1Name').textContent = row.dataset.c1name;
    document.getElementById('contact1Rel').textContent = row.dataset.c1rel;
    document.getElementById('contact1Phone').textContent = row.dataset.c1phone;

    document.getElementById('contact2Name').textContent = row.dataset.c2name;
    document.getElementById('contact2Rel').textContent = row.dataset.c2rel;
    document.getElementById('contact2Phone').textContent = row.dataset.c2phone;

    document.getElementById('driverCard').scrollIntoView({ behavior: 'smooth' });
}
</script>

</body>
</html>