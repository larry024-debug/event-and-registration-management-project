<?php
/* =========================
   SECURE SESSION SETTINGS
========================= */

// Force secure session settings BEFORE session_start()
ini_set('session.use_only_cookies', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_httponly', 1);

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => false, // change to TRUE when using HTTPS
    'httponly' => true,
    'samesite' => 'Strict'
]);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/* =========================
   AUTO SESSION TIMEOUT
========================= */

$timeout_duration = 1800; // 30 minutes

if (isset($_SESSION['LAST_ACTIVITY']) && 
    (time() - $_SESSION['LAST_ACTIVITY']) > $timeout_duration) {

    session_unset();
    session_destroy();
}

$_SESSION['LAST_ACTIVITY'] = time();


/* =========================
   DATABASE CONNECTION
========================= */

$db_server = "localhost";
$db_user = "root";
$db_password = "";
$db_name = "event_db";

$conn = new mysqli($db_server, $db_user, $db_password, $db_name);

if ($conn->connect_error) {
    die("Database connection failed.");
}


/* =========================
   SECURE DEFAULT ACCOUNTS
========================= */

// ADMIN ACCOUNT
define('ADMIN_EMAIL', 'admin_event@gmail.com');
define('ADMIN_ROLE', 'Admin');

/*
 IMPORTANT:
 This hash is generated from password: adminme
 You should NOT change this unless you re-hash
*/
define('ADMIN_PASS_HASH', '$2y$10$wA93qqUSCqe1f.Lx0cOwhut.wISwJBi0.E3pUymVtie2EeJZRoYPC');


// DEFAULT EMPLOYEES (PASSWORDS HASHED)

$default_employees = [

    [
        "email" => "event_staff@gmail.com",
        "password" => '$2y$10$2l8cvg4gafME3/3Cpsq0SOTT86L0KaSkjQSusQvtq.nbUmY/aABJG', // eventme
        "role" => "event_staff"
    ],

    [
        "email" => "speaker_staff@gmail.com",
        "password" => '$2y$10$//pNfKDhATJutJY0oq4vd.B4exhiMf06SF94KtUQsNgB7IMB6Yo7i', // speakme
        "role" => "speaker_staff"
    ],

    [
        "email" => "client_staff@gmail.com",
        "password" => '$2y$10$VTqG4XmGay.b8rXVKHhSw.QbrR1YIUWa7nXKT0/vbuVUl.RhiMYuy', // clientme
        "role" => "client_staff"
    ]
];
?>
