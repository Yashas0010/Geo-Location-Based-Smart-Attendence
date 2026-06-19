<?php
session_start();
include "db.php";

if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'Teacher') {
    header("Location: login.php");
    exit();
}

$subjects = $conn->query("SELECT * FROM subjects");

$subject_id = $_GET['subject'] ?? 0;

$present = [];
$absent = [];

if ($subject_id) {

    /* ✅ PRESENT STUDENTS */
    $stmt = $conn->prepare("
        SELECT u.name
        FROM attendance a
        JOIN users u ON a.user_id = u.id
        WHERE a.subject_id=? 
        AND DATE(a.created_at)=CURDATE()
    ");
    $stmt->bind_param("i", $subject_id);
    $stmt->execute();
    $res = $stmt->get_result();

    while ($row = $res->fetch_assoc()) {
        $present[] = $row['name'];
    }

    /* ❌ ABSENT STUDENTS */
    $stmt = $conn->prepare("
        SELECT name FROM users 
        WHERE role='Student' 
        AND id NOT IN (
            SELECT user_id FROM attendance 
            WHERE subject_id=? AND DATE(created_at)=CURDATE()
        )
    ");
    $stmt->bind_param("i", $subject_id);
    $stmt->execute();
    $res = $stmt->get_result();

    while ($row = $res->fetch_assoc()) {
        $absent[] = $row['name'];
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>View Attendance</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<style>
body {
    font-family: 'Segoe UI', sans-serif;
    background:#eef1f7;
    margin:0;
}

.container {
    max-width:900px;
    margin:auto;
    padding:20px;
}

.card {
    background:white;
    padding:20px;
    border-radius:15px;
    margin-bottom:20px;
    box-shadow:0 5px 15px rgba(0,0,0,0.1);
}

select {
    width:100%;
    padding:12px;
    border-radius:10px;
}

.list {
    max-height:300px;
    overflow:auto;
}

.item {
    padding:10px;
    margin-bottom:8px;
    border-radius:8px;
    display:flex;
    justify-content:space-between;
}

.present { background:#e6f7ec; }
.absent { background:#ffeaea; }
</style>
</head>

<body>

<div class="container">

<div class="card">
    <h2>📊 View Attendance</h2>

    <form method="GET">
        <select name="subject" onchange="this.form.submit()">
            <option value="">Select Subject</option>
            <?php while($s = $subjects->fetch_assoc()) { ?>
                <option value="<?php echo $s['id']; ?>"
                    <?php if($subject_id == $s['id']) echo "selected"; ?>>
                    <?php echo $s['name']; ?>
                </option>
            <?php } ?>
        </select>
    </form>
</div>

<?php if($subject_id): ?>

<div class="card">
    <h3>✅ Present (<?php echo count($present); ?>)</h3>

    <div class="list">
        <?php foreach($present as $p): ?>
            <div class="item present"><?php echo $p; ?></div>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <h3>❌ Absent (<?php echo count($absent); ?>)</h3>

    <div class="list">
        <?php foreach($absent as $a): ?>
            <div class="item absent"><?php echo $a; ?></div>
        <?php endforeach; ?>
    </div>
</div>

<?php endif; ?>

</div>

</body>
</html>