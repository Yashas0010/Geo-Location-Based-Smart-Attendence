<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

session_start();
include "db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = trim($_POST['role'] ?? '');

    if ($email && $password && $role) {

        /* =========================
           STEP 1: CHECK USER
        ========================= */
        $query = $conn->query("
            SELECT * FROM users 
            WHERE email='$email' 
            AND password='$password' 
            AND role='$role'
        ");

        if ($query && $query->num_rows > 0) {

            $user = $query->fetch_assoc();

            /* =========================
               STEP 2: SEND EMAIL
            ========================= */
            $mail = new PHPMailer(true);

            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;

                // SYSTEM EMAIL (sender)
                $mail->Username = 'yashastests@gmail.com';
                $mail->Password = 'rqacriefzeyxwgmp';

                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                $mail->setFrom('yashastests@gmail.com', 'Smart Attendance System');
                $mail->addAddress($email);

                $mail->isHTML(true);
                $mail->Subject = "Login Successful";

                $mail->Body = "
                    <h2>Login Successful ✅</h2>
                    <p>Hello <b>$email</b>,</p>
                    <p>You logged in as <b>$role</b>.</p>
                    <p>Welcome to Smart Attendance System.</p>
                ";

                $mail->send();

            } catch (Exception $e) {
                // ignore email errors
            }

            /* =========================
               STEP 3: SESSION
            ========================= */
            $_SESSION['email'] = $email;
            $_SESSION['role'] = $role;
            $_SESSION['user_id'] = $user['id'];

            /* =========================
               STEP 4: ROLE BASED REDIRECT ✅
            ========================= */
            if ($role === "Teacher") {
                header("Location: teacher_dashboard.php");
            } else {
                header("Location: dashboard.php");
            }
            exit();

        } else {
            $message = "❌ Invalid email, password or role";
        }

    } else {
        $message = "❌ Please fill all fields";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Smart Attendance Login</title>

    <style>
        body {
            margin: 0;
            font-family: Arial;
            display: flex;
            height: 100vh;
        }

        .left {
            width: 50%;
            background: linear-gradient(135deg,#667eea,#764ba2);
            color: white;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .right {
            width: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .box {
            width: 320px;
        }

        .role {
            display: flex;
            margin-bottom: 10px;
        }

        .role div {
            flex: 1;
            padding: 10px;
            background: #eee;
            text-align: center;
            cursor: pointer;
        }

        .role .active {
            background: #667eea;
            color: white;
        }

        input, button {
            width: 100%;
            padding: 10px;
            margin: 8px 0;
        }

        button {
            background: #667eea;
            color: white;
            border: none;
        }

        .error {
            color: red;
        }
    </style>
</head>

<body>

<div class="left">
    <h1>SMART ATTENDANCE</h1>
</div>

<div class="right">
    <div class="box">

        <h2>Login</h2>

        <form method="POST">

            <div class="role">
                <div onclick="setRole(this,'Student')">Student</div>
                <div onclick="setRole(this,'Teacher')">Teacher</div>
            </div>

            <!-- default role = Student -->
            <input type="hidden" name="role" id="roleInput" value="Student">

            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>

            <button type="submit">Login</button>

        </form>

        <p class="error"><?php echo $message; ?></p>

    </div>
</div>

<script>
function setRole(el, role) {
    document.getElementById("roleInput").value = role;

    document.querySelectorAll(".role div").forEach(d => d.classList.remove("active"));
    el.classList.add("active");
}
</script>

</body>
</html>