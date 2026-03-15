<?php
require "event_config.php";

$message = "";

if(isset($_POST['register'])){

    $fullname = trim($_POST['fullname']);
    $email = strtolower(trim($_POST['email']));
    $password_input = $_POST['password'];
    $role = $_POST['role'];

    if(empty($fullname) || empty($email) || empty($password_input) || empty($role)){
        $message = "All fields are required.";
    }
    else{

        $password = password_hash($password_input, PASSWORD_DEFAULT);

        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if($check->num_rows > 0){
            $message = "Email already registered!";
        }
        else{

            $stmt = $conn->prepare(
                "INSERT INTO users (fullname, email, password, role) VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param("ssss", $fullname, $email, $password, $role);

            if($stmt->execute()){
                $message = "Registration successful! You can now login.";
            } else {
                $message = "Registration failed. Try again.";
            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Sign Up</title>
    <link rel="stylesheet" href="reg_event.css">
</head>
<body>

<div class="container">
    <div class="logo">EventFlow</div>
    <div class="subtitle">Create new account</div>

    <?php if($message != ""): ?>
        <div class="error-message"><?php echo $message; ?></div>
    <?php endif; ?>

    <form method="POST" action="">

        <div class="input-group">
            <input type="text" name="fullname" required placeholder=" ">
            <label>Full Name</label>
        </div>

        <div class="input-group">
            <input type="email" name="email" required placeholder=" ">
            <label>Email Address</label>
        </div>

        <div class="input-group">
            <input type="password" id="password" name="password" required placeholder=" ">
            <label>Password</label>
        </div>

        <div class="input-group">
            <select name="role" required>
                <option value="">Select Role</option>
                <option value="participant">Participant</option>
                <option value="speaker">Speaker</option>
            </select>
        </div>

        <button type="submit" name="register">SIGN UP</button>

    </form>

    <div class="form-link">
        Already registered? <a href="ev_login.php">Login</a>
    </div>

</div>
</body>
</html>