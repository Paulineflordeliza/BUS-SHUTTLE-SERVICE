<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'driver') {
    header("Location: index.php");
    exit();
}
$profileName = trim($_SESSION['username']); 

$conn = new mysqli("localhost", "u963598864_importantdata", "u963598864_Importantdata", "u963598864_importantdata");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$tripDataRows = "";

$stmt = $conn->prepare("SELECT id, name, plate, vehicle_type, route, status, count, scanned_at 
                        FROM trip_data 
                        WHERE LOWER(TRIM(name)) = LOWER(?) 
                        ORDER BY scanned_at DESC");
$stmt->bind_param("s", $profileName);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $tripDataRows .= "<tr>
            <td data-label='ID'>" . htmlspecialchars($row['id']) . "</td>
            <td data-label='Driver'>" . htmlspecialchars($row['name']) . "</td>
            <td data-label='Plate'>" . htmlspecialchars($row['plate']) . "</td>
            <td data-label='Vehicle'>" . htmlspecialchars($row['vehicle_type']) . "</td>
            <td data-label='Route'>" . htmlspecialchars($row['route']) . "</td>
            <td data-label='Status'><span class='status-pill'>" . htmlspecialchars($row['status']) . "</span></td>
            <td data-label='Pax'>" . htmlspecialchars($row['count']) . "</td>
            <td data-label='Timestamp'>" . htmlspecialchars($row['scanned_at']) . "</td>
        </tr>";
    }
} else {
    $tripDataRows = "<tr><td colspan='8' style='text-align:center;'>No trips found.</td></tr>";
}

$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<title>Driver Dashboard</title>
<style>
:root {
    --primary-navy: #0d183f;
    --accent-blue: #4ba3ff;
    --accent-red: #ff4b4b;
    --glass: rgba(255, 255, 255, 0.08);
}
body { 
    margin:0; 
    display:flex;
    flex-direction: row;
    height:100vh; 
    background: linear-gradient(rgba(13, 24, 63, 0.85), rgba(13, 24, 63, 0.85)), url('bus-bg.jpg') no-repeat center center fixed; 
    background-size: cover; font-family: 'Poppins', sans-serif; 
    color: white; 
    overflow: hidden;
}
.sidebar { background-color: var(--primary-navy);
width: 320px;
display: flex;
flex-direction: column;
padding-top: 60px;
z-index: 1000;
border-right: 1px solid rgba(255,255,255,0.05);
    
}

.driver-badge {
background: var(--accent-blue);
color: white; 
padding: 6px 16px; 
border-radius: 6px;
font-size: 14px; 
font-weight: 700; 
letter-spacing: 2px;
margin-left: 30px; 
width: fit-content;
text-transform: uppercase;
}
.profile-name { font-weight: 600; font-size: 32px;
margin: 15px 0 40px 30px;
letter-spacing: -0.5px;
line-height: 1.1;
}
.nav-link { padding: 18px 30px;
text-decoration: none; 
color: rgba(255,255,255,0.5);
font-size: 16px; transition: 0.3s;
border-left: 5px solid transparent;
display: block; 
text-align: left;
}
.nav-link:hover, .nav-link.active { color: white;
background: rgba(255,255,255,0.05);
border-left: 5px solid var(--accent-blue);
}
.logout-link { color: var(--accent-red);
font-weight: 600;
cursor: pointer;
}
.main-content { flex:1; 
padding: 60px; 
overflow-y: auto;
}
.header-flex { display: flex; 
justify-content: space-between;
align-items: flex-end; 
margin-bottom: 40px; 
flex-wrap: wrap; gap: 15px;
}
.page-title h1 { font-size: 48px;
font-weight: 600; 
margin: 0; letter-spacing: -1.5px;
}
.brand-logo {
    font-size: 14px;
color: rgba(255,255,255,0.4);
letter-spacing: 1px; 
    
}
.brand-logo span { 
    color: var(--accent-blue);
}
.controls-container { 
    display: flex;
gap: 15px; 
margin-bottom: 25px; 
flex-wrap: wrap;
}
.search-box, .filter-box { display: inline-flex;
gap: 10px;
background: rgba(0,0,0,0.2);
padding: 8px; border-radius: 10px; 
    
}
input[type="date"], input[type="text"] { background: rgba(255,255,255,0.05);
border: 1px solid rgba(255,255,255,0.1);
color: white;
padding: 8px 12px; 
border-radius: 8px; 
outline: none; 
font-family: inherit; 
    
}
.btn {
    border: none;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 500;
    cursor: pointer; 
    text-decoration: none;
    display: inline-flex;
    align-items: center; 
    gap: 8px;
    
}
.btn-export { 
    background: var(--accent-blue);
color: white; 
    
}
.btn-apply { 
    background: #2ecc71;
color: white;
}
.table-container {
    background: var(--glass); 
    backdrop-filter: blur(15px);
    border-radius: 16px; 
    border: 1px solid rgba(255,255,255,0.1);
    overflow: hidden; 
    
}
table { width: 100%;
border-collapse: collapse;
}
th { 
    text-align: left; 
padding: 20px; 
color: rgba(255,255,255,0.4);
font-size: 11px;
text-transform: uppercase;
border-bottom: 1px solid rgba(255,255,255,0.1);
}
td { 
    padding: 18px 20px; 
border-bottom: 1px solid rgba(255,255,255,0.05);
font-size: 14px;
}
.status-pill { 
    padding: 4px 10px; 
border-radius: 4px; background: rgba(75, 163, 255, 0.15);
color: var(--accent-blue);
font-size: 12px; 
    
}
.modal-overlay { 
    position: fixed;
top: 0; left: 0;
width: 100%; 
height: 100%; 
background: rgba(13, 24, 63, 0.9);
backdrop-filter: blur(8px);
display: none; justify-content: center; align-items: center; z-index: 2000; 
    
}
.modal-content {
    background: var(--glass); 
    border: 1px solid rgba(255, 255, 255, 0.1); 
    padding: 40px; 
    border-radius: 20px;
    text-align: center; 
    width: 90%; max-width: 400px; 
    box-shadow: 0 20px 50px rgba(0,0,0,0.5);
    }
.modal-content h2 { 
    margin: 0; 
font-weight: 600; 
letter-spacing: -1px; 
    
}
.modal-content p { 
    color: rgba(255, 255, 255, 0.6);
    margin: 15px 0 30px 0; 
    
}
.modal-buttons { display: flex; 
gap: 15px; 
justify-content: center;
}
.btn-cancel { 
    background: rgba(255, 255, 255, 0.1);
color: white; 
    
}
.btn-confirm { 
    background: var(--accent-red);
    color: white; text-decoration: none; 
    
}
@media (max-width: 900px) {
    body { 
        flex-direction: column;
    overflow-y: auto; 
    height: auto; }
    .sidebar { 
        position: fixed;
        bottom: 0; 
        left: 0; width: 100%;
        height: auto; 
        border-right: none;
        border-top: 1px solid rgba(255,255,255,0.1); background: rgba(13, 24, 63, 0.95); backdrop-filter: blur(10px);
        flex-direction: row; 
        justify-content: space-around; padding-top: 10px;
        
        
    }
    .driver-badge, .profile-name { 
        display: none;
        
        
    }
    nav { display: flex;
    width: 100%; 
        
    }
    .nav-link { border-left: none;
    border-top: 3px solid transparent;
    text-align: center;
    padding: 15px 5px; 
    flex: 1; font-size: 11px;
    
        
    }
    .nav-link.active { 
        border-top: 3px solid var(--accent-blue);
    }
    .main-content {
        padding: 30px 20px 100px 20px;
        }
    table, thead, tbody, th, td, tr {
        display: block;
        
        
    }
    thead tr { 
        position: absolute; top: -9999px;
        
        
    }
    tr { 
        border-bottom: 2px solid rgba(255,255,255,0.1);
    margin-bottom: 15px;
    background: rgba(255,255,255,0.02); 
    border-radius: 12px; padding: 10px;
    }
    td { 
        border: none;
    position: relative;
    padding-left: 45% !important; text-align: right; }
    td:before {
        content: attr(data-label);
        position: absolute; left: 20px;
        font-weight: 600; color: rgba(255,255,255,0.4);
        text-transform: uppercase; font-size: 10px;
        
        
    }
}
#driverAI{
    position:fixed;
bottom:25px;
right:25px;
width:320px;
background:#0d183f;
border-radius:14px;
box-shadow:0 15px 40px rgba(0,0,0,0.6);
overflow:hidden;z-index:3000;
display:flex;flex-direction:column;border:1px solid rgba(255,255,255,0.1);
    
}
#aiHeader{background:#4ba3ff;
padding:10px 14px;
font-weight:600;
font-size:14px;
    
}
#aiMessages{
    height:220px;
overflow-y:auto;
padding:12px;
font-size:13px;
    
}
#aiInputBox{
    display:flex;
border-top:1px solid rgba(255,255,255,0.1);
    
}
#aiInput{
    flex:1
;border:none;
background:rgba(255,255,255,0.05);
color:white;padding:10px;outline:none;
font-family:Poppins;
    
}
#aiSend{
    background:#4ba3ff;
border:none;color:white;
padding:10px 14px;cursor:pointer;
    
}
.aiQuick{
    background:rgba(255,255,255,0.08);
border:none;color:white;font-size:11px;
padding:6px 8px;border-radius:6px;
cursor:pointer;
    
}
.aiQuick:hover{
    background:#4ba3ff;
    
}

@media (max-width:900px){

#driverAI{
bottom:90px;
right:10px;
width:260px;
}

#aiMessages{
height:180px;
}

#aiHeader{
background:#4ba3ff;
padding:10px 14px;
font-weight:600;
font-size:14px;
display:flex;
justify-content:space-between;
align-items:center;
cursor:pointer;
}

#aiToggle{
font-size:16px;
cursor:pointer;
}

#driverAI.collapsed #aiMessages,
#driverAI.collapsed #aiQuickButtons,
#driverAI.collapsed #aiInputBox{
display:none;
}

#driverAI.collapsed{
height:auto;
}
#showAI{
    position:fixed;
    bottom:20px;
    right:20px;
    padding:10px 16px;
    cursor:pointer;
}
</style>
<body>
<aside class="sidebar">
    <div class="driver-badge">ACTIVE DRIVER</div>
    <div class="profile-name"><?= htmlspecialchars($profileName) ?></div>
    <nav>
        <a href="#" class="nav-link active">Reports</a>
        <a href="info.php" class="nav-link">Driver Info</a>
        <a href="driver_gps.php" class="nav-link">Tracking</a>
      
        <a href="#" class="nav-link logout-link" id="logoutBtn">Sign Out</a>
    </nav>
</aside>
<main class="main-content">
    <div class="header-flex">
        <div class="page-title">
            <div class="brand-logo">AGDON <span>SHUTTLE SERVICE</span></div>
            <h1>Reports</h1>
        </div>
        <a href="export_driver_trips.php" target="_blank" class="btn btn-export">📥 Export</a>
    </div>
    <div class="controls-container">
        <div class="search-box">
            <input type="text" id="tripSearchInput" placeholder="Plate / Route..." />
        </div>
        <div class="filter-box">
            <input type="date" id="tripSelectedDate" />
            <button id="tripFilterDateButton" class="btn btn-apply">Filter</button>
        </div>
    </div>
    <div class="table-container">
        <table id="tripTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Driver</th>
                    <th>Plate</th>
                    <th>Vehicle</th>
                    <th>Route</th>
                    <th>Status</th>
                    <th>Pax</th>
                    <th>Timestamp</th>
                </tr>
            </thead>
            <tbody><?= $tripDataRows ?></tbody>
        </table>
    </div>
</main>

<div id="logoutModal" class="modal-overlay">
    <div class="modal-content">
        <h2>Sign Out?</h2>
        <p>Are you sure you want to end your session?</p>
        <div class="modal-buttons">
            <button class="btn btn-cancel" id="cancelLogout">Stay</button>
            <a href="logout.php" class="btn btn-confirm">Sign Out</a>
        </div>
    </div>
</div>

<!-- DRIVER AI -->
<div id="driverAI">
    <div id="aiHeader">
        🤖 Driver Assistant
        <span id="aiToggle">—</span>
        <span id="aiHide" style="margin-left:10px;cursor:pointer;"></span>
    </div>

    <div id="aiMessages">Ask about your trips 👋</div>

    <div id="aiQuickButtons" style="padding:8px 10px;display:flex;flex-wrap:wrap;gap:6px">
        <button class="aiQuick">Trips Today</button>
        <button class="aiQuick">Trips Week</button>
        <button class="aiQuick">Last Trip</button>
        <button class="aiQuick">Busiest Route</button>
        <button class="aiQuick">Last 5 Trips</button>
    </div>

    <div id="aiInputBox">
        <input id="aiInput" placeholder="Ask something...">
        <button id="aiSend">Send</button>
    </div>
</div>

<script>
// Logout modal
const modal = document.getElementById("logoutModal");
document.getElementById("logoutBtn").onclick = e => { e.preventDefault(); modal.style.display="flex"; };
document.getElementById("cancelLogout").onclick = () => modal.style.display="none";
window.onclick = e => { if(e.target == modal) modal.style.display="none"; };

// Table search
document.getElementById("tripSearchInput").onkeyup = function() {
    let filter = this.value.toLowerCase();
    document.querySelectorAll("#tripTable tbody tr").forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(filter) ? "" : "none";
    });
};

// Date filter
document.getElementById("tripFilterDateButton").onclick = () => {
    const selectedDate = document.getElementById("tripSelectedDate").value;
    document.querySelectorAll("#tripTable tbody tr").forEach(row => {
        if(!selectedDate){ row.style.display=""; return; }
        const dateCell = row.cells[7].textContent.split(" ")[0].trim();
        row.style.display = (dateCell === selectedDate) ? "" : "none";
    });
};

/* AI Chat */
document.getElementById("aiSend").onclick = sendAI;
document.getElementById("aiInput").addEventListener("keypress", e => { if(e.key==="Enter") sendAI(); });

function sendAI(){
    let input = document.getElementById("aiInput");
    let msg = input.value.trim();
    if(msg==="") return;
    let chat = document.getElementById("aiMessages");
    chat.innerHTML += "<div><b>You:</b> "+msg+"</div>";
    fetch("driver_ai.php",{ method:"POST", headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:"message="+encodeURIComponent(msg) })
    .then(res=>res.json()).then(data=>{
        chat.innerHTML += "<div style='color:#4ba3ff'><b>AI:</b> "+data.reply+"</div>";
        chat.scrollTop = chat.scrollHeight;
    });
    input.value="";
}

// Quick buttons
document.querySelectorAll(".aiQuick").forEach(btn => {
    btn.onclick = function(){
        document.getElementById("aiInput").value = this.innerText;
        sendAI();
    };
});

const aiBox = document.getElementById("driverAI");
const aiHeader = document.getElementById("aiHeader");
const aiToggle = document.getElementById("aiToggle");
const aiHide = document.getElementById("aiHide");
const aiMessages = document.getElementById("aiMessages");
const aiQuickButtons = document.getElementById("aiQuickButtons");
const aiInputBox = document.getElementById("aiInputBox");

/* minimize */
aiHeader.onclick = function(){
    if(aiMessages.style.display === "none"){
        aiMessages.style.display = "block";
        aiQuickButtons.style.display = "flex";
        aiInputBox.style.display = "flex";
        aiToggle.innerText = "—";
    }else{
        aiMessages.style.display = "none";
        aiQuickButtons.style.display = "none";
        aiInputBox.style.display = "none";
        aiToggle.innerText = "+";
    }
};

/* hide */
aiHide.onclick = function(e){
    e.stopPropagation();
    aiBox.style.display = "none";
};
    
    
    
    

</script>
</body>
</html>