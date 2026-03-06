<?php
// Set Timezone to Myanmar
date_default_timezone_set('Asia/Yangon'); 

include '../core/db.php';

// JSON Header is crucial for API responses
header('Content-Type: application/json');

// --- 1. UPDATE LOCATION (Received from Driver App) ---
if (isset($_POST['update_location'])) {
    $bus_id = $_POST['bus_id'];
    $lat = $_POST['lat'];
    $lng = $_POST['lng'];
    $speed = isset($_POST['speed']) ? $_POST['speed'] : 0; // Speed in km/h
    $now = date('Y-m-d H:i:s');

    // (A) Update Current Status in school_buses table
    $sql_update = "UPDATE school_buses SET current_lat = '$lat', current_lng = '$lng', current_speed = '$speed', is_active = 1, last_updated = '$now' WHERE id = $bus_id";
    
    if (!$conn->query($sql_update)) {
        echo json_encode(["status" => "error", "message" => $conn->error]);
        exit();
    }

    // (B) Save History for Route Polyline (Optimization: Don't save duplicates)
    // Check the last recorded point to avoid database bloat if bus is stationary
    $check = $conn->query("SELECT lat, lng FROM route_history WHERE bus_id = $bus_id ORDER BY id DESC LIMIT 1");
    $should_insert = true;
    
    if($check->num_rows > 0) {
        $last = $check->fetch_assoc();
        // If exact same location, skip inserting
        if($last['lat'] == $lat && $last['lng'] == $lng) {
            $should_insert = false;
        }
    }

    if($should_insert) {
        $sql_hist = "INSERT INTO route_history (bus_id, lat, lng, recorded_at) VALUES ($bus_id, '$lat', '$lng', '$now')";
        $conn->query($sql_hist);
    }
    
    echo json_encode(["status" => "success", "message" => "Location updated", "time" => $now]);
    exit();
}

// --- 2. STOP TRIP (Received from Driver App) ---
if (isset($_POST['stop_trip'])) {
    $bus_id = $_POST['bus_id'];
    
    // Set Active = 0 and Speed = 0
    $sql = "UPDATE school_buses SET is_active = 0, current_speed = 0 WHERE id = $bus_id";
    
    if ($conn->query($sql)) {
        echo json_encode(["status" => "success", "message" => "Trip ended"]);
    } else {
        echo json_encode(["status" => "error", "message" => $conn->error]);
    }
    exit();
}

// --- 3. GET BUS DATA (Requested by Parent Portal) ---
if (isset($_GET['get_bus_location'])) {
    $bus_id = $_GET['bus_id'];
    
    // Fetch Bus Info + Join with Users table to get Driver Details
    $sql = "SELECT b.id, b.license_plate, b.is_active, b.current_lat, b.current_lng, b.current_speed, b.last_updated, 
                   u.full_name as driver_name, u.phone as driver_phone 
            FROM school_buses b 
            LEFT JOIN users u ON b.driver_id = u.id 
            WHERE b.id = $bus_id";
            
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        // Timeout Logic: If no update for > 10 mins (600s), set as Offline
        $last_time = strtotime($row['last_updated']);
        $current_time = time();
        $diff = $current_time - $last_time;
        
        if ($diff > 600) { 
            $row['is_active'] = 0; 
            $row['current_speed'] = 0;
        }

        // (C) Fetch Route History for Today (For drawing the Teal Line)
        $history = [];
        $today = date('Y-m-d');
        $sql_hist = "SELECT lat, lng FROM route_history WHERE bus_id = $bus_id AND DATE(recorded_at) = '$today' ORDER BY id ASC";
        $res_hist = $conn->query($sql_hist);
        
        while($h = $res_hist->fetch_assoc()){
            $history[] = [$h['lat'], $h['lng']]; // Format: [lat, lng]
        }
        $row['route_path'] = $history; // Add route array to response

        echo json_encode($row);
    } else {
        echo json_encode(["status" => "error", "message" => "Bus not found"]);
    }
    exit();
}
?>