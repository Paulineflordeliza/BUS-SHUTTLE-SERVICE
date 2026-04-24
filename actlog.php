<?php
session_start();

/* ------------------
   AUTH CHECK
------------------- */
if (!isset($_SESSION['username'], $_SESSION['role'])) {
    header("Location: index.php");
    exit();
}

$loggedInUser = trim($_SESSION['username']);
$loggedInRole = trim($_SESSION['role']);

/* ------------------
   DB CONNECTION
------------------- */
$conn = new mysqli(
    "localhost",
    "u963598864_importantdata",
    "u963598864_Importantdata",
    "u963598864_importantdata"
);

if ($conn->connect_error) {
    die("Database Connection Failed");
}

/* ------------------
   LOGOUT (LOG FIRST)
------------------- */
if (isset($_GET['logout'])) {

    $stmt = $conn->prepare("
        INSERT INTO activity_logs
        (username, role, action, ip_address, timestamp)
        VALUES (?, ?, 'Logged out', ?, NOW())
    ");
    $stmt->bind_param(
        "sss",
        $loggedInUser,
        $loggedInRole,
        $_SERVER['REMOTE_ADDR']
    );
    $stmt->execute();
    $stmt->close();

    session_destroy();
    header("Location: index.php");
    exit();
}

/* ------------------
   ROLE-BASED QUERY
------------------- */
$params = [];
$types  = "";

/* admin sees all, others see only their own logs */
if ($loggedInRole === 'admin') {

    $query = "
        SELECT id, username, role, action, ip_address, timestamp
        FROM activity_logs
        WHERE 1=1
    ";

} else {

    $query = "
        SELECT id, username, role, action, ip_address, timestamp
        FROM activity_logs
        WHERE username = ?
    ";

    $params[] = $loggedInUser;
    $types   .= "s";
}

/* ------------------
   DATE FILTERS
------------------- */
if (!empty($_POST['start_date'])) {
    $query .= " AND DATE(timestamp) >= ?";
    $params[] = $_POST['start_date'];
    $types   .= "s";
}

if (!empty($_POST['end_date'])) {
    $query .= " AND DATE(timestamp) <= ?";
    $params[] = $_POST['end_date'];
    $types   .= "s";
}

$query .= " ORDER BY timestamp DESC LIMIT 500";

/* ------------------
   EXECUTE QUERY
------------------- */
$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$logs = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Activity Logs</title>

<style>
:root {
    --primary: #0d183f;
    --accent: #4ba3ff;
    --danger: #ff4b4b;
    --success: #2ecc71;
    --glass: rgba(255, 255, 255, 0.08);
    --text-light: #ffffff;
    --text-muted: rgba(255,255,255,0.6);
}

body {
    font-family: 'Segoe UI', Tahoma, sans-serif;
    background: linear-gradient(rgba(13,24,63,0.85), rgba(13,24,63,0.85)),
                url('bus-bg.jpg') no-repeat center center fixed;
    background-size: cover;
    margin: 0;
    padding: 20px;
    color: var(--text-light);
}

.container {
    max-width: 1200px;
    margin: auto;
    background: var(--glass);
    padding: 30px;
    border-radius: 12px;
    backdrop-filter: blur(15px);
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.filters {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.search-input {
    padding: 10px;
    border-radius: 6px;
    background: rgba(255,255,255,0.05);
    color: white;
    border: 1px solid rgba(255,255,255,0.2);
}

.btn {
    padding: 10px 20px;
    border-radius: 6px;
    border: none;
    cursor: pointer;
}

.btn-filter { background: var(--accent); color: white; }
.btn-export { background: var(--success); color: white; }

.logout-link {
    color: var(--danger);
    text-decoration: none;
}

.table-container {
    max-height: 500px;
    overflow-y: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    position: sticky;
    top: 0;
    background: #2c3e50;
    color: white;
    padding: 12px;
}

td {
    padding: 12px;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}

tr:hover {
    background: rgba(75,163,255,0.1);
}
</style>
</head>

<body>

<div class="container">

<div class="header">
<div>
<a href="admin.php" class="btn" style="background:#95a5a6;color:white;">← Back</a>
<h2>Activity Logs</h2>
<small>Logged in as: <b><?= htmlspecialchars($loggedInUser) ?></b></small>
</div>

<a href="?logout=1" class="logout-link" onclick="return confirm('Logout?')">Logout</a>
</div>

<form method="POST" class="filters">
<input type="date" name="start_date" value="<?= $_POST['start_date'] ?? '' ?>" class="search-input">
<input type="date" name="end_date" value="<?= $_POST['end_date'] ?? '' ?>" class="search-input">
<button class="btn btn-filter">Filter</button>

<input type="text" id="liveSearch" class="search-input" placeholder="Search..." onkeyup="filterTable()">

<button type="button" class="btn btn-export" onclick="exportCSV('logs.csv')">Export</button>
</form>

<div class="table-container">
<table id="logTable">
<thead>
<tr>
<th>ID</th>
<th>Username</th>
<th>Timestamp</th>
<th>Action</th>
<th>IP Address</th>
</tr>
</thead>

<tbody>

<?php if ($logs->num_rows > 0): ?>
<?php while($row = $logs->fetch_assoc()): ?>
<tr>
<td><?= $row['id'] ?></td>
<td><?= htmlspecialchars($row['username']) ?></td>
<td><?= date('M d, Y H:i', strtotime($row['timestamp'])) ?></td>
<td><?= htmlspecialchars($row['action']) ?></td>
<td style="font-family:monospace;"><?= htmlspecialchars($row['ip_address']) ?></td>
</tr>
<?php endwhile; ?>
<?php else: ?>
<tr>
<td colspan="5" style="text-align:center;">No records found.</td>
</tr>
<?php endif; ?>

</tbody>
</table>
</div>

</div>

<script>
function filterTable() {
    let input = document.getElementById("liveSearch").value.toLowerCase();
    let rows = document.querySelectorAll("#logTable tbody tr");

    rows.forEach(row => {
        row.style.display =
            row.innerText.toLowerCase().includes(input) ? "" : "none";
    });
}

function exportCSV(filename) {
    let csv = [];
    let rows = document.querySelectorAll("table tr");

    rows.forEach(row => {
        let cols = row.querySelectorAll("td, th");
        let data = [];
        cols.forEach(col => data.push('"' + col.innerText + '"'));
        csv.push(data.join(","));
    });

    let file = new Blob([csv.join("\n")], { type: "text/csv" });
    let link = document.createElement("a");

    link.href = URL.createObjectURL(file);
    link.download = filename;
    link.click();
}
</script>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>