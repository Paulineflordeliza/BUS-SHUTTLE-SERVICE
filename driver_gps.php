<?php
session_start();

// DRIVER AUTH
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'driver') {
    header("Location: index.php");
    exit();
}

$driverName = $_SESSION['username'];
$plateNumber = "";

// DATABASE 
$conn = new mysqli(
    "localhost",
    "u963598864_importantdata",
    "u963598864_Importantdata",
    "u963598864_importantdata"
);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$stmt = $conn->prepare("SELECT vehicle_plate_number FROM driver_info WHERE full_name LIKE ? LIMIT 1");
$likeName = "%$driverName%";
$stmt->bind_param("s",$likeName);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $plateNumber = $row['vehicle_plate_number'];
    $_SESSION['plateNumber'] = $plateNumber;
}

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Driver GPS Tracker</title>

<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css"/>
<link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine/dist/leaflet-routing-machine.css"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
    :root {
        --primary-navy: #0d183f;
        --accent-blue: #4ba3ff;
        --accent-red: #ff4b4b;
        --accent-green: #2ecc71;
        --glass: rgba(13, 24, 63, 0.85);
    }

    body {
        margin: 0;
        display: flex;
        height: 100vh;
        font-family: 'Poppins', sans-serif;
        background: var(--primary-navy);
        color: white;
        overflow: hidden;
    }

    /* --- Sidebar (Desktop) --- */
    .sidebar { 
        background-color: var(--primary-navy);
        width: 320px;
        display: flex; 
        flex-direction: column; 
        padding-top: 60px;
        z-index: 2001;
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

    .profile-name { font-weight: 600; font-size: 32px; margin: 15px 0 40px 30px; letter-spacing: -0.5px; }

    .nav-link {
        padding: 18px 30px;
        text-decoration: none;
        color: rgba(255,255,255,0.5);
        font-size: 16px;
        transition: 0.3s;
        border-left: 5px solid transparent;
        display: block;
    }

    .nav-link:hover, .nav-link.active {
        color: white;
        background: rgba(255,255,255,0.05);
        border-left: 5px solid var(--accent-blue);
    }

    .logout-link { color: var(--accent-red); font-weight: 600; }

    /* --- Map & Wrapper --- */
    .map-wrapper { flex: 1; position: relative; display: flex; flex-direction: column; overflow: hidden; }
    #map { height: 100%; width: 100%; z-index: 1; }

    /* --- Collapsible Info Header --- */
    .info-collapsible {
        position: absolute;
        top: -260px; 
        left: 50%;
        transform: translateX(-50%);
        width: 92%;
        max-width: 500px;
        background: var(--glass);
        backdrop-filter: blur(15px);
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 0 0 20px 20px;
        z-index: 1500;
        transition: top 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        padding: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.5);
    }

    .info-collapsible.active { top: 0; }

    .toggle-info-btn {
        position: absolute;
        bottom: -35px;
        left: 50%;
        transform: translateX(-50%);
        background: var(--glass);
        border: 1px solid rgba(255,255,255,0.1);
        border-top: none;
        color: white;
        width: 60px;
        height: 35px;
        border-radius: 0 0 15px 15px;
        cursor: pointer;
        display: flex;
        justify-content: center;
        align-items: center;
        font-size: 18px;
    }

    /* --- Controls Overlay --- */
    .controls-overlay {
        position: absolute;
        top: 20px;
        left: 50%;
        transform: translateX(-50%);
        width: 92%;
        z-index: 1000;
        background: var(--glass);
        backdrop-filter: blur(10px);
        padding: 12px 20px;
        border-radius: 15px;
        border: 1px solid rgba(255,255,255,0.1);
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: transform 0.4s ease;
    }

    .info-collapsible.active ~ .controls-overlay { transform: translate(-50%, 280px); }

    .meta-item { background: rgba(0,0,0,0.3); padding: 5px 10px; border-radius: 6px; font-size: 11px; }
    
    select, button {
        padding: 8px 14px;
        border-radius: 8px;
        border: 1px solid rgba(255,255,255,0.1);
        font-family: inherit;
        font-size: 13px;
        cursor: pointer;
    }

    select { background: rgba(0,0,0,0.3); color: white; outline: none; max-width: 120px; }
    .btn-start { background: var(--accent-green); color: white; border: none; }
    .btn-stop { background: var(--accent-red); color: white; border: none; }
    .btn-mode { background: rgba(255,255,255,0.1); color: white; border: none; }

    .leaflet-routing-container { display: none !important; }

    .step-item {
        padding: 10px 0;
        border-bottom: 1px solid rgba(255,255,255,0.05);
        display: block;
        color: rgba(255,255,255,0.8);
        font-size: 12px;
    }

    /* --- Mobile Fixes --- */
    @media (max-width: 900px) {
        body { flex-direction: column; }
        
        .sidebar { 
            position: fixed; 
            bottom: 0; 
            left: 0; 
            width: 100%; 
            height: 70px; /* Fixed height for bottom nav */
            flex-direction: row; 
            padding: 0; 
            border-top: 1px solid rgba(255,255,255,0.1); 
            border-right: none;
            background: var(--primary-navy);
            justify-content: space-around;
            align-items: center;
        }

        .driver-badge, .profile-name { display: none; }

        .nav-link { 
            flex: 1; 
            text-align: center; 
            padding: 10px 0; 
            font-size: 12px; 
            border-left: none; 
            border-top: 3px solid transparent;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
        }

        .nav-link.active { border-top: 3px solid var(--accent-blue); background: transparent; }
        
        /* Add icons to mobile nav via pseudo-elements if desired, or just keep text */
        .nav-link::before {
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
            font-size: 18px;
            margin-bottom: 2px;
        }
        .nav-link[href="driver.php"]::before { content: "\f15c"; }
        .nav-link[href="info.php"]::before { content: "\f05a"; }
        .nav-link[href="#"]::before { content: "\f3c5"; }
        .nav-link.logout-link::before { content: "\f2f5"; }

        .map-wrapper { height: calc(100vh - 70px); } /* Leave room for bottom nav */
        
        .controls-overlay { 
            top: 10px; 
            width: 95%; 
            padding: 8px 12px; 
        }

        .info-collapsible { width: 95%; top: -280px; }

        /* Push Leaflet controls up so they don't hide behind the navbar */
        .leaflet-bottom.leaflet-right { bottom: 85px !important; right: 10px !important; }
    }
</style>
</head>

<body>

<aside class="sidebar">
    <div class="driver-badge">ACTIVE DRIVER</div>
    <div class="profile-name"><?= htmlspecialchars($driverName) ?></div>
    <nav style="display: contents;">
        <a href="driver.php" class="nav-link">Reports</a>
        <a href="info.php" class="nav-link">Info</a>
        <a href="#" class="nav-link active">Tracking</a>
        <a href="logout.php" class="nav-link logout-link">Logout</a>
    </nav>
</aside>

<div class="map-wrapper">
    <div class="info-collapsible" id="infoCollapsible">
        <div id="weather" style="font-weight: 700; color: var(--accent-blue); margin-bottom: 12px; font-size: 13px;">
            <i class="fas fa-cloud-sun"></i> Loading weather...
        </div>
        <div id="routing-info" style="max-height: 200px; overflow-y: auto; padding-right: 5px;">
            <strong id="destinationLabel" style="font-size: 14px; color: #fff; display: block;">No route selected</strong>
            <div id="directionDetails" style="margin-top: 8px;">
                <span style="font-size: 12px; opacity: 0.6;">Select a route to start navigation.</span>
            </div>
        </div>
        <button class="toggle-info-btn" id="toggleInfo">
            <i class="fas fa-chevron-down" id="infoIcon"></i>
        </button>
    </div>

    <div class="controls-overlay">
        <span class="meta-item"><i class="fas fa-bus"></i> <?= htmlspecialchars($plateNumber) ?></span>
        <div style="display: flex; gap: 5px;">
            <select id="routeSelect">
                <option value="">Route</option>
                <option value="Palapala">Palapala</option>
                <option value="Imus">Imus</option>
                <option value="Walter">Walter</option>
                <option value="Kadiwa">Kadiwa</option>
                <option value="Bayan">Bayan</option>
                <option value="Parklane">Parklane</option>
                <option value="GMA">GMA</option>
                <option value="Paliparan">Paliparan</option>
                <option value="Silang Church">Silang Church</option>
                <option value="Silang Premiere">Silang Premiere</option>
                <option value="Langkaan">Langkaan</option>
                <option value="Monterey">Monterey</option>
                <option value="Sunnybrook">Sunnybrook</option>
                <option value="Malabon">Malabon</option>
                <option value="Tejero">Tejero</option>
                <option value="Amadeo">Amadeo</option>
                <option value="Javalera">Javalera</option>
                <option value="Tagaytay">Tagaytay</option>
                <option value="Trece">Trece</option>
                <option value="Hugo Perez">Hugo Perez</option>
                <option value="Indang">Indang</option>
                <option value="Naic">Naic</option>
                <option value="Cabuco">Cabuco</option>
                <option value="Paradahan">Paradahan</option>
                <option value="Manggahan">Manggahan</option>
                <option value="Biclatan">Biclatan</option>
            </select>
            <button class="btn-start" onclick="startTracking()"><i class="fas fa-play"></i></button>
            <button class="btn-stop" onclick="stopTracking()"><i class="fas fa-stop"></i></button>
            <button class="btn-mode" onclick="toggleMap()" id="modeButton"><i class="fas fa-sun"></i></button>
        </div>
    </div>

    <div id="map"></div>
</div>

<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet-routing-machine/dist/leaflet-routing-machine.js"></script>

<script>
const WEATHER_KEY="efb8b6f4d8ff6aca5deee38ee470811a";
const destinations={
    Palapala:[14.602,120.986], Imus:[14.6025,120.982], Walter:[14.601,120.989],
    Kadiwa:[14.601,120.980], Bayan:[14.597,120.986], Parklane:[14.603,120.985],
    GMA:[14.604,120.987], Paliparan:[14.605,120.984], "Silang Church":[14.606,120.988],
    "Silang Premiere":[14.607,120.983], Langkaan:[14.608,120.981], Monterey:[14.609,120.986],
    Sunnybrook:[14.610,120.982], Malabon:[14.611,120.987], Tejero:[14.612,120.984],
    Amadeo:[14.613,120.985], Javalera:[14.614,120.986], Tagaytay:[14.615,120.987],
    Trece:[14.616,120.982], "Hugo Perez":[14.617,120.984], Indang:[14.618,120.985],
    Naic:[14.619,120.986], Cabuco:[14.620,120.987], Paradahan:[14.621,120.988],
    Manggahan:[14.622,120.984], Biclatan:[14.623,120.985]
};

const map=L.map('map', {zoomControl: false, tap: false}).setView([14.602,120.986],15);
L.control.zoom({ position: 'bottomright' }).addTo(map);

const lightLayer=L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png',{maxZoom:19}).addTo(map);
const darkLayer=L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png',{maxZoom:19});

let currentLayer=lightLayer;
let marker=null;
let routingControl=null;
let watchId=null;

const driverIcon=L.icon({ iconUrl:'https://cdn-icons-png.flaticon.com/512/147/147133.png', iconSize:[40,40], iconAnchor:[20,40] });
const destinationIcon=L.icon({ iconUrl:'https://cdn-icons-png.flaticon.com/512/684/684908.png', iconSize:[35,35], iconAnchor:[17,35] });

function toggleMap(){
    map.removeLayer(currentLayer);
    if(currentLayer===lightLayer){
        currentLayer=darkLayer;
        document.querySelector("#modeButton i").className="fas fa-moon";
    }else{
        currentLayer=lightLayer;
        document.querySelector("#modeButton i").className="fas fa-sun";
    }
    currentLayer.addTo(map);
}

function startTracking(){
    const routeName=document.getElementById('routeSelect').value;
    if(!routeName){ alert("Select route first!"); return; }
    const destination=destinations[routeName];
    document.getElementById("destinationLabel").innerText = "Destination: " + routeName;

    watchId=navigator.geolocation.watchPosition(position=>{
        const lat=position.coords.latitude;
        const lon=position.coords.longitude;

        if(!marker){
            marker=L.marker([lat,lon],{icon:driverIcon}).addTo(map);
            map.setView([lat,lon],16);
        }else{ marker.setLatLng([lat,lon]); }

        if(routingControl) map.removeControl(routingControl);

        routingControl=L.Routing.control({
            waypoints:[L.latLng(lat,lon), L.latLng(destination[0],destination[1])],
            lineOptions:{styles:[{color:'#4ba3ff',weight:6,opacity:0.8}]},
            addWaypoints: false,
            draggableWaypoints: false,
            createMarker:(i,wp)=>{ return L.marker(wp.latLng,{icon:i===0?driverIcon:destinationIcon}); }
        }).on('routesfound', function(e) {
            const routes = e.routes;
            const summary = routes[0].summary;
            const instructions = routes[0].instructions.map(i => `<span class="step-item">${i.text}</span>`).join("");
            
            document.getElementById("directionDetails").innerHTML = 
                `<div style="font-weight:700; color:white; margin-bottom:8px; font-size:14px;">${(summary.totalDistance / 1000).toFixed(1)} km • ${Math.round(summary.totalTime / 60)} min</div>${instructions}`;
        }).addTo(map);

        fetch("update_driver.php",{
            method:"POST",
            headers:{"Content-Type":"application/json"},
            body:JSON.stringify({ lat:lat, lon:lon, destination:routeName })
        });
        fetchWeather(lat,lon);
    }, null, { enableHighAccuracy: true });
}

function stopTracking(){
    if(watchId){ navigator.geolocation.clearWatch(watchId); watchId=null; }
    if(marker){ map.removeLayer(marker); marker=null; }
    if(routingControl) map.removeControl(routingControl);
    document.getElementById("destinationLabel").innerText="No route selected";
    document.getElementById("directionDetails").innerHTML="<span style='font-size:12px; opacity:0.6;'>Select a route to start navigation.</span>";
    fetch("remove_driver.php",{method:"POST"});
}

async function fetchWeather(lat,lon){
    try{
        const res=await fetch(`https://api.openweathermap.org/data/2.5/weather?lat=${lat}&lon=${lon}&appid=${WEATHER_KEY}&units=metric`);
        const data=await res.json();
        document.getElementById("weather").innerHTML=`<i class="fas fa-cloud-sun"></i> ${data.weather[0].description} • ${Math.round(data.main.temp)}°C`;
    } catch { document.getElementById("weather").innerHTML="Weather unavailable"; }
}

const infoHeader = document.getElementById("infoCollapsible");
document.getElementById("toggleInfo").onclick = () => {
    infoHeader.classList.toggle("active");
    document.getElementById("infoIcon").className = infoHeader.classList.contains("active") ? "fas fa-chevron-up" : "fas fa-chevron-down";
};
</script>

</body>
</html>