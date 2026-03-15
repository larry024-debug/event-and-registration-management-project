<?php

require "event_config.php";

$message = "";


/* =========================
   ROLE REDIRECTION
========================= */

function redirectByRole($role)
{
    switch ($role) {

        case 'Admin':
            header("Location: /EVENT/ADMIN/admin_panel.php");
            break;

        case 'event_staff':
            header("Location: /EVENT/EVENTS/event_staff.php");
            break;

        case 'speaker_staff':
            header("Location: /EVENT/SPK/speaker_staff.php");
            break;

        case 'client_staff':
            header("Location: /EVENT/PRT/client_staff.php");
            break;

        case 'participant':
            header("Location: /EVENT/EVENTS/events.php");
            break;
        case 'speaker':
            header("Location: /EVENT/SPK/spk_staff.php");
            break;

        default:
            header("Location: /EVENT/LOG/ev_login.php");
            break;
    }

    exit();
}


/* =========================
   LOGIN PROCESS
========================= */

if (isset($_POST['login'])) {

    $email = strtolower(trim($_POST['email']));
    $password = $_POST['password'];
    $role = $_POST['role'];

    $login_success = false;


    /* ================= ADMIN LOGIN ================= */

    if ($email === ADMIN_EMAIL && password_verify($password, ADMIN_PASS_HASH)) {

        session_regenerate_id(true);

        $_SESSION['user_email'] = $email;
        $_SESSION['user_role'] = "Admin";
        $_SESSION['user_name'] = "Administrator";

        redirectByRole("Admin");
    }


    /* ================= DEFAULT STAFF LOGIN ================= */

    foreach ($default_employees as $emp) {

        if ($email === $emp['email'] && $role === $emp['role']) {

            if (password_verify($password, $emp['password'])) {

                session_regenerate_id(true);

                $_SESSION['user_email'] = $emp['email'];
                $_SESSION['user_role'] = $emp['role'];
                $_SESSION['user_name'] = ucfirst($emp['role']);

                $login_success = true;

                redirectByRole($emp['role']);

            } else {
                $message = "Incorrect password.";
            }
        }
    }


    

    /* ================= DATABASE LOGIN ================= */

    if (!$login_success) {

        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND role = ?");
        $stmt->bind_param("ss", $email, $role);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();

            if (password_verify($password, $user['password'])) {

                session_regenerate_id(true);

                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_name'] = $user['fullname'] ?? "User";

                redirectByRole($user['role']);

            } else {

                $message = "Incorrect password.";

            }

        } else {

            if ($message === "") {
                $message = "Account not found.";
            }

        }

        $stmt->close();
    }
}

?>


<!DOCTYPE html>
<html>

<head>

<meta charset="UTF-8">
<title>EventFlow Login</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link rel="stylesheet" href="/EVENT/LOG/reg_event.css">

</head>


<body>

<div class="container">

    <div class="logo">EventFlow</div>
    <div class="subtitle">Login to your account</div>

    <?php if ($message != ""): ?>
        <div class="error"><?php echo $message; ?></div>
    <?php endif; ?>

    <form method="POST">

        <div class="input-group">
            <input type="email" name="email" required placeholder=" ">
            <label>Email Address</label>
        </div>

        <div class="input-group">
            <input type="password" name="password" required placeholder=" ">
            <label>Password</label>
        </div>

        <div class="input-group">
            <select name="role" required>

                <option value="">Select Role</option>
                <option value="Admin">Admin</option>
                <option value="event_staff">E-Staff</option>
                <option value="speaker_staff">S-Staff</option>
                <option value="client_staff">C-Staff</option>
                <option value="participant">Participant</option>
                <option value="speaker">Speaker</option>

            </select>
        </div>

        <button type="submit" name="login">LOGIN</button>

    </form>

    <div class="form-link">
        No account? <a href="ev_signup.php">Create one</a>
    </div>

</div>

</body>
</html>