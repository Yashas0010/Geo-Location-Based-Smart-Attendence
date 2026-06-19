<?php
session_start();
include "db.php";

if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'Teacher') {
    header("Location: login.php");
    exit();
}

$subjects = $conn->query("SELECT * FROM subjects");
?>

<!DOCTYPE html>
<html>
<head>
<title>Generate QR</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<script src="https://cdn.jsdelivr.net/npm/qrcode/build/qrcode.min.js"></script>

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

.container {
    width:90%;
    max-width:400px;
}

.card {
    background: rgba(255,255,255,0.15);
    backdrop-filter: blur(15px);
    padding:30px;
    border-radius:20px;
    text-align:center;
    box-shadow:0 10px 30px rgba(0,0,0,0.2);
    color:white;
}

h2 {
    margin-bottom:20px;
}

select {
    width:100%;
    padding:12px;
    border:none;
    border-radius:10px;
    margin-bottom:20px;
    font-size:14px;
}

button {
    width:100%;
    padding:12px;
    background:white;
    color:#667eea;
    border:none;
    border-radius:10px;
    font-weight:600;
    cursor:pointer;
    transition:0.3s;
}

button:hover {
    background:#f0f0f0;
}

canvas {
    margin-top:20px;
    background:white;
    padding:10px;
    border-radius:10px;
}

.status {
    margin-top:15px;
    font-size:14px;
    opacity:0.9;
}
</style>
</head>

<body>

<div class="container">
<div class="card">

<h2>📷 Generate Attendance QR</h2>

<select id="subject">
<?php while($s = $subjects->fetch_assoc()) { ?>
<option value="<?php echo $s['id']; ?>">
    <?php echo $s['name']; ?>
</option>
<?php } ?>
</select>

<button onclick="generateQR()">Generate QR</button>

<canvas id="qr"></canvas>

<div class="status" id="status"></div>

</div>
</div>

<script>
function generateQR() {

    let subject = document.getElementById("subject").value;
    let timestamp = Date.now();

    let data = subject + "|" + timestamp;

    // ✅ IMPORTANT: NOW GOES TO scan.php (for location check)
    let url = "https://marbling-bonnet-sarcasm.ngrok-free.dev/dbms/scan.php?data=" 
              + encodeURIComponent(data);

    QRCode.toCanvas(document.getElementById("qr"), url);

    document.getElementById("status").innerText =
        "✅ QR generated (valid for ~2 minutes)";
}
</script>

</body>
</html>