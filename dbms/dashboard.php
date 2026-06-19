<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include "db.php";

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

$email = $_SESSION['email'];

/* =========================
   GET USER ID
========================= */
$stmt = $conn->prepare("SELECT id, name FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("❌ User not found");
}

$user = $result->fetch_assoc();
$user_id = $user['id'];
$name = $user['name'];

/* =========================
   SUBJECT DATA
========================= */
$sql = "
    SELECT 
        s.name,
        COUNT(a.id) as total,
        SUM(CASE WHEN a.status='present' THEN 1 ELSE 0 END) as present
    FROM subjects s
    LEFT JOIN attendance a 
        ON s.id = a.subject_id AND a.user_id = ?
    GROUP BY s.id
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
$total_all = 0;
$present_all = 0;

while ($row = $result->fetch_assoc()) {

    $total = $row['total'] ?? 0;
    $present = $row['present'] ?? 0;

    $percent = ($total > 0) ? ($present / $total) * 100 : 0;

    // NEED 75%
    if ($percent >= 75) {
        $need75 = 0;
    } else {
        $need75 = ($total > 0)
            ? ceil((0.75 * $total - $present) / 0.25)
            : 0;
    }

    // NEED 85%
    if ($percent >= 85) {
        $need85 = 0;
    } else {
        $need85 = ($total > 0)
            ? ceil((0.85 * $total - $present) / 0.15)
            : 0;
    }

    // BUNK
    $bunk75 = ($present / 0.75 - $total);
    $bunk85 = ($present / 0.85 - $total);

    $bunk75 = ($bunk75 > 0) ? floor($bunk75) : 0;
    $bunk85 = ($bunk85 > 0) ? floor($bunk85) : 0;

    $data[] = [
        "subject" => $row['name'],
        "total" => $total,
        "present" => $present,
        "percent" => round($percent, 2),
        "need75" => $need75,
        "need85" => $need85,
        "bunk75" => $bunk75,
        "bunk85" => $bunk85
    ];

    $total_all += $total;
    $present_all += $present;
}

$absent_all = $total_all - $present_all;
$overall_percent = ($total_all > 0) ? ($present_all / $total_all) * 100 : 0;
?>

<!DOCTYPE html>
<html>
<head>
<title>Student Dashboard</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
body {
    font-family: 'Segoe UI', sans-serif;
    margin: 0;
    background: #eef1f7;
}

.navbar {
    background: linear-gradient(90deg,#667eea,#764ba2);
    color:white;
    padding:18px 30px;
    font-size:20px;
    font-weight:600;
    display:flex;
    justify-content:space-between;
}

.container {
    padding:30px;
}

.grid {
    display:grid;
    grid-template-columns:repeat(auto-fit, minmax(250px,1fr));
    gap:20px;
}

.card {
    background:white;
    padding:20px;
    border-radius:15px;
    box-shadow:0 6px 15px rgba(0,0,0,0.1);
}

.big {
    font-size:26px;
    font-weight:bold;
}

.good { color:#28a745; }
.mid { color:#ff9800; }
.bad { color:#e53935; }

.alert {
    margin-top:30px;
    padding:20px;
    border-radius:10px;
}

.red { background:#ffe5e5; }
.orange { background:#fff3e0; }

hr { margin:10px 0; }
</style>
</head>

<body>

<div class="navbar">
    <div>📊 Student Dashboard</div>
    <div><?php echo htmlspecialchars($name); ?></div>
</div>

<div class="container">

<!-- SUMMARY -->
<div class="grid">

<div class="card">
    <h3>Overall Attendance</h3>
    <div class="big"><?php echo round($overall_percent, 2); ?>%</div>
</div>

<div class="card">
    <h3>Present</h3>
    <div class="big"><?php echo $present_all; ?></div>
</div>

<div class="card">
    <h3>Absent</h3>
    <div class="big"><?php echo $absent_all; ?></div>
</div>

</div>

<h3 style="margin-top:30px;">Subject-wise Attendance</h3>

<div class="grid">
<?php foreach ($data as $d):

    $class = "good";
    if ($d['percent'] < 75) $class = "bad";
    else if ($d['percent'] < 85) $class = "mid";
?>

<div class="card">
    <h4><?php echo htmlspecialchars($d['subject']); ?></h4>

    <div class="big <?php echo $class; ?>">
        <?php echo $d['percent']; ?>%
    </div>

    <!-- ✅ NEW ADDITION -->
    <p>📚 <?php echo $d['present']; ?> / <?php echo $d['total']; ?> Classes</p>

    <p>🎯 75%: 
    <?php echo ($d['percent'] >= 75) 
        ? "✅ Achieved" 
        : $d['need75']." classes needed"; ?>
    </p>

    <p>🎯 85%: 
    <?php echo ($d['percent'] >= 85) 
        ? "🔥 Achieved" 
        : $d['need85']." classes needed"; ?>
    </p>

    <hr>

    <p>⚠ Can Miss (75%): <?php echo $d['bunk75']; ?> classes</p>
    <p>⚠ Can Miss (85%): <?php echo $d['bunk85']; ?> classes</p>

</div>

<?php endforeach; ?>
</div>

<!-- ALERTS -->
<div class="alert red">
<h3>⚠ Below 75%</h3>
<?php foreach ($data as $d) {
    if ($d['percent'] < 75) {
        echo "<p class='bad'>{$d['subject']} - {$d['percent']}%</p>";
    }
} ?>
</div>

<div class="alert orange">
<h3>⚠ Below 85%</h3>
<?php foreach ($data as $d) {
    if ($d['percent'] < 85) {
        echo "<p class='mid'>{$d['subject']} - {$d['percent']}%</p>";
    }
} ?>
</div>

</div>

<!-- CHART -->
<canvas id="chart"></canvas>

<script>
const labels = <?php echo json_encode(array_column($data, 'subject')); ?>;
const values = <?php echo json_encode(array_column($data, 'percent')); ?>;

new Chart(document.getElementById("chart"), {
    type: "bar",
    data: {
        labels: labels,
        datasets: [{
            label: "Attendance %",
            data: values
        }]
    }
});
</script>

</body>
</html>