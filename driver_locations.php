<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin - Live Fleet Dashboard</title>

<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<style>

@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap');

:root{
--primary-navy:#0d183f;
--accent-blue:#4ba3ff;
--accent-red:#ff4b4b;
--glass:rgba(255,255,255,0.08);
--border:rgba(255,255,255,0.1);
--text:white;
}

body{
font-family:'Poppins',sans-serif;
background:linear-gradient(rgba(13,24,63,0.92),rgba(13,24,63,0.92)), url('bus-bg.jpg') no-repeat center center fixed;
background-size:cover;
color:var(--text);
margin:20px;
transition:.3s;
}

/* HEADER */

.header-bar{
display:flex;
justify-content:space-between;
align-items:center;
margin-bottom:20px;
flex-wrap:wrap;
gap:10px;
}

.header-bar h2{
font-size:32px;
font-weight:600;
letter-spacing:-1px;
margin:0;
}

/* BACK BUTTON STYLING */
.back-btn{
background: var(--accent-blue);
color: white;
border: none;
padding: 8px 14px;
border-radius: 10px;
cursor: pointer;
font-weight: 500;
display: flex;
align-items: center;
gap: 6px;
transition: 0.3s;
}

.back-btn:hover{
background: #3a8ee6;
}

/* CONTROLS */

.controls{
display:flex;
gap:15px;
align-items:center;
flex-wrap:wrap;
}

/* MAP */

#map{
height:50vh;
width:100%;
border-radius:16px;
background:var(--glass);
backdrop-filter:blur(15px);
border:1px solid var(--border);
transition:height .4s;
}

.map-full{
height:85vh!important;
}

/* SEARCH */

.search-wrapper{
position:relative;
}

.search-box{
padding:9px 38px 9px 14px;
border-radius:10px;
border:1px solid var(--border);
background:rgba(255,255,255,0.05);
color:white;
outline:none;
font-family:Poppins;
}

.search-box::placeholder{
color:rgba(255,255,255,0.5);
}

.clear-btn{
position:absolute;
right:10px;
top:7px;
border:none;
background:none;
cursor:pointer;
display:none;
color:white;
}

/* WEATHER BOX */

.weather-box{
display:flex;
flex-direction:column;
align-items:center;
background:var(--glass);
padding:8px 14px;
border-radius:12px;
border:1px solid var(--border);
font-weight:500;
backdrop-filter:blur(10px);
}

.weather-info{
display:flex;
align-items:center;
gap:5px;
}

.destination-box{
margin-top:4px;
padding:3px 8px;
border-radius:10px;
background:rgba(255,255,255,0.1);
font-size:12px;
white-space:nowrap;
}

/* DARK MODE BUTTON */

.theme-btn{
background:none;
border:none;
font-size:18px;
cursor:pointer;
color:white;
}

/* TOGGLE BUTTON */

.toggle-btn{
position:fixed;
bottom:25px;
right:25px;
border:none;
padding:10px 18px;
border-radius:10px;
cursor:pointer;
background:var(--accent-blue);
color:white;
font-family:Poppins;
font-weight:500;
display:flex;
align-items:center;
gap:6px;
box-shadow:0 8px 20px rgba(0,0,0,0.4);
z-index:999;
}
/* TABLE */

#tableContainer{
margin-top:15px;
}

.hidden{
display:none;
}

table{
width:100%;
border-collapse:collapse;
background:var(--glass);
backdrop-filter:blur(15px);
border-radius:14px;
overflow:hidden;
border:1px solid var(--border);
}

th{
background:rgba(75,163,255,0.2);
color:var(--accent-blue);
text-transform:uppercase;
font-size:12px;
letter-spacing:1px;
}

th,td{
padding:12px;
border-bottom:1px solid rgba(255,255,255,0.05);
text-align:center;
}

tr:hover{
background:rgba(255,255,255,0.05);
}

/* DRIVER NOT MOVING */

.not-moving{
background:rgba(255,0,0,.15);
color:#ff6b6b;
font-weight:500;
}

@keyframes pulse{
0%{opacity:.5}
50%{opacity:1}
100%{opacity:.5}
}

.not-moving-badge{
background:var(--accent-red);
color:white;
padding:2px 6px;
border-radius:4px;
font-size:10px;
animation:pulse 1.5s infinite;
}

/* LEAFLET DARK MODE */

body.dark-mode .leaflet-tile{
filter:brightness(.6) invert(1) contrast(3) saturate(.3);
}

/* MOBILE */

@media(max-width:900px){

.header-bar{
flex-direction:column;
align-items:flex-start;
}

.controls{
width:100%;
justify-content:space-between;
}

#map{
height:45vh;
}

table, thead, tbody, th, td, tr{
display:block;
}

thead tr{
position:absolute;
top:-9999px;
}

tr{
margin-bottom:15px;
background:rgba(255,255,255,0.04);
border-radius:10px;
padding:10px;
}

td{
border:none;
position:relative;
padding-left:45% !important;
text-align:right;
}

td:before{
content:attr(data-label);
position:absolute;
left:15px;
font-weight:600;
color:rgba(255,255,255,0.5);
text-transform:uppercase;
font-size:10px;
}

}
</style>
</head>
<body>

<div class="header-bar">
    <!-- BACK BUTTON -->
    <button class="back-btn" onclick="window.location.href='admin.php'">
        <i class="fas fa-arrow-left"></i> Back
    </button>

    <h2>Live Drivers Dashboard</h2>
    
    <div class="controls">
        <div id="weather" class="weather-box">
            <div class="weather-info"><span id="w-icon"></span><span id="w-info">Loading Weather...</span></div>
            <div id="destinations" class="destination-box">Loading destinations...</div>
        </div>
        <div class="search-wrapper">
            <input type="text" id="driverSearch" class="search-box" placeholder="Search plate or name..." onkeyup="fetchDrivers()">
            <button id="clearSearch" class="clear-btn" onclick="clearSearch()"><i class="fas fa-times-circle"></i></button>
        </div>
        <button class="theme-btn" onclick="toggleDarkMode()"><i id="modeIcon" class="fas fa-moon"></i></button>
    </div>
</div>

<div id="map"></div>

<button class="toggle-btn" onclick="toggleTable()"><i id="toggleIcon" class="fas fa-eye-slash"></i><span id="toggleText">Hide Table</span></button>

<div id="tableContainer">
<table>
<thead>
<tr><th>Driver</th><th>Plate</th><th>Latitude</th><th>Longitude</th><th>Status</th><th>Destination</th></tr>
</thead>
<tbody id="driverTable"></tbody>
</table>
</div>

<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/leaflet-rotatedmarker@0.2.0/leaflet.rotatedMarker.js"></script>

<script>
// ===== CONFIG =====
const API_KEY = "efb8b6f4d8ff6aca5deee38ee470811a";

// DESTINATIONS
const destinations = {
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

// MAP SETUP
const normal = L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png',{attribution:'©OpenStreetMap ©CARTO',subdomains:'abcd',maxZoom:20});
const satellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',{maxZoom:19,attribution:'Tiles © Esri'});
const map = L.map('map',{center:[14.5995,120.9842], zoom:15, layers:[normal]});
L.control.layers({"Carto Light":normal,"Satellite":satellite}).addTo(map);

const carIcon = L.icon({iconUrl:"https://cdn-icons-png.flaticon.com/512/744/744465.png", iconSize:[35,35], iconAnchor:[17,17]});
const markers = {};
const prevCoords = {};
const weatherCache = {};

function getRotationAngle(prev,current){
    const dy=current.lat-prev.lat; 
    const dx=current.lng-prev.lng; 
    let angle=Math.atan2(dy,dx)*(180/Math.PI)+90; 
    return angle;
}

function toggleDarkMode(){
    document.body.classList.toggle("dark-mode");
    const icon=document.getElementById("modeIcon");
    icon.classList.toggle("fa-moon");
    icon.classList.toggle("fa-sun");
}

function clearSearch(){
    document.getElementById("driverSearch").value="";
    fetchDrivers();
}

function toggleTable(){
    const container=document.getElementById("tableContainer");
    const mapEl=document.getElementById("map");
    const icon=document.getElementById("toggleIcon");
    const text=document.getElementById("toggleText");
    container.classList.toggle("hidden");
    mapEl.classList.toggle("map-full");
    let hidden=container.classList.contains("hidden");
    icon.className=hidden?"fas fa-eye":"fas fa-eye-slash";
    text.innerText=hidden?"Show Table":"Hide Table";
    setTimeout(()=>map.invalidateSize(),400);
}

async function fetchDriverWeather(lat, lon){
    const key = `${lat},${lon}`;
    if(weatherCache[key]) return weatherCache[key]; 
    try{
        const res = await fetch(`https://api.openweathermap.org/data/2.5/weather?lat=${lat}&lon=${lon}&appid=${API_KEY}&units=metric`);
        const data = await res.json();
        const w = `${Math.round(data.main.temp)}°C - ${data.weather[0].main}`;
        weatherCache[key] = w;
        return w;
    }catch{
        return "Weather N/A";
    }
}

async function fetchDrivers(){
    try{
        const res = await fetch("get_drivers.php"); 
        const data = await res.json();
        const tbody = document.getElementById("driverTable");
        const query = document.getElementById("driverSearch").value.toLowerCase();
        document.getElementById("clearSearch").style.display = query?"block":"none";
        tbody.innerHTML="";
        let destinationSummary = "";

        for(const driver of data){
            const lat=parseFloat(driver.latitude); 
            const lon=parseFloat(driver.longitude); 
            const plate=driver.plate_number;
            const newLatLng=L.latLng(lat,lon);
            const driverDest = driver.destination || "N/A";
            destinationSummary += `${driver.driver_name}: ${driverDest} | `;
            let isNotMoving = false;
            if(prevCoords[plate]){
                const dist=Math.sqrt(Math.pow(lat-prevCoords[plate].lat,2)+Math.pow(lon-prevCoords[plate].lon,2));
                if(dist < 0.00002) isNotMoving = true; 
            }

            if(markers[plate]){
                if(prevCoords[plate]){
                    const prev=L.latLng(prevCoords[plate].lat,prevCoords[plate].lon);
                    markers[plate].setRotationAngle(getRotationAngle(prev,newLatLng));
                }
                markers[plate].setLatLng(newLatLng);
                markers[plate].setOpacity(isNotMoving ? 0.6 : 1);
            }else{
                markers[plate] = L.marker(newLatLng,{icon:carIcon, rotationAngle:0}).addTo(map);
            }

            prevCoords[plate] = {lat,lon};
            const driverWeather = await fetchDriverWeather(lat, lon);
            markers[plate].bindPopup(`${driver.driver_name} | ${plate} <br> ${driverWeather} <br> Destination: ${driverDest}`);

            if(driver.driver_name.toLowerCase().includes(query) || driver.plate_number.toLowerCase().includes(query) || query===""){
                const tr=document.createElement("tr");
                if(isNotMoving) tr.className="not-moving";
                tr.innerHTML=`<td>${driver.driver_name}</td><td>${plate}</td><td>${lat.toFixed(5)}</td><td>${lon.toFixed(5)}</td><td>${driver.last_update}${isNotMoving?'<br><span class="not-moving-badge">⛔ NOT MOVING</span>':''}</td><td>${driverDest}</td>`;
                tbody.appendChild(tr);
                tr.querySelector('td').addEventListener('click',()=>{ map.setView([lat,lon],17); markers[plate].openPopup(); });
            }
        }

        document.getElementById("destinations").innerText = destinationSummary ? destinationSummary.slice(0,-3) : "No destinations";
    }catch(e){console.error(e);}
}

async function updateWeather(){
    try{
        const res = await fetch(`https://api.openweathermap.org/data/2.5/weather?lat=14.5995&lon=120.9842&appid=${API_KEY}&units=metric`);
        const data = await res.json();
        document.getElementById("w-icon").innerHTML=`<img src="https://openweathermap.org/img/wn/${data.weather[0].icon}.png">`;
        document.getElementById("w-info").innerText=`${Math.round(data.main.temp)}°C - ${data.weather[0].main}`;
    }catch{
        document.getElementById("w-info").innerText="Weather N/A";
    }
}

// AUTO REFRESH
setInterval(fetchDrivers,3000);
setInterval(updateWeather,600000);
fetchDrivers();
updateWeather();
</script>

</body>
</html>