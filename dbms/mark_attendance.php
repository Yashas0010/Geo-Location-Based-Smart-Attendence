<?php
session_start();
include "db.php";

/* =========================
   CHECK LOGIN
========================= */
if (!isset($_SESSION['email'])) {
    showUI("❌ Student not logged in", "error");
    exit();
}

$email = $_SESSION['email'];

/* =========================
   GET DATA
========================= */
$data = $_GET['data'] ?? $_POST['data'] ?? '';

if (!$data || !str_contains($data, "|")) {
    showUI("❌ Invalid QR", "error");
    exit();
}

list($subject_id, $timestamp) = explode("|", $data);

/* =========================
   QR EXPIRY (2 min)
========================= */
$current = round(microtime(true) * 1000);

if (($current - $timestamp) > 120000) {
    showUI("⏳ QR Expired", "warning");
    exit();
}

/* =========================
   📍 LOCATION CHECK (NEW)
========================= */
$lat = $_GET['lat'] ?? null;
$lon = $_GET['lon'] ?? null;

if (!$lat || !$lon) {
    showUI("❌ Location required", "error");
    exit();
}

/* 🔥 SET YOUR CLASSROOM LOCATION */
$allowed_lat = 12.851319933391036;  // CHANGE THIS
$allowed_lon = 74.8713305188819;  // CHANGE THIS
$allowed_radius = 50;   // meters

/* DISTANCE FUNCTION */
function getDistance($lat1, $lon1, $lat2, $lon2) {
    $earth_radius = 6371000;

    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);

    $c = 2 * atan2(sqrt($a), sqrt(1-$a));

    return $earth_radius * $c;
}

/* CHECK DISTANCE */
$distance = getDistance($lat, $lon, $allowed_lat, $allowed_lon);

if ($distance > $allowed_radius) {
    showUI("❌ You are outside classroom (" . round($distance) . "m away)", "error");
    exit();
}

/* =========================
   GET USER
========================= */
$stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows == 0) {
    showUI("❌ User not found", "error");
    exit();
}

$user = $res->fetch_assoc();
$user_id = $user['id'];

/* =========================
   GET SUBJECT
========================= */
$stmt = $conn->prepare("SELECT name FROM subjects WHERE id=?");
$stmt->bind_param("i", $subject_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows == 0) {
    showUI("❌ Invalid subject", "error");
    exit();
}

$sub = $res->fetch_assoc();
$subject_name = $sub['name'];

/* =========================
   DUPLICATE CHECK
========================= */
$check = $conn->prepare("
    SELECT id FROM attendance 
    WHERE user_id=? AND subject_id=? AND DATE(created_at)=CURDATE()
");
$check->bind_param("ii", $user_id, $subject_id);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    showUI("⚠ Already marked for $subject_name", "warning");
    exit();
}

/* =========================
   INSERT
========================= */
$stmt = $conn->prepare("
    INSERT INTO attendance (user_id, subject_id, status, created_at)
    VALUES (?, ?, 'present', NOW())
");

$stmt->bind_param("ii", $user_id, $subject_id);

if ($stmt->execute()) {
    showUI("✅ Attendance marked for $subject_name", "success");
} else {
    showUI("❌ Error marking attendance", "error");
}

/* =========================
   UI FUNCTION
========================= */
function showUI($message, $type) {

    $color = "#667eea";

    if ($type == "success") $color = "#28a745";
    if ($type == "error") $color = "#e53935";
    if ($type == "warning") $color = "#ff9800";

    echo "
    <!DOCTYPE html>
    <html>
    <head>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Attendance</title>
        <style>
            body {
                margin:0;
                font-family: 'Segoe UI', sans-serif;
                background: linear-gradient(135deg,#667eea,#764ba2);
                display:flex;
                justify-content:center;
                align-items:center;
                height:100vh;
            }

            .card {
                background:white;
                padding:30px;
                border-radius:20px;
                text-align:center;
                width:90%;
                max-width:350px;
                box-shadow:0 10px 25px rgba(0,0,0,0.2);
                animation: fadeIn 0.5s ease;
            }

            .icon {
                font-size:40px;
                margin-bottom:10px;
                color:$color;
            }

            .msg {
                font-size:18px;
                font-weight:600;
                margin-bottom:20px;
            }

            .btn {
                display:inline-block;
                padding:12px 20px;
                background:$color;
                color:white;
                text-decoration:none;
                border-radius:10px;
                font-size:14px;
            }

            @keyframes fadeIn {
                from { opacity:0; transform:translateY(20px); }
                to { opacity:1; transform:translateY(0); }
            }
        </style>
    </head>

    <body>

        <div class='card'>
            <div class='icon'>📍</div>
            <div class='msg'>$message</div>
            <a href='dashboard.php' class='btn'>Go to Dashboard</a>
        </div>

    </body>
    </html>
    ";
}
?>