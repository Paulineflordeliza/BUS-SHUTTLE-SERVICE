
<?php
session_start();

function getPhilippineHolidays($year = null) {
    $year = $year ?? date('Y');
    $url = "https://date.nager.at/Api/v2/PublicHolidays/$year/PH";

    $response = @file_get_contents($url);
    if (!$response) return []; // fallback if API fails

    $holidays = json_decode($response, true);
    $dates = [];
    foreach ($holidays as $holiday) {
        $dates[] = $holiday['date']; // format YYYY-MM-DD
    }
    return $dates;
}

$holidayDates = getPhilippineHolidays();
$today = date('Y-m-d');
$isHoliday = in_array($today, $holidayDates);



$allowed_roles = [
    'employee',
    'coordinator1',
    'coordinator2',
    'coordinator3',
    'coordinator11',  // incoming only
    'coordinator22',  // outgoing only 2nd factory
    'coordinator33'   // outgoing only 1st factory
];


if (!isset($_SESSION['username']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: index.php");
    exit();
}

$profileName = $_SESSION['username'];
$factory = null;


if ($profileName === "coordinator1") {
    $factory = "First Factory";
} elseif ($profileName === "coordinator2") {
    $factory = "Second Factory";
} elseif ($profileName === "coordinator3") {
    $factory = "Second Factory"; 

} elseif ($profileName === "coordinator11") {
    // incoming only
    $access = "incoming-only";

} elseif ($profileName === "coordinator22") {
    // outgoing only - 2nd factory
    $factory = "Second Factory";
    $access = "outgoing-only";

} elseif ($profileName === "coordinator33") {
    // outgoing only - 1st factory
    $factory = "First Factory";
    $access = "outgoing-only";
}

// activity_logs - updated for role support
function logAction($conn, $username, $action, $role = 'user') {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
    $stmt = $conn->prepare("INSERT INTO activity_logs (username, role, action, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $username, $role, $action, $ip);
    $stmt->execute();
    $stmt->close();
}







?>


<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Employee Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
    <style>
        
```css
*{
box-sizing:border-box;
font-family:'Segoe UI',sans-serif;
margin:0;
padding:0;
}

/* MAIN BACKGROUND */
body{
display:flex;
flex-direction:column;
min-height:100vh;
background:linear-gradient(135deg,#0d183f,#162a63);
color:white;
}

/* HAMBURGER */
.hamburger{
position:fixed;
top:15px;
left:15px;
z-index:2000;
width:40px;
height:40px;
background:linear-gradient(145deg,#1f3c88,#1c2f6a);
border:none;
border-radius:50%;
cursor:pointer;
display:flex;
flex-direction:column;
justify-content:center;
align-items:center;
gap:4px;
box-shadow:0 4px 8px rgba(0,0,0,0.4);
}

.hamburger span{
width:18px;
height:2px;
background:#fff;
border-radius:2px;
}

/* SIDEBAR */
.sidebar{
background:#0f1f4a;
width:250px;
padding:20px;
position:fixed;
top:0;
left:0;
height:100%;
box-shadow:2px 0px 12px rgba(0,0,0,0.4);
padding-top:80px;
}

body:not(.sidebar-open) .sidebar{
transform:translateX(-100%);
}

/* MAIN CONTENT */
.main-content{
margin-left:260px;
padding:20px;
}

/* PROFILE */
.profile{
display:flex;
align-items:center;
background:rgba(255,255,255,0.08);
padding:10px;
border-radius:10px;
margin-bottom:40px;
font-weight:bold;
border:1px solid rgba(255,255,255,0.1);
}

.profile::before{
content:"👤";
font-size:30px;
margin-right:10px;
}

/* NAV LINKS */
.nav-link{
display:flex;
align-items:center;
gap:10px;
padding:10px 12px;
border-radius:8px;
margin-bottom:8px;
cursor:pointer;
transition:0.25s;
font-weight:500;
color:rgba(255,255,255,0.7);
text-decoration:none;
}

.nav-link:hover{
background:rgba(255,255,255,0.08);
}

.nav-link.active{
background:rgba(255,255,255,0.12);
color:white;
}

/* ICONS */
.nav-link.reports::before{content:"📊";}
.nav-link.scanner::before{content:"🔍";}
.nav-link.vehicle::before{content:"🚗";}
.nav-link.logout::before{content:"↩";}

/* HEADER */
.header{
display:flex;
justify-content:space-between;
align-items:center;
margin-bottom:20px;
}

.title{
font-size:24px;
font-weight:bold;
margin-left:50px;
}

/* SEARCH BAR */
.search-bar{
display:flex;
align-items:center;
background:rgba(255,255,255,0.08);
border-radius:10px;
padding:8px 12px;
max-width:400px;
border:1px solid rgba(255,255,255,0.15);
}

.search-bar input{
border:none;
outline:none;
flex:1;
padding-left:10px;
font-size:16px;
background:transparent;
color:white;
}

/* TABLE */
.table-container{
width:100%;
overflow-x:auto;
max-height:500px;
}

table{
width:100%;
border-collapse:collapse;
min-width:600px;
}

thead{
position:sticky;
top:0;
background:#1c2f6a;
color:white;
}

th,td{
padding:12px 15px;
border:1px solid rgba(255,255,255,0.08);
text-align:center;
}

tbody td{
background:rgba(255,255,255,0.03);
}

tbody tr:nth-child(even){
background:rgba(255,255,255,0.04);
}

tbody tr:hover{
background:rgba(255,255,255,0.08);
}

/* TABLE BUTTONS */
.table-buttons{
display:flex;
flex-wrap:wrap;
justify-content:center;
gap:12px;
margin:20px auto 0 auto;
}

/* BUTTON */
.action-btn{
min-width:120px;
width:140px;
padding:12px 20px;
font-size:14px;
font-weight:600;
color:white;
background:linear-gradient(145deg,#4f8ef7,#1e40af);
border-radius:8px;
border:none;
cursor:pointer;
box-shadow:0 6px 12px rgba(0,0,0,0.4);
transition:0.25s;
}

.action-btn:hover{
transform:scale(1.05);
}

/* SCANNER SECTION (COMPACT) */
#scanner-section {
  margin: 20px auto;
  width: 100%;
  max-width: 1000px;      /* slightly smaller max width */
  padding: 15px;           /* less padding */
  background: rgba(255,255,255,0.05);
  border-radius: 12px;
  box-shadow: 0px 4px 10px rgba(0,0,0,0.4);
  display: grid;
  grid-template-columns: 2fr 1fr; /* camera wider than form */
  gap: 15px;                     /* smaller gap */
}

/* CAMERA CARD */
.camera-card {
  padding: 15px;                 /* smaller padding */
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 12px;
  text-align: center;
  background: rgba(255,255,255,0.04);
}

.camera-card video {
  width: 100%;
  height: 300px;                 /* smaller video */
  object-fit: cover;
  border-radius: 10px;
  border: 2px solid #4f8ef7;
}

/* FORM CARD */
.form-card {
  padding: 15px;                 /* smaller padding */
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 12px;
  background: rgba(255,255,255,0.04);
}

/* FORM LABELS & INPUTS */
.form-card label {
  display: block;
  margin-top: 8px;               /* slightly smaller margin */
  font-weight: 600;
}

.form-card input,
.form-card textarea {
  width: 100%;
  margin-top: 5px;
  padding: 6px;                  /* smaller padding */
  border: 1px solid rgba(255,255,255,0.2);
  border-radius: 8px;
  background: rgba(255,255,255,0.08);
  color: white;
}

/* FORM BUTTONS */
.button-row {
  text-align: right;
  margin-top: 10px;              /* smaller margin */
}

.button-row button {
  padding: 6px 12px;             /* smaller button */
  border: none;
  border-radius: 8px;
  background: #4f8ef7;
  color: white;
  cursor: pointer;
}

.button-row button:hover {
  background: #1e40af;
}

/* RESPONSIVE - Tablets/Laptops */
@media(max-width: 1024px) {
  #scanner-section {
    grid-template-columns: 1fr;   /* stack vertically */
  }

  .camera-card video {
    height: 250px;                /* smaller video on tablets/phones */
  }
}

/* RESPONSIVE - Phones */
@media(max-width: 480px) {
  .nav-link { font-size: 14px; }
  .profile { font-size: 12px; }
  .action-btn { font-size: 13px; }
}

    </style>
</head>
<body class="sidebar-open">

    
   <button id="hamburgerBtn" class="hamburger" onclick="toggleSidebar()">
  <span></span>
  <span></span>
  <span></span>
</button>

    
   <div class="sidebar">

    <div class="profile"><?= htmlspecialchars($profileName) ?></div>

    <!-- Reports -->
    <a href="#"
       class="nav-link reports active"
       onclick="logAction('Opened Reports')">
       Reports
    </a>

    <!-- Vehicle Count -->
    <a href="#"
       class="nav-link vehicle"
       onclick="logAction('Viewed Vehicle Count')">
       Vehicle Count
    </a>

    <!-- Scanner -->
    <a href="#"
       class="nav-link scanner"
       onclick="logAction('Opened QR Scanner')">
       Scanner
    </a>

    <!-- Activity Log -->
    <div class="nav-link"
         id="nav-activity-log"
         onclick="logAction('Viewed Activity Log', 'employee_actlog.php');">
        <span>📝</span> Activity Log
    </div>

    <!-- Logout -->
    <a href="javascript:void(0)"
       class="nav-link"
       style="text-decoration:none; color:inherit;"
       onclick="logAction('Clicked Logout', 'employee_actlog.php?logout=1');">
        <span>↩️</span> Log Out
    </a>

</div>

    
    <div class="main-content">
        <div class="header">
            <div class="title">Dashboard</div>
            <div class="brand"><span>AGDON</span><span>BUS</span><span>SERVICE</span></div>
        </div>

     <div id="reports-section">
    <div class="table-container">
        
     <div class="search-bar" style="margin-bottom:2px; display:flex; align-items:center; gap:5px; background:#f5f5f5; padding:6px; border-radius:5px;">
    <i>🔍</i>
    <input type="text" id="tripSearchInput" placeholder="Search" 
           onkeyup="searchTrips(this.value)"
           style="flex:1; padding:6px; border:none; outline:none; background:transparent;">
    <i id="tripClearSearch" style="display:none; cursor:pointer;" onclick="clearSearch()">❌</i>
</div>

<!-- 
<div style="margin-bottom:10px; display:flex; align-items:center; gap:10px;">
    <label for="tripSelectedDate"><b>Select Date:</b></label>
    <input type="date" id="tripSelectedDate" style="padding:4px;">
    <button id="tripFilterDateButton" style="padding:4px 10px; background:#4CAF50; color:white; border:none; border-radius:4px; cursor:pointer;">
        Filter
    </button>
    <button id="tripClearDateButton" style="padding:4px 10px; background:#f44336; color:white; border:none; border-radius:4px; cursor:pointer;">
        Clear
    </button>
</div>
-->

<!-- ✅ End Date Filter Section -->


        <?php if($isHoliday): ?>
<div style="padding:10px; background:#ffcc00; border-radius:8px; text-align:center; font-weight:bold; margin-bottom:10px;">
    🎉 Today is a Philippine holiday! Holiday Trips are in effect.
</div>
<?php endif; ?>


        <table border="1" cellspacing="0" cellpadding="5">
            <thead>
                <tr>
                    <th>Select</th>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Plate</th>
                    <th>Vehicle Type</th>
                    <th>Route</th>
                    <th>Status</th>
                    <th>Count</th>
                    <th>Scanned At</th>
                </tr>
            </thead>
            <tbody id="tripTableBody">
                
            </tbody>
        </table>
    </div>

    
    <div class="table-buttons">
        <a href="incoming-am.php" class="action-btn">Incoming AM</a>
        <a href="incoming-pm.php" class="action-btn">Incoming PM</a>
        <a href="am-outgoing.php" class="action-btn">Outgoing AM</a>
        <a href="outgoing-pm.php" class="action-btn">Outgoing PM</a>
        <a href="summary.php" class="action-btn">Summary</a>
       
    </div>
</div>






        
        <div id="vehicle-section" style="display:none; margin-top:10px;">
    <h2>Vehicle Count</h2>

    
   <div class="search-bar" style="margin-bottom:2px; display:flex; align-items:center; gap:5px; background:#f5f5f5; padding:6px; border-radius:5px;">
    <i>🔍</i>
    <input type="text" id="vehicleSearchInput" placeholder="Search..." 
           onkeyup="searchVehicles(this.value)"
           style="flex:1; padding:6px; border:none; outline:none; background:transparent;">
    <i id="vehicleClearSearch" style="display:none; cursor:pointer;">❌</i>
</div>

<!-- 
<div style="margin-bottom:10px; display:flex; align-items:center; gap:10px;">
    <label for="tripSelectedDate"><b>Select Date:</b></label>
    <input type="date" id="tripSelectedDate" style="padding:4px;">
    <button id="tripFilterDateButton" style="padding:4px 10px; background:#4CAF50; color:white; border:none; border-radius:4px; cursor:pointer;">
        Filter
    </button>
    <button id="tripClearDateButton" style="padding:4px 10px; background:#f44336; color:white; border:none; border-radius:4px; cursor:pointer;">
        Clear
    </button>
</div>
-->


    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Select</th><th>ID</th><th>Name</th><th>Plate</th>
                    <th>Vehicle Type</th><th>Route</th><th>Status</th>
                    <th>Count</th><th>Scanned At</th>
                </tr>
            </thead>
            <tbody id="vehicleTableBody"></tbody>
        </table>
    </div>

    <div class="table-buttons">
        <a href="exportAM.php" class="action-btn">Export AM</a>
        <a href="exportPM.php" class="action-btn">Export PM</a>
    </div>
</div>





        
        <div id="scanner-section" style="display:none;">
            <div class="camera-card">
                <video id="video" autoplay playsinline></video>
                <p id="qrResult">QR Result Will Appear Here</p>
            </div>
            <div class="form-card">
                <div class="section-title">QR Scanner</div>
                <label>Full Name:</label><input type="text" id="scanFullName" readonly>
                <label>Plate Number:</label><input type="text" id="scanPlateNumber" readonly>
                <label>Vehicle Type:</label><input type="text" id="scanVehicleType" readonly>
                <label>Route:</label><input type="text" id="scanRoute" readonly>
                <label>Status:</label><input type="text" id="scanStatus" readonly>
                <label>Scan Time (PH):</label><input type="text" id="scanTime" readonly>


                <div class="button-row">
                    <button onclick="stopScanner()">Stop Camera Scanner</button>
                </div>
            </div>
        </div>
    </div>




























    <script>
       
        function toggleSidebar() {
            document.body.classList.toggle('sidebar-open');
        }

        const navLinks = document.querySelectorAll('.nav-link');
        const sections = {
            reports: document.getElementById('reports-section'),
            vehicle: document.getElementById('vehicle-section'),
            scanner: document.getElementById('scanner-section')
        };

        function showSection(sectionKey) {
            for (let key in sections) {
                sections[key].style.display = 'none';
                document.querySelector('.nav-link.' + key)?.classList.remove('active');
            }
            sections[sectionKey].style.display = 'block';
            document.querySelector('.nav-link.' + sectionKey)?.classList.add('active');
        }

        navLinks.forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const sectionKey = link.classList.contains('reports') ? 'reports'
                                  : link.classList.contains('vehicle') ? 'vehicle'
                                  : link.classList.contains('scanner') ? 'scanner' : null;
                if(sectionKey) showSection(sectionKey);
                if(window.innerWidth <= 768) toggleSidebar();
            });
        });

        showSection('reports'); 





























const video = document.getElementById('video');
const qrResult = document.getElementById('qrResult');
let scanning = false;
let stream = null;

const COOLDOWN = 3 * 60 * 1000; // 3 minutes

/* =========================
   ACTIVITY LOGGER
========================= */
function logActivity(action) {
    fetch('action_log.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=' + encodeURIComponent(action)
    }).catch(() => {});
}

/* =========================
   BEEP SOUND
========================= */
function playBeep() {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'square';
        osc.frequency.setValueAtTime(1000, ctx.currentTime);
        gain.gain.setValueAtTime(0.2, ctx.currentTime);
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start();
        osc.stop(ctx.currentTime + 0.15);
    } catch (e) {
        console.warn('Beep not supported');
    }
}

/* =========================
   HANDLE QR DATA
========================= */
function handleQRData(qrData) {
    if (!qrData) return;
    const now = Date.now();

    let scannedCodes = JSON.parse(localStorage.getItem("scannedCodes") || "{}");

    // Prevent duplicate scans
    if (scannedCodes[qrData] && now - scannedCodes[qrData] < COOLDOWN) {
        qrResult.textContent = '⚠️ Already scanned recently!';
        logActivity('Duplicate QR scan blocked');
        return;
    }

    scannedCodes[qrData] = now;
    localStorage.setItem("scannedCodes", JSON.stringify(scannedCodes));

    playBeep();

    const lines = qrData.split('\n');
    if (lines.length < 5) {
        qrResult.textContent = '❌ Invalid QR format!';
        logActivity('Invalid QR scanned');
        return;
    }

    const fullName = lines[0].split(':')[1]?.trim() || '';
    const plateNumber = lines[1].split(':')[1]?.trim() || '';
    const vehicleType = lines[2].split(':')[1]?.trim() || '';
    const route = lines[3].split(':')[1]?.trim() || '';
    const status = lines[4].split(':')[1]?.trim().toUpperCase() || '';

    qrResult.textContent =
        ['INCOMING', 'OUTGOING', 'CHECKING'].includes(status)
            ? `${status} Processing...`
            : 'Unknown status!';

    document.getElementById('scanFullName').value = fullName;
    document.getElementById('scanPlateNumber').value = plateNumber;
    document.getElementById('scanVehicleType').value = vehicleType;
    document.getElementById('scanRoute').value = route;
    document.getElementById('scanStatus').value = status;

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

            // ✅ LOG SUCCESSFUL SCAN
            logActivity(
                `Scanned QR (${status}) | Plate: ${plateNumber} | Name: ${fullName}`
            );

            qrResult.textContent = `${status} ✅ Saved!`;
            if (typeof loadTripData === 'function') {
                loadTripData();
            }

        } else {
            qrResult.textContent = `${status} ❌ Error!`;
            logActivity(`QR save failed | Plate: ${plateNumber}`);
        }
    })
    .catch(() => {
        qrResult.textContent = `${status} ❌ Error!`;
        logActivity(`QR save request failed`);
    });
}

/* =========================
   START SCANNER
========================= */
function startScanner() {
    if (scanning) return;
    stopScanner();

    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
        .then(s => {
            stream = s;
            video.srcObject = stream;
            video.setAttribute('playsinline', true);
            video.play();
            scanning = true;
            qrResult.textContent = '📷 Scanning...';

            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d');

            function scanFrame() {
                if (!scanning) return;

                if (video.readyState === video.HAVE_ENOUGH_DATA) {
                    canvas.width = video.videoWidth;
                    canvas.height = video.videoHeight;
                    context.drawImage(video, 0, 0, canvas.width, canvas.height);
                    const imageData = context.getImageData(0, 0, canvas.width, canvas.height);
                    const code = jsQR(imageData.data, imageData.width, imageData.height, {
                        inversionAttempts: "dontInvert"
                    });
                    if (code) handleQRData(code.data);
                }
                requestAnimationFrame(scanFrame);
            }
            scanFrame();
        })
        .catch(() => alert('Camera not available or permission denied.'));
}

/* =========================
   STOP SCANNER
========================= */
function stopScanner() {
    if (stream) {
        stream.getTracks().forEach(track => track.stop());
        video.srcObject = null;
        stream = null;
    }
    scanning = false;
    qrResult.textContent = 'Camera stopped.';
}

/* =========================
   AUTO START
========================= */
setTimeout(() => {
    if (!scanning) startScanner();
}, 2000);






       
        const vehicleBody=document.getElementById('vehicleTableBody');
        function loadVehicles(){
            const checkedIds = Array.from(vehicleBody.querySelectorAll("input:checked")).map(cb=>cb.closest("tr").dataset.id);
            fetch('fetch_vehicle_data.php').then(r=>r.json()).then(rows=>{
                vehicleBody.innerHTML='';
                rows.forEach(row=>{
                    const tr = document.createElement('tr');
                    tr.dataset.id=row.id;
                    tr.innerHTML = `<td><input type='checkbox'></td>
                                    <td>${row.id}</td>
                                    <td>${row.name}</td>
                                    <td>${row.plate}</td>
                                  <td>${row.type}</td>
                                  <td>${row.route}</td>
                                    <td>${row.status}</td>
                                    <td>${row.count}</td>
                                    <td>${row.scanned_at}</td>`;
                    if(checkedIds.includes(row.id)) tr.querySelector("input").checked=true;
                    vehicleBody.appendChild(tr);
                });
            });
        }
        setInterval(loadVehicles, 2000);
        loadVehicles();

      

        function exportVehicle(type){ window.location.href="export_vehicle.php?type="+encodeURIComponent(type); }
        
        function confirmLogout() {
    if (confirm("Are you sure you want to log out?")) {
        window.location.href = "logout.php";
    }
}



function toggleSidebar() {
    document.body.classList.toggle("sidebar-open");
}


const links = document.querySelectorAll('.sidebar .nav-link');
links.forEach(link => {
    link.addEventListener('click', () => {
        document.body.classList.remove("sidebar-open");
    });
});

function confirmLogout() {
    if (confirm("Are you sure you want to log out?")) {
        window.location.href = "logout.php"; 
    }
}


function toggleSidebar() {
    document.body.classList.toggle('sidebar-open');
}





function searchVehicleTable() {
    const input = document.getElementById("vehicleSearchInput").value.toLowerCase().trim();
    const tableBody = document.getElementById("vehicleTableBody");
    const rows = tableBody.getElementsByTagName("tr");

    let anyMatch = false;

    for (let row of rows) {
        const cells = row.getElementsByTagName("td");
        let match = false;

        
        for (let i = 1; i < cells.length; i++) {
            if (cells[i].textContent.toLowerCase().includes(input)) {
                match = true;
                break;
            }
        }

        row.style.display = match ? "" : "none";
        if (match) anyMatch = true;
    }

    
    let noDataRow = document.getElementById("noDataRow");
    if (!anyMatch && input !== "") {
        if (!noDataRow) {
            noDataRow = document.createElement("tr");
            noDataRow.id = "noDataRow";
            noDataRow.innerHTML = `<td colspan="9" style="text-align:center; color:red;">No data found</td>`;
            tableBody.appendChild(noDataRow);
        }
    } else {
        if (noDataRow) noDataRow.remove();
    }
}


function clearVehicleSearch() {
    document.getElementById("vehicleSearchInput").value = "";
    searchVehicleTable(); 
}


document.getElementById("vehicleSearchInput").addEventListener("keyup", searchVehicleTable);


const tableBody = document.getElementById("vehicleTableBody");
const observer = new MutationObserver(() => {
    const currentSearch = document.getElementById("vehicleSearchInput").value.trim();
    if (currentSearch !== "") {
        searchVehicleTable();
    }
});
observer.observe(tableBody, { childList: true });





       
        const tripBody = document.getElementById('tripTableBody');

        function loadTrips() {
            const checkedIds = Array.from(tripBody.querySelectorAll("input:checked")).map(cb=>cb.closest("tr").dataset.id);
            fetch('fetch_trip_data.php')
            .then(r=>r.json())
            .then(rows=>{
                tripBody.innerHTML='';
                rows.forEach(row=>{
                    const tr=document.createElement('tr');
                    tr.dataset.id=row.id;
                    tr.innerHTML = `<td><input type='checkbox'></td>
                                    <td>${row.id}</td>
                                    <td>${row.name}</td>
                                    <td>${row.plate}</td>
                                    <td>${row.vehicle_type}</td>
                                    <td>${row.route}</td>
                                    <td>${row.status}</td>
                                    <td>${row.count}</td>
                                    <td>${row.scanned_at}</td>`;
                    if(checkedIds.includes(row.id)) tr.querySelector("input").checked=true;
                    tripBody.appendChild(tr);
                });
            });
        }
        setInterval(loadTrips, 2000);
        loadTrips();

      
       
        function getPHTime() {
            const now = new Date();
            return now.toLocaleString("en-PH", {timeZone:"Asia/Manila", year:"numeric", month:"2-digit", day:"2-digit", hour:"2-digit", minute:"2-digit", second:"2-digit", hour12:true}).replace(',','');
        }
        function updateClock() {
            const clockInput = document.getElementById("scanTime");
            if(clockInput) clockInput.value = getPHTime();
        }
        setInterval(updateClock, 1000);
        updateClock();









function searchTrips(value) {
    const input = value.toLowerCase().trim();
    const tableBody = document.getElementById("tripTableBody");
    const rows = tableBody.getElementsByTagName("tr");
    const clearBtn = document.getElementById("tripClearSearch");

    let anyMatch = false;

    for (let row of rows) {
        const cells = row.getElementsByTagName("td");
        let match = false;

        
        for (let i = 1; i < cells.length; i++) {
            if (cells[i].textContent.toLowerCase().includes(input)) {
                match = true;
                break;
            }
        }

        row.style.display = match ? "" : "none";
        if (match) anyMatch = true;
    }

    
    clearBtn.style.display = input !== "" ? "inline" : "none";

    
    let noDataRow = document.getElementById("tripNoDataRow");
    if (!anyMatch && input !== "") {
        if (!noDataRow) {
            noDataRow = document.createElement("tr");
            noDataRow.id = "tripNoDataRow";
            noDataRow.innerHTML = `<td colspan="9" style="text-align:center; color:red;">No data found</td>`;
            tableBody.appendChild(noDataRow);
        }
    } else {
        if (noDataRow) noDataRow.remove();
    }
}


function clearSearch() {
    document.getElementById("tripSearchInput").value = "";
    searchTrips("");
}


const tripTableBody = document.getElementById("tripTableBody");
const tripObserver = new MutationObserver(() => {
    const currentSearch = document.getElementById("tripSearchInput").value.trim();
    if (currentSearch !== "") {
        searchTrips(currentSearch);
    }
});
tripObserver.observe(tripTableBody, { childList: true });


function toggleSidebar(hamburger) {
  // Toggle sidebar-open class for showing the sidebar
  document.body.classList.toggle('sidebar-open');

  // Toggle the active class on the hamburger (to animate to X)
  hamburger.classList.toggle('active');
}

function confirmLogout() {
  if (confirm("Are you sure you want to log out?")) {
    window.location.href = "/logout.php"; // Update with actual logout URL
  }
}








function filterTripsByDate() {
    const selectedDate = document.getElementById('tripSelectedDate').value;
    const rows = document.querySelectorAll('#tripTableBody tr');

    if (!selectedDate) return;

    rows.forEach(row => {
        const dateCell = row.cells[8]; // 9th column (0-based index)
        const fullDate = dateCell.textContent.trim(); // e.g., "2025-10-21 14:45:00"
        const rowDate = fullDate.split(' ')[0]; // get only the date part "2025-10-21"

        // Show row if date matches, else hide it
        row.style.display = (rowDate === selectedDate) ? '' : 'none';
    });
}

// Clear the selected date filter and show all rows
function clearDateFilter() {
    document.getElementById('tripSelectedDate').value = '';
    const rows = document.querySelectorAll('#tripTableBody tr');

    rows.forEach(row => {
        row.style.display = ''; // Show all rows
    });
}

// Attach event listeners to buttons
document.getElementById('tripFilterDateButton').addEventListener('click', function (e) {
    e.preventDefault(); // Prevent form submit or reload
    filterTripsByDate();
});

document.getElementById('tripClearDateButton').addEventListener('click', function (e) {
    e.preventDefault();
    clearDateFilter();
});





function logAction(action, redirectUrl = null) {
    fetch("action_log.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "action=" + encodeURIComponent(action)
    })
    .finally(() => {
        if (redirectUrl) {
            window.location = redirectUrl;
        }
    });
}


const isHoliday = <?= $isHoliday ? 'true' : 'false'; ?>;


async function updateTripCounters() {
    try {
        const response = await fetch('trip_counters.php');
        const data = await response.json();

        document.getElementById('holidayTrips').textContent = data.holiday_trips;
        document.getElementById('badWeatherTrips').textContent = data.bad_weather_trips;
    } catch (error) {
        console.error('Error fetching trip counters:', error);
    }
}

// Run on page load
updateTripCounters();

// Optional: update every 30 seconds
setInterval(updateTripCounters, 30000);

    </script>
</body>
</html>
