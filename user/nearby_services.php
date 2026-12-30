<?php

require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_name = $_SESSION["user_name"] ?? "User";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Nearby Emergency Services | Aapatma Saath</title>

<link
    rel="stylesheet"
    href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f1f5f9;
    color: #1e293b;
}

.sidebar {
    position: fixed;
    width: 240px;
    height: 100vh;
    background: #101827;
    padding: 25px 18px;
    color: white;
}

.logo {
    font-size: 22px;
    font-weight: bold;
    color: #ef4444;
    margin-bottom: 35px;
}

.logo span {
    color: white;
}

.sidebar a {
    display: block;
    padding: 13px;
    margin-bottom: 7px;
    color: #cbd5e1;
    text-decoration: none;
    border-radius: 7px;
    font-size: 14px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #dc2626;
    color: white;
}

.main {
    margin-left: 240px;
    padding: 30px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    gap: 15px;
}

.header p {
    color: #64748b;
    margin-top: 7px;
    font-size: 14px;
}

.card {
    background: white;
    padding: 24px;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    margin-bottom: 22px;
}

.card h3 {
    margin-bottom: 15px;
}

.info {
    background: #eff6ff;
    color: #1e40af;
    padding: 14px;
    border-radius: 8px;
    font-size: 13px;
    line-height: 1.6;
    margin-bottom: 18px;
}

.controls {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

button {
    padding: 12px 18px;
    border: none;
    border-radius: 7px;
    background: #dc2626;
    color: white;
    cursor: pointer;
    font-weight: bold;
}

button:hover {
    opacity: 0.9;
}

button.secondary {
    background: #334155;
}

select {
    padding: 11px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    min-width: 180px;
}

#map {
    height: 480px;
    width: 100%;
    border-radius: 10px;
    z-index: 1;
}

#message {
    margin-top: 15px;
    color: #475569;
    font-size: 14px;
    line-height: 1.6;
}

.services-list {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

.service-card {
    border: 1px solid #e2e8f0;
    padding: 17px;
    border-radius: 9px;
}

.service-card h4 {
    margin-bottom: 9px;
}

.service-card p {
    color: #64748b;
    font-size: 13px;
    line-height: 1.6;
    margin-bottom: 8px;
}

.service-card a {
    color: #2563eb;
    text-decoration: none;
    font-size: 13px;
    font-weight: bold;
}

.empty {
    color: #64748b;
    padding: 15px;
}

@media(max-width: 750px) {

    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
    }

    .main {
        margin-left: 0;
        padding: 18px;
    }

    .header {
        flex-direction: column;
        align-items: flex-start;
    }

    .services-list {
        grid-template-columns: 1fr;
    }

    #map {
        height: 380px;
    }

}

</style>

</head>

<body>

<aside class="sidebar">

    <div class="logo">
        Aapatma <span>Saath</span>
    </div>

    <a href="dashboard.php">Dashboard</a>

    <a href="report.php">Submit Emergency Report</a>

    <a href="my_reports.php">My Reports</a>

    <a href="nearby_services.php" class="active">
        Nearby Emergency Services
    </a>

    <a href="notifications.php">Notifications</a>

    <a href="profile.php">My Profile</a>

    <a href="change_password.php">Change Password</a>

    <a href="../auth/logout.php">Logout</a>

</aside>

<main class="main">

    <div class="header">

        <div>
            <h2>Nearby Emergency Services</h2>

            <p>
                Find hospitals, police stations, fire stations
                and other emergency services near your location.
            </p>
        </div>

        <strong>Welcome, <?= e($user_name) ?></strong>

    </div>

    <section class="card">

        <h3>Find Emergency Services</h3>

        <div class="info">

            Allow location permission to find emergency services
            near your current location.

            Your browser provides your GPS coordinates to this page.
            Your location is not automatically saved to your account.

        </div>

        <div class="controls">

            <button onclick="getUserLocation()">
                📍 Use My Current Location
            </button>

            <select id="serviceType">

                <option value="all">All Services</option>

                <option value="hospital">Hospitals</option>

                <option value="clinic">Clinics</option>

                <option value="police">Police Stations</option>

                <option value="fire_station">Fire Stations</option>

                <option value="ambulance">Ambulance Services</option>

            </select>

            <button class="secondary" onclick="searchServices()">
                Search Nearby
            </button>

            <button class="secondary" onclick="clearServices()">
                Clear Results
            </button>

        </div>

        <div id="message">
            Click "Use My Current Location" to begin.
        </div>

    </section>

    <section class="card">

        <h3>Emergency Services Map</h3>

        <div id="map"></div>

    </section>

    <section class="card">

        <h3>Nearby Services List</h3>

        <div id="servicesList" class="services-list">

            <p class="empty">
                Nearby emergency services will appear here.
            </p>

        </div>

    </section>

</main>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>

let userLatitude = null;
let userLongitude = null;

let userMarker = null;
let serviceMarkers = [];

let services = [];

const map = L.map("map").setView(
    [28.3949, 84.1240],
    7
);

L.tileLayer(
    "https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",
    {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19
    }
).addTo(map);

const icons = {
    hospital: "🏥",
    clinic: "🩺",
    police: "🚔",
    fire_station: "🚒",
    ambulance: "🚑"
};

function showMessage(message) {

    document.getElementById("message").textContent = message;

}

function getUserLocation() {

    if (!navigator.geolocation) {

        showMessage("Your browser does not support GPS location.");

        return;

    }

    showMessage("Detecting your current location...");

    navigator.geolocation.getCurrentPosition(

        function(position) {

            userLatitude = position.coords.latitude;
            userLongitude = position.coords.longitude;

            map.setView(
                [userLatitude, userLongitude],
                14
            );

            if (userMarker) {
                map.removeLayer(userMarker);
            }

            userMarker = L.marker([
                userLatitude,
                userLongitude
            ]).addTo(map);

            userMarker.bindPopup(
                "<b>Your Current Location</b>"
            );

            showMessage(
                "Your location was detected successfully. " +
                "Click Search Nearby to find emergency services."
            );

        },

        function(error) {

            let message = "Unable to detect your location.";

            if (error.code === 1) {
                message = "Location permission was denied.";
            }

            if (error.code === 2) {
                message = "Your location is currently unavailable.";
            }

            if (error.code === 3) {
                message = "Location request timed out.";
            }

            showMessage(message);

        },

        {
            enableHighAccuracy: true,
            timeout: 15000,
            maximumAge: 60000
        }

    );

}

function clearServices() {

    serviceMarkers.forEach(marker => {
        map.removeLayer(marker);
    });

    serviceMarkers = [];
    services = [];

    document.getElementById("servicesList").innerHTML =
        '<p class="empty">Nearby services cleared.</p>';

    showMessage("Nearby service results have been cleared.");

}

function searchServices() {

    if (
        userLatitude === null ||
        userLongitude === null
    ) {

        showMessage(
            "Please detect your current location first."
        );

        return;

    }

    clearServices();

    showMessage(
        "Searching for nearby emergency services..."
    );

    const selectedType =
        document.getElementById("serviceType").value;

    const radius = 5000;

    let query = "";

    if (selectedType === "all") {

        query = `
        [out:json][timeout:25];

        (
            node["amenity"~"^(hospital|clinic|police|fire_station)$"]
                (around:${radius},${userLatitude},${userLongitude});

            way["amenity"~"^(hospital|clinic|police|fire_station)$"]
                (around:${radius},${userLatitude},${userLongitude});

            relation["amenity"~"^(hospital|clinic|police|fire_station)$"]
                (around:${radius},${userLatitude},${userLongitude});

            node["emergency"="ambulance_station"]
                (around:${radius},${userLatitude},${userLongitude});

            way["emergency"="ambulance_station"]
                (around:${radius},${userLatitude},${userLongitude});
        );

        out center tags;
        `;

    } else if (selectedType === "ambulance") {

        query = `
        [out:json][timeout:25];

        (
            node["emergency"="ambulance_station"]
                (around:${radius},${userLatitude},${userLongitude});

            way["emergency"="ambulance_station"]
                (around:${radius},${userLatitude},${userLongitude});
        );

        out center tags;
        `;

    } else {

        query = `
        [out:json][timeout:25];

        (
            node["amenity"="${selectedType}"]
                (around:${radius},${userLatitude},${userLongitude});

            way["amenity"="${selectedType}"]
                (around:${radius},${userLatitude},${userLongitude});

            relation["amenity"="${selectedType}"]
                (around:${radius},${userLatitude},${userLongitude});
        );

        out center tags;
        `;

    }

    fetch(
        "https://overpass-api.de/api/interpreter",
        {
            method: "POST",

            headers: {
                "Content-Type":
                    "application/x-www-form-urlencoded"
            },

            body: "data=" + encodeURIComponent(query)

        }
    )

    .then(response => {

        if (!response.ok) {
            throw new Error("Map service is temporarily unavailable.");
        }

        return response.json();

    })

    .then(data => {

        services = data.elements || [];

        displayServices();

    })

    .catch(error => {

        showMessage(
            error.message +
            " Please try again later or check your internet connection."
        );

    });

}

function displayServices() {

    const list = document.getElementById("servicesList");

    list.innerHTML = "";

    if (services.length === 0) {

        list.innerHTML =
            '<p class="empty">No emergency services found within 5 km. Try another area or service category.</p>';

        showMessage(
            "No nearby services were found in the OpenStreetMap data."
        );

        return;

    }

    const bounds = [];

    let displayed = 0;

    services.forEach(service => {

        const tags = service.tags || {};

        const latitude = service.lat ?? service.center?.lat;
        const longitude = service.lon ?? service.center?.lon;

        if (
            latitude === undefined ||
            longitude === undefined
        ) {
            return;
        }

        const type =
            tags.amenity ||
            (tags.emergency === "ambulance_station"
                ? "ambulance"
                : "Emergency Service");

        const name = tags.name || "Unnamed Emergency Service";

        const phone =
            tags.phone ||
            tags["contact:phone"] ||
            "Not available";

        const address = [
            tags["addr:street"],
            tags["addr:city"]
        ].filter(Boolean).join(", ") || "Address unavailable";

        const icon = icons[type] || "🚨";

        const marker = L.marker([
            latitude,
            longitude
        ]).addTo(map);

        marker.bindPopup(`
            <b>${escapeHTML(name)}</b><br>
            ${escapeHTML(type)}<br>
            ${escapeHTML(address)}<br>
            Phone: ${escapeHTML(phone)}
        `);

        serviceMarkers.push(marker);

        bounds.push([
            latitude,
            longitude
        ]);

        const card = document.createElement("div");

        card.className = "service-card";

        const title = document.createElement("h4");
        title.textContent = icon + " " + name;

        const typeText = document.createElement("p");
        typeText.textContent = "Type: " + type;

        const addressText = document.createElement("p");
        addressText.textContent = "Address: " + address;

        const phoneText = document.createElement("p");
        phoneText.textContent = "Phone: " + phone;

        const mapLink = document.createElement("a");

        mapLink.href =
            "https://www.openstreetmap.org/?mlat=" +
            encodeURIComponent(latitude) +
            "&mlon=" +
            encodeURIComponent(longitude);

        mapLink.target = "_blank";
        mapLink.rel = "noopener noreferrer";
        mapLink.textContent = "View on OpenStreetMap →";

        card.appendChild(title);
        card.appendChild(typeText);
        card.appendChild(addressText);
        card.appendChild(phoneText);
        card.appendChild(mapLink);

        list.appendChild(card);

        displayed++;

    });

    if (bounds.length > 0) {

        bounds.push([
            userLatitude,
            userLongitude
        ]);

        map.fitBounds(bounds, {
            padding: [35, 35]
        });

    }

    showMessage(
        displayed +
        " nearby emergency services found within 5 km."
    );

}

function escapeHTML(value) {

    return String(value).replace(/[&<>"']/g, function(char) {

        return {
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#039;"
        }[char];

    });

}

</script>

</body>
</html>