<?php
require 'event_config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != "client_staff") {
    header("Location: ev_login.php");
    exit();
}

/* ===============================
   TOTAL PARTICIPANTS
=============================== */

$result = $conn->query("SELECT COUNT(*) as total FROM participants");
$totalParticipants = $result->fetch_assoc()['total'];

// Total Events
$result = $conn->query("SELECT COUNT(*) as total FROM events");
$totalEvents = $result->fetch_assoc()['total'];


/* ===============================
   PARTICIPANTS LIST
=============================== */

$participantList = $conn->query("
SELECT participants.fullname,
       participants.email,
       events.name AS event_name
FROM participants
LEFT JOIN events ON participants.event_id = events.id
ORDER BY participants.fullname ASC
");


?>

<!DOCTYPE html>
<html>
<head>
    <title>Client Staff Dashboard</title>

    <link rel="stylesheet" href="admin_event.css">

    <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

</head>

<body>

    <div class="admin-wrapper">

        <!-- SIDEBAR -->

        <div class="sidebar">

            <h2>EventFlow</h2>

            <ul>

                <li>
                    <a href="client_staff.php" class="active">
                        <i class="fa-solid fa-chart-line"></i> Dashboard
                    </a>
                </li>

                <li>
                    <a href="/EVENT/PRT/prt_staff.php">
                        <i class="fa-solid fa-users"></i> Manage Participants
                    </a>
                </li>

                <li>
                    <a href="/EVENT/LOG/logout.php" class="logout-btn">
                        <i class="fa-solid fa-right-from-bracket"></i> Logout
                    </a>
                </li>

            </ul>

        </div>


        <!-- MAIN CONTENT -->

        <div class="main-content">

            <div class="topbar">
                <h1>Participants Staff Dashboard</h1>
            </div>


            <!-- DASHBOARD CARD -->

            <div class="dashboard-cards">

                <div class="card">

                    <a href="/EVENT/PRT/prt_staff.php">
                        <i class="fa-solid fa-users card-icon"></i>
                        <h4>Total Participants</h4>
                    </a>

                    <div class="count"><?php echo $totalParticipants; ?></div>

                </div>

                <div class="card">
                    <i class="fa-solid fa-calendar card-icon"></i>
                    <h4>Total Events</h4>
                    <div class="count"><?php echo $totalEvents; ?></div>
                </div>

            </div>


            <!-- PARTICIPANTS TABLE -->

            <div class="table-box">

                <h3>Participants List</h3>

                <table>

                    <thead>

                        <tr>

                            <th>Name</th>
                            <th>Email</th>
                            <th>Event</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php while($row = $participantList->fetch_assoc()) { ?>

                            <tr>

                                <td><?php echo htmlspecialchars($row['fullname']); ?></td>

                                <td><?php echo htmlspecialchars($row['email']); ?></td>

                                <td><?php echo htmlspecialchars($row['event_name']); ?></td>

                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>


        </div>
    </div>

</body>
</html>