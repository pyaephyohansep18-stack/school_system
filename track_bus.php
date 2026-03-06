<?php
session_start();
include 'core/db.php';
// Parent Login Check...
// Bus ID ကို $_GET နဲ့ယူမယ် (ဥပမာ track_bus.php?bus_id=1)
$bus_id = isset($_GET['bus_id']) ? $_GET['bus_id'] : 1; 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Live Bus Tracking</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        body { background: #ecf0f1; margin: 0; padding: 0; }
        #map { height: 100vh; width: 100%; z-index: 1; }
        .info-card {
            position: absolute; bottom: 20px; left: 20px; right: 20px;
            background: rgba(255, 255, 255, 0.95); border-radius: 15px; padding: 20px;
            z-index: 999; box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            backdrop-filter: blur(5px);
        }
        .status-dot {
            height: 12px; width: 12px; background-color: #bbb;
            border-radius: 50%; display: inline-block; margin-right: 5px;
        }
        .online { background-color: #2ecc71; box-shadow: 0 0 10px #2ecc71; }
        .offline { background-color: #e74c3c; }
    </style>
</head>
<body>

    <div id="map"></div>

    <div class="info-card">
        <h5 class="fw-bold mb-1"><i class="fas fa-bus text-warning me-2"></i>School Bus Tracking</h5>
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <small class="text-muted d-block">Route: North Dagon (A)</small>
                <small class="text-muted">Plate: YGN-9999</small>
            </div>
            <div>
                <span id="statusBadge" class="badge bg-secondary">Waiting...</span>
            </div>
        </div>
        <p class="mt-2 mb-0 small text-muted" id="lastUpdated">Last update: -</p>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    
    <script>
        // 1. Initialize Map
        var map = L.map('map').setView([16.8409, 96.1735], 13); // Default Yangon

        // 2. Add OpenStreetMap Layer
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        // 3. Custom Bus Icon
        var busIcon = L.icon({
            iconUrl: 'https://cdn-icons-png.flaticon.com/512/3448/3448339.png', // Bus Icon URL
            iconSize: [40, 40],
            iconAnchor: [20, 40],
            popupAnchor: [0, -40]
        });

        var marker = null;
        var busId = <?php echo $bus_id; ?>;

        // 4. Update Function
        function updateBusLocation() {
            fetch('action/bus_action.php?get_bus_location=1&bus_id=' + busId)
                .then(response => response.json())
                .then(data => {
                    const statusBadge = document.getElementById('statusBadge');
                    const lastUpdated = document.getElementById('lastUpdated');

                    if (data.is_active == 1 && data.current_lat && data.current_lng) {
                        var lat = parseFloat(data.current_lat);
                        var lng = parseFloat(data.current_lng);
                        var newLatLng = new L.LatLng(lat, lng);

                        // Update Marker
                        if (!marker) {
                            marker = L.marker(newLatLng, {icon: busIcon}).addTo(map)
                                .bindPopup("<b>School Bus</b><br>Currently Moving").openPopup();
                            map.setView(newLatLng, 15); // Zoom to bus on first load
                        } else {
                            marker.setLatLng(newLatLng);
                            map.panTo(newLatLng); // Follow the bus
                        }

                        statusBadge.className = "badge bg-success";
                        statusBadge.innerText = "● LIVE";
                        lastUpdated.innerText = "Last update: " + new Date().toLocaleTimeString();
                    } else {
                        statusBadge.className = "badge bg-danger";
                        statusBadge.innerText = "OFFLINE";
                        lastUpdated.innerText = "Bus is not running.";
                    }
                })
                .catch(err => console.error(err));
        }

        // 5. Poll every 3 seconds
        setInterval(updateBusLocation, 3000);
        updateBusLocation(); // Run immediately
    </script>
</body>
</html>