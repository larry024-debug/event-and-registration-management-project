<?php include "event_config.php"; ?>

<?php
if(!isset($_SESSION['user_email'])){
    header("Location: ev_login.php");
    exit();
}

$event_id = $_GET['id'];
$email = $_SESSION['user_email'];
$role = $_SESSION['role'];
$name = $_SESSION['user_name'] ?? $email;


// PREVENT DUPLICATE JOIN

$check = $conn->query("SELECT * FROM participants WHERE email='$email' AND event_id='$event_id'");

if($check->num_rows == 0){

    // INSERT PARTICIPANT RECORD

    $conn->query("INSERT INTO participants(fullname,email,user_role,event_id)
        VALUES('$name','$email','$role','$event_id')");
}

// Redirect back to events page
header("Location: /EVENT/EVENTS/events.php");
exit();