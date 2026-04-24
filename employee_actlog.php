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
        INSERT INTO employee_activity_logs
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
   BASE QUERY
------------------- */
$params = [];
$types  = "";

/* coordinators see all, employees see only their own */
if (strpos($loggedInRole, 'coordinator') === 0) {
    $query = "
        SELECT id, username, role, action, ip_address, timestamp
        FROM employee_activity_logs
        WHERE 1=1
    ";
} else {
    $query = "
        SELECT id, username, role, action, ip_address, timestamp
        FROM employee_activity_logs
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
:root{
    --primary:#0d183f;
    --accent:#4ba3ff;
    --danger:#ff4b4b;
    --success:#2ecc71;
    --glass:rgba(255,255,255,0.08);
    --text-light:#ffffff;
    --text-muted:rgba(255,255,255,0.6);
}

body{
    font-family:'Segoe UI',Tahoma,sans-serif;
    margin:0;
    padding:40px;
    color:var(--text-light);

    background:
    linear-gradient(rgba(13,24,63,0.9),rgba(13,24,63,0.9)),
    url('bus-bg.jpg') center/cover no-repeat fixed;
}

/* MAIN CONTAINER */

.container{
    max-width:1200px;
    margin:auto;
    padding:30px;

    background:var(--glass);
    backdrop-filter:blur(15px);

    border-radius:14px;
    border:1px solid rgba(255,255,255,0.1);

    box-shadow:0 15px 40px rgba(0,0,0,0.5);
}

/* HEADER */

.header{
    display:flex;
    justify-content:space-between;
    align-items:center;

    padding-bottom:20px;
    margin-bottom:20px;

    border-bottom:1px solid rgba(255,255,255,0.2);
}

.header h2{
    margin:5px 0;
}

/* FILTER AREA */

.filters{
    display:flex;
    gap:12px;
    flex-wrap:wrap;
    align-items:flex-end;
    margin-bottom:20px;
}

/* INPUTS */

.search-input{
    padding:10px;
    border-radius:6px;
    border:1px solid rgba(255,255,255,0.2);

    background:rgba(255,255,255,0.05);
    color:white;
}

.search-input::placeholder{
    color:var(--text-muted);
}

/* BUTTONS */

.btn{
    padding:10px 18px;
    border:none;
    border-radius:6px;
    cursor:pointer;
    font-weight:500;
    transition:.3s;
}

.btn-filter{
    background:var(--accent);
    color:white;
}

.btn-filter:hover{
    background:#2f8fe6;
}

.btn-export{
    background:var(--success);
    color:white;
}

.btn-export:hover{
    background:#27ae60;
}

/* LOGOUT */

.logout-link{
    color:var(--danger);
    font-weight:bold;
    text-decoration:none;
}

.logout-link:hover{
    text-decoration:underline;
}

/* TABLE */

table{
    width:100%;
    border-collapse:collapse;
    background:rgba(255,255,255,0.05);
    border-radius:10px;
    overflow:hidden;
}

/* HEADER */

th{
    background:var(--primary);
    color:white;

    padding:12px;
    font-size:12px;
    text-transform:uppercase;

    position:sticky;
    top:0;
}

/* BODY */

td{
    padding:12px;
    border-bottom:1px solid rgba(255,255,255,0.1);
    font-size:14px;
}

/* ROW HOVER */

tr:hover{
    background:rgba(75,163,255,0.1);
}

/* SCROLLBAR */

::-webkit-scrollbar{
    width:8px;
}

::-webkit-scrollbar-thumb{
    background:var(--accent);
    border-radius:10px;
}

::-webkit-scrollbar-track{
    background:rgba(255,255,255,0.1);
}
</style>
</head>

<body>

<div class="container">

<div class="header">
<div>
    <a href="employee.php" class="btn" style="background:#95a5a6;color:white;">← Back</a>
    <h2>Activity Logs</h2>
    <small>
        Logged in as:
        <b><?= htmlspecialchars($loggedInUser) ?></b>
        (<?= htmlspecialchars($loggedInRole) ?>)
    </small>
</div>

<a href="?logout=1" class="logout-link" onclick="return confirm('Logout?')">
    Logout
</a>
</div>

<form method="POST" class="filters">
    <div>
        <label>Start Date</label><br>
        <input type="date" name="start_date" class="search-input"
               value="<?= $_POST['start_date'] ?? '' ?>">
    </div>

    <div>
        <label>End Date</label><br>
        <input type="date" name="end_date" class="search-input"
               value="<?= $_POST['end_date'] ?? '' ?>">
    </div>

    <button class="btn btn-filter">Filter</button>

    <input type="text" id="liveSearch" class="search-input"
           placeholder="Search..." onkeyup="filterTable()">
</form>

<div style="max-height:600px; overflow:auto;">
<table id="logTable">
<thead>
<tr>
    <th>ID</th>
    <th>Username</th>
    <th>Role</th>
    <th>Action</th>
    <th>IP Address</th>
    <th>Timestamp</th>
</tr>
</thead>

<tbody>
<?php if ($logs->num_rows > 0): ?>
<?php while ($row = $logs->fetch_assoc()): ?>
<tr>
    <td><?= htmlspecialchars($row['id']) ?></td>
    <td><?= htmlspecialchars($row['username']) ?></td>
    <td><?= htmlspecialchars($row['role']) ?></td>
    <td><?= htmlspecialchars($row['action']) ?></td>

    <!-- IP IS ALWAYS SHOWN -->
    <td style="font-family:monospace;color:#555;">
        <?= htmlspecialchars($row['ip_address']) ?>
    </td>

    <td><?= date('M d, Y H:i', strtotime($row['timestamp'])) ?></td>
</tr>
<?php endwhile; ?>
<?php else: ?>
<tr>
    <td colspan="6" style="text-align:center;padding:40px;">
        No records found.
    </td>
</tr>
<?php endif; ?>
</tbody>
</table>
</div>

</div>

<script>
function filterTable() {
    const value = document.getElementById("liveSearch").value.toLowerCase();
    document.querySelectorAll("#logTable tbody tr").forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(value) ? "" : "none";
    });
}
</script>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>