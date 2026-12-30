<?php
require_once __DIR__ . "/../config/session.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Live Emergency Map | Aapatma Saath</title>

    <link rel="stylesheet"
          href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 20px;
            font-family: Arial, sans-serif;
            background: #f4f7f9;
            color: #263238;
        }

        .container {
            max-width: 1400px;
            margin: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }

        h1 {
            margin: 0 0 8px;
            color: #183b56;
        }

        .subtitle {
            color: #607d8b;
            margin: 0;
        }

        .back-button {
            background: #183b56;
            color: white;
            padding: 11px 18px;
            border-radius: 6px;
            text-decoration: none;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .stat-card h3 {
            margin: 0 0 10px;
            color: #607d8b;
            font-size: 14px;
        }

        .number {
            font-size: 28px;
            font-weight: bold;
            color: #183b56;
        }

        .filters {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
            background: white;
            padding: 16px;
            border-radius: 10px;
            margin-bottom: 15px;
        }

        select {
            padding: 10px;
            border: 1px solid #ccd6dd;
            border-radius: 6px;
            min-width: 170px;
            background: white;
        }

        .refresh-info {
            margin-left: auto;
            font-size: 13px;
            color: #607d8b;
        }

        #map {
            width: 100%;
            height: 600px;
            border-radius: 12px;
            border: 1px solid #dce3e8;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
            z-index: 1;
        }

        .service-panel {
            background: white;
            padding: 18px;
            border-radius: 10px;
            margin-bottom: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .service-panel h2 {
            margin: 0 0 8px;
            color: #183b56;
            font-size: 19px;
        }

        .service-panel p {
            color: #607d8b;
            font-size: 13px;
            line-height: 1.5;
        }

        .service-button {
            padding: 12px 18px;
            border: none;
            border-radius: 6px;
            background: #087f5b;
            color: white;
            cursor: pointer;
            font-weight: bold;
        }

        .service-button:hover {
            background: #066b4c;
        }

        .service-button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .clear-button {
            background: #607d8b;
            margin-left: 8px;
        }

        #serviceStatus {
            margin-top: 12px;
            font-size: 13px;
            color: #607d8b;
        }

        .legend {
            display: flex;
            flex-wrap: wrap;
            gap: 18px;
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 7px;
            font-size: 13px;
        }

        .legend-color {
            width: 13px;
            height: 13px;
            border-radius: 50%;
        }

        .map-note {
            margin-top: 15px;
            color: #607d8b;
            font-size: 13px;
        }

        @media (max-width: 700px) {
            body {
                padding: 12px;
            }

            .stats {
                grid-template-columns: 1fr;
            }

            #map {
                height: 450px;
            }

            .refresh-info {
                width: 100%;
                margin-left: 0;
            }

            select {
                width: 100%;
            }

            .service-button {
                width: 100%;
                margin: 5px 0;
            }

            .clear-button {
                margin-left: 0;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <div>
            <h1>📍 Live Emergency Map</h1>
            <p class="subtitle">
                Monitor emergency reports and nearby emergency services.
            </p>
        </div>

        <a href="dashboard.php" class="back-button">
            ← Admin Dashboard
        </a>
    </div>

    <div class="stats">

        <div class="stat-card">
            <h3>Total GPS-Mapped Reports</h3>
            <div class="number" id="mappedCount">0</div>
        </div>

        <div class="stat-card">
            <h3>Reports Without GPS</h3>
            <div class="number" id="unmappedCount">—</div>
        </div>

        <div class="stat-card">
            <h3>Map Refresh Interval</h3>
            <div class="number">30 Seconds</div>
        </div>

    </div>

    <div class="filters">

        <select id="typeFilter">
            <option value="">All Emergency Types</option>
            <option value="Accident">Accident</option>
            <option value="Fire">Fire</option>
            <option value="Snake Bite">Snake Bite</option>
            <option value="Other">Other</option>
        </select>

        <select id="statusFilter">
            <option value="">All Statuses</option>
            <option value="Pending">Pending</option>
            <option value="In Progress">In Progress</option>
            <option value="Resolved">Resolved</option>
        </select>

        <div class="refresh-info">
            <div id="lastUpdated">Waiting for first update...</div>
            <div id="refreshStatus">Connecting to database...</div>
        </div>

    </div>

    <!-- Nearby emergency services -->

    <div class="service-panel">

        <h2>🚑 Find Nearby Emergency Services</h2>

        <p>
            Search for hospitals, clinics, police stations,
            fire stations and ambulance stations within 5 km
            of the current map centre.
        </p>

        <button
            type="button"
            class="service-button"
            id="findServicesBtn"
            onclick="findNearbyServices()"
        >
            🔍 Find Nearby Emergency Services
        </button>

        <button
            type="button"
            class="service-button clear-button"
            onclick="clearServices()"
        >
            Clear Service Markers
        </button>

        <div id="serviceStatus">
            No nearby service search performed yet.
        </div>

    </div>

    <div id="map"></div>

    <div class="legend">

        <div class="legend-item">
            <span class="legend-color" style="background:#e53935"></span>
            Accident
        </div>

        <div class="legend-item">
            <span class="legend-color" style="background:#fb8c00"></span>
            Fire
        </div>

        <div class="legend-item">
            <span class="legend-color" style="background:#8e24aa"></span>
            Snake Bite
        </div>

        <div class="legend-item">
            <span class="legend-color" style="background:#1976d2"></span>
            Other
        </div>

        <div class="legend-item">
            <span class="legend-color" style="background:#16a085"></span>
            Hospital / Clinic
        </div>

        <div class="legend-item">
            <span class="legend-color" style="background:#34495e"></span>
            Police
        </div>

        <div class="legend-item">
            <span class="legend-color" style="background:#e67e22"></span>
            Fire Station
        </div>

        <div class="legend-item">
            <span class="legend-color" style="background:#8e44ad"></span>
            Ambulance Station
        </div>

    </div>

    <p class="map-note">
        Emergency reports refresh automatically every 30 seconds.
        Nearby services are retrieved from OpenStreetMap when requested.
        Service information may be incomplete or outdated.
    </p>

</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>

    // Initialize map
    const map = L.map("map").setView([28.3949, 84.1240], 7);

    L.tileLayer(
        "https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",
        {
            attribution: "&copy; OpenStreetMap contributors"
        }
    ).addTo(map);

    // Separate marker layers
    let markerLayer = L.layerGroup().addTo(map);
    let serviceLayer = L.layerGroup().addTo(map);

    let reports = [];
    let refreshing = false;

    const typeFilter = document.getElementById("typeFilter");
    const statusFilter = document.getElementById("statusFilter");

    const mappedCount = document.getElementById("mappedCount");
    const unmappedCount = document.getElementById("unmappedCount");

    const lastUpdated = document.getElementById("lastUpdated");
    const refreshStatus = document.getElementById("refreshStatus");

    // Emergency marker colours
    function getMarkerColor(type) {

        switch (type) {
            case "Accident":
                return "#e53935";

            case "Fire":
                return "#fb8c00";

            case "Snake Bite":
                return "#8e24aa";

            default:
                return "#1976d2";
        }
    }

    function createMarkerIcon(color) {

        return L.divIcon({
            className: "",
            html: `
                <div style="
                    width:18px;
                    height:18px;
                    background:${color};
                    border:3px solid white;
                    border-radius:50%;
                    box-shadow:0 1px 5px rgba(0,0,0,0.5);
                "></div>
            `,
            iconSize: [18, 18],
            iconAnchor: [9, 9]
        });

    }

    function escapeHTML(value) {

        const div = document.createElement("div");
        div.textContent = value ?? "";

        return div.innerHTML;
    }

    // Display emergency reports
    function displayReports() {

        markerLayer.clearLayers();

        const selectedType = typeFilter.value;
        const selectedStatus = statusFilter.value;

        const visibleReports = reports.filter(report => {

            return (
                (!selectedType ||
                    report.emergency_type === selectedType) &&
                (!selectedStatus ||
                    report.status === selectedStatus)
            );

        });

        const bounds = [];

        visibleReports.forEach(report => {

            const latitude = Number(report.latitude);
            const longitude = Number(report.longitude);

            if (
                !Number.isFinite(latitude) ||
                !Number.isFinite(longitude)
            ) {
                return;
            }

            const marker = L.marker(
                [latitude, longitude],
                {
                    icon: createMarkerIcon(
                        getMarkerColor(report.emergency_type)
                    )
                }
            );

            const popupContent = `
                <div style="min-width:210px">

                    <h3>${escapeHTML(report.report_id)}</h3>

                    <p><strong>Type:</strong>
                    ${escapeHTML(report.emergency_type)}</p>

                    <p><strong>Urgency:</strong>
                    ${escapeHTML(report.urgency)}</p>

                    <p><strong>Status:</strong>
                    ${escapeHTML(report.status)}</p>

                    <p><strong>Location:</strong>
                    ${escapeHTML(report.location)}</p>

                    <p><strong>Description:</strong>
                    ${escapeHTML(report.description)}</p>

                    <p><strong>Submitted:</strong>
                    ${escapeHTML(report.created_at)}</p>

                </div>
            `;

            marker.bindPopup(popupContent);
            marker.addTo(markerLayer);

            bounds.push([latitude, longitude]);

        });

        if (bounds.length > 0) {

            map.fitBounds(bounds, {
                padding: [40, 40],
                maxZoom: 13
            });

        } else {

            map.setView([28.3949, 84.1240], 7);

        }

    }

    // Automatically retrieve latest reports
    async function refreshReports() {

        if (refreshing) return;

        refreshing = true;

        refreshStatus.textContent = "Checking for new reports...";

        try {

            const response = await fetch(
                "fetch_map_reports.php",
                {
                    method: "GET",
                    cache: "no-store"
                }
            );

            if (!response.ok) {
                throw new Error("Unable to retrieve reports.");
            }

            const data = await response.json();

            if (!data.success) {
                throw new Error(data.message || "Map update failed.");
            }

            reports = Array.isArray(data.reports)
                ? data.reports
                : [];

            mappedCount.textContent =
                data.total_mapped ?? reports.length;

            unmappedCount.textContent =
                data.unmapped_reports ?? "—";

            displayReports();

            lastUpdated.textContent =
                "Last updated: " +
                new Date().toLocaleTimeString();

            refreshStatus.textContent =
                "✓ Map updated successfully";

        } catch (error) {

            console.error(error);

            refreshStatus.textContent = error.message;

        } finally {

            refreshing = false;

        }

    }

    // Nearby services search
    async function findNearbyServices() {

        const button = document.getElementById("findServicesBtn");
        const serviceStatus = document.getElementById("serviceStatus");

        const center = map.getCenter();

        const latitude = center.lat;
        const longitude = center.lng;

        const radius = 5000;

        button.disabled = true;

        serviceStatus.textContent =
            "Searching within 5 km of the map centre...";

        try {

            const query = `
                [out:json][timeout:25];

                (
                    nwr["amenity"~"^(hospital|clinic|doctors)$"]
                        (around:${radius},${latitude},${longitude});

                    nwr["amenity"="police"]
                        (around:${radius},${latitude},${longitude});

                    nwr["amenity"="fire_station"]
                        (around:${radius},${latitude},${longitude});

                    nwr["amenity"="ambulance_station"]
                        (around:${radius},${latitude},${longitude});

                    nwr["emergency"="ambulance_station"]
                        (around:${radius},${latitude},${longitude});
                );

                out center tags;
            `;

            const response = await fetch(
                "https://overpass-api.de/api/interpreter",
                {
                    method: "POST",
                    headers: {
                        "Content-Type":
                            "application/x-www-form-urlencoded;charset=UTF-8"
                    },
                    body: "data=" + encodeURIComponent(query)
                }
            );

            if (!response.ok) {
                throw new Error(
                    "OpenStreetMap service is temporarily unavailable. Try again later."
                );
            }

            const data = await response.json();

            serviceLayer.clearLayers();

            const elements = data.elements || [];

            let serviceCount = 0;

            const serviceBounds = [];

            elements.forEach(element => {

                const tags = element.tags || {};

                let lat = element.lat ?? element.center?.lat;
                let lon = element.lon ?? element.center?.lon;

                if (
                    lat === undefined ||
                    lon === undefined
                ) {
                    return;
                }

                lat = Number(lat);
                lon = Number(lon);

                if (
                    !Number.isFinite(lat) ||
                    !Number.isFinite(lon)
                ) {
                    return;
                }

                let serviceType = "";
                let color = "#16a085";

                if (
                    tags.amenity === "police"
                ) {

                    serviceType = "Police Station";
                    color = "#34495e";

                } else if (
                    tags.amenity === "fire_station"
                ) {

                    serviceType = "Fire Station";
                    color = "#e67e22";

                } else if (
                    tags.amenity === "ambulance_station" ||
                    tags.emergency === "ambulance_station"
                ) {

                    serviceType = "Ambulance Station";
                    color = "#8e44ad";

                } else if (
                    tags.amenity === "hospital"
                ) {

                    serviceType = "Hospital";

                } else if (
                    tags.amenity === "clinic"
                ) {

                    serviceType = "Clinic";

                } else if (
                    tags.amenity === "doctors"
                ) {

                    serviceType = "Doctor / Medical Centre";

                } else {

                    return;

                }

                const serviceName =
                    tags.name || "Name not available";

                const address = [
                    tags["addr:street"],
                    tags["addr:city"]
                ].filter(Boolean).join(", ");

                const popup = `
                    <div style="min-width:180px">

                        <h3>${escapeHTML(serviceName)}</h3>

                        <p>
                            <strong>Service:</strong>
                            ${escapeHTML(serviceType)}
                        </p>

                        <p>
                            <strong>Address:</strong>
                            ${escapeHTML(address || "Not available")}
                        </p>

                        <p>
                            <strong>Phone:</strong>
                            ${escapeHTML(tags.phone || "Not available")}
                        </p>

                        <p>
                            <strong>Opening Hours:</strong>
                            ${escapeHTML(tags.opening_hours || "Not available")}
                        </p>

                        <p>
                            <a
                                href="https://www.openstreetmap.org/${encodeURIComponent(element.type)}/${Number(element.id)}"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                View on OpenStreetMap
                            </a>
                        </p>

                    </div>
                `;

                const marker = L.marker(
                    [lat, lon],
                    {
                        icon: createMarkerIcon(color)
                    }
                );

                marker.bindPopup(popup);
                marker.addTo(serviceLayer);

                serviceBounds.push([lat, lon]);

                serviceCount++;

            });

            if (serviceBounds.length > 0) {

                const bounds = L.latLngBounds(serviceBounds);

                map.fitBounds(bounds, {
                    padding: [40, 40],
                    maxZoom: 14
                });

                serviceStatus.textContent =
                    "✓ Found " + serviceCount +
                    " nearby emergency services.";

            } else {

                serviceStatus.textContent =
                    "No mapped emergency services found within 5 km. Try another map area.";

            }

        } catch (error) {

            console.error("Nearby services error:", error);

            serviceStatus.textContent = error.message;

        } finally {

            button.disabled = false;

        }

    }

    // Remove nearby service markers
    function clearServices() {

        serviceLayer.clearLayers();

        document.getElementById("serviceStatus").textContent =
            "Nearby service markers cleared.";

    }

    typeFilter.addEventListener("change", displayReports);
    statusFilter.addEventListener("change", displayReports);

    // Initial report loading
    refreshReports();

    // Refresh emergency reports every 30 seconds
    setInterval(refreshReports, 30000);

</script>

</body>
</html>