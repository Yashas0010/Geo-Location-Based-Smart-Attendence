<?php
$data = $_GET['data'] ?? '';
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Scanning...</title>

<style>
body {
    font-family: 'Segoe UI', sans-serif;
    background: linear-gradient(135deg,#667eea,#764ba2);
    color:white;
    display:flex;
    justify-content:center;
    align-items:center;
    height:100vh;
    text-align:center;
}
</style>
</head>

<body>

<div>
    <h2>📍 Verifying Location...</h2>
    <p>Please allow location access</p>
</div>

<script>
let data = "<?php echo $data; ?>";

if (!navigator.geolocation) {
    alert("Location not supported");
} else {

    navigator.geolocation.getCurrentPosition(function(position) {

        let lat = position.coords.latitude;
        let lon = position.coords.longitude;

        let url = "mark_attendance.php?data=" + encodeURIComponent(data)
                + "&lat=" + lat
                + "&lon=" + lon;

        window.location.href = url;

    }, function() {
        alert("Please allow location access to mark attendance");
    });
}
</script>

</body>
</html>