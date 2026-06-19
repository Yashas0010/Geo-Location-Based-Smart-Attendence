<?php
session_start();
include "db.php";

if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'Teacher') {
    header("Location: login.php");
    exit();
}

/* =========================
   GET SUBJECTS
========================= */
$subjects = $conn->query("SELECT * FROM subjects");

/* =========================
   SELECTED SUBJECT
========================= */
$selected_subject = $_GET['subject_id'] ?? null;

$students = [];

if ($selected_subject) {

    $sql = "
        SELECT u.id, u.name, u.email,
               COUNT(a.id) as total,
               SUM(CASE WHEN a.status='present' THEN 1 ELSE 0 END) as present
        FROM users u
        LEFT JOIN attendance a 
            ON u.id = a.user_id AND a.subject_id = ?
        WHERE u.role = 'Student'
        GROUP BY u.id
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $selected_subject);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        $total = $row['total'] ?? 0;
        $present = $row['present'] ?? 0;

        $percent = ($total > 0) ? ($present / $total) * 100 : 0;
        $row['percent'] = round($percent, 2);

        $students[] = $row;
    }
}

/* =========================
   STATS
========================= */
$total_students = count($students);
$below75 = 0;
$below85 = 0;

foreach ($students as $stu) {
    if ($stu['percent'] < 75) $below75++;
    if ($stu['percent'] < 85) $below85++;
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Teacher Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<style>
body {
    font-family: 'Segoe UI', sans-serif;
    margin: 0;
    background: #eef1f7;
}

/* NAVBAR */
.navbar {
    background: linear-gradient(90deg,#667eea,#764ba2);
    color:white;
    padding:18px 30px;
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.nav-actions {
    display:flex;
    align-items:center;
    gap:10px;
}

.nav-actions a button {
    padding:8px 14px;
    border:none;
    border-radius:8px;
    background:white;
    cursor:pointer;
    font-weight:500;
    transition:0.2s;
}

.nav-actions a button:hover {
    background:#f1f1f1;
}

/* CONTAINER */
.container {
    padding:30px;
}

/* 🔥 UPDATED SUBJECT BUTTONS */
.subjects {
    display:grid;
    grid-template-columns:repeat(auto-fit, minmax(150px, 1fr));
    gap:15px;
    margin-bottom:25px;
}

.subjects a {
    width:100%;
}

.subjects button {
    width:100%;
    padding:16px;
    border:none;
    border-radius:14px;
    background:white;
    box-shadow:0 4px 12px rgba(0,0,0,0.1);
    cursor:pointer;
    transition:0.25s;
    font-size:15px;
    font-weight:600;
}

/* ACTIVE + HOVER */
.subjects button.active,
.subjects button:hover {
    background:linear-gradient(90deg,#667eea,#764ba2);
    color:white;
    transform:translateY(-2px);
    box-shadow:0 6px 18px rgba(0,0,0,0.2);
}

/* GRID */
.grid {
    display:grid;
    grid-template-columns:repeat(auto-fit, minmax(250px,1fr));
    gap:20px;
}

/* CARD */
.card {
    background:white;
    padding:20px;
    border-radius:15px;
    box-shadow:0 6px 15px rgba(0,0,0,0.1);
    transition:0.3s;
}

.card:hover {
    transform:translateY(-5px);
}

/* SUMMARY */
.summary {
    margin-bottom:30px;
}

/* TEXT */
.name {
    font-weight:600;
    font-size:18px;
}

.email {
    font-size:12px;
    color:gray;
    margin-bottom:10px;
}

.percent {
    font-size:26px;
    font-weight:bold;
}

/* COLORS */
.good { color:#28a745; }
.mid { color:#ff9800; }
.bad { color:#e53935; }

/* ALERT BOX */
.alert {
    margin-top:30px;
    padding:20px;
    border-radius:10px;
}

.red { background:#ffe5e5; }
.orange { background:#fff3e0; }

h3 {
    margin-bottom:10px;
}
</style>
</head>

<body>

<div class="navbar">
    <div>👩‍🏫 Teacher Dashboard</div>

    <div class="nav-actions">
        <a href="generate_qr.php">
            <button>📷 Generate QR</button>
        </a>

        <a href="view_attendance.php">
            <button>📊 View Attendance</button>
        </a>

        <span><?php echo $_SESSION['email']; ?></span>
    </div>
</div>

<div class="container">

<h3>Select Subject</h3>

<div class="subjects">
<?php while($s = $subjects->fetch_assoc()) { ?>
    <a href="?subject_id=<?php echo $s['id']; ?>">
        <button class="<?php echo ($selected_subject == $s['id']) ? 'active' : ''; ?>">
            <?php echo $s['name']; ?>
        </button>
    </a>
<?php } ?>
</div>

<?php if ($selected_subject): ?>

<!-- SUMMARY -->
<div class="grid summary">

<div class="card">
    <h3>Total Students</h3>
    <div class="percent"><?php echo $total_students; ?></div>
</div>

<div class="card">
    <h3>Below 75%</h3>
    <div class="percent bad"><?php echo $below75; ?></div>
</div>

<div class="card">
    <h3>Below 85%</h3>
    <div class="percent mid"><?php echo $below85; ?></div>
</div>

</div>

<h3>Students Overview</h3>

<div class="grid">
<?php foreach ($students as $stu): 

    $class = "good";
    if ($stu['percent'] < 75) $class = "bad";
    else if ($stu['percent'] < 85) $class = "mid";
?>

<div class="card">
    <div class="name"><?php echo $stu['name']; ?></div>
    <div class="email"><?php echo $stu['email']; ?></div>
    <div class="percent <?php echo $class; ?>">
        <?php echo $stu['percent']; ?>%
    </div>
</div>

<?php endforeach; ?>
</div>

<!-- BELOW 75 -->
<div class="alert red">
<h3>⚠ Below 75%</h3>
<?php foreach ($students as $stu) {
    if ($stu['percent'] < 75) {
        echo "<p class='bad'>{$stu['name']} - {$stu['percent']}%</p>";
    }
} ?>
</div>

<!-- BELOW 85 -->
<div class="alert orange">
<h3>⚠ Below 85%</h3>
<?php foreach ($students as $stu) {
    if ($stu['percent'] < 85) {
        echo "<p class='mid'>{$stu['name']} - {$stu['percent']}%</p>";
    }
} ?>
</div>

<?php endif; ?>

</div>

</body>
</html>