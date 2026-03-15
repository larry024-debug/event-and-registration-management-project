<?php
    include 'event_config.php';
    session_destroy();
    header("Location: /EVENT/LOG/ev_login.php");
?>