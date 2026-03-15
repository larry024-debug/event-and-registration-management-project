<?php
require 'event_config.php';

if (!isset($_SESSION['user_role'])) {
    header("Location: ev_login.php");
    exit();
}

$user_role = $_SESSION['user_role'];

date_default_timezone_set("Asia/Manila");

// ===============================
// DATE VARIABLES
// ===============================
$now = date("Y-m-d H:i:s");

// ===============================
// EVENT STATISTICS
// ===============================

// Total Events
$result = $conn->query("SELECT COUNT(*) as total FROM events");
$totalEvents = $result ? $result->fetch_assoc()['total'] : 0;


// Upcoming Events
$result = $conn->query("
    SELECT COUNT(*) as total
    FROM events
    WHERE event_start > '$now'
");
$upcoming = $result ? $result->fetch_assoc()['total'] : 0;


// Ongoing Events
$result = $conn->query("
    SELECT COUNT(*) as total
    FROM events
    WHERE '$now' BETWEEN event_start AND event_end
");
$ongoing = $result ? $result->fetch_assoc()['total'] : 0;


// Completed Events
$result = $conn->query("
    SELECT COUNT(*) as total
    FROM events
    WHERE event_end < '$now'
");
$completed = $result ? $result->fetch_assoc()['total'] : 0;


// Total Participants
$result = $conn->query("
    SELECT COUNT(*) as total
    FROM participants
");
$totalParticipants = $result ? $result->fetch_assoc()['total'] : 0;

// Total Speakers
$result = $conn->query("
    SELECT COUNT(*) as total
    FROM speakers
");
$totalSpeakers = $result ? $result->fetch_assoc()['total'] : 0;


// ===============================
// UPCOMING EVENTS WITH PARTICIPANTS
// ===============================

$upcomingEvents = $conn->query("
    SELECT e.id, e.name, e.event_start,
           COUNT(p.id) as participant_count
    FROM events e
    LEFT JOIN participants p ON e.id = p.event_id
    WHERE e.event_start > '$now'
    GROUP BY e.id
    ORDER BY e.event_start ASC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Main Dashboard</title>
    <link rel="stylesheet" href="admin_event.css">
    <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- Mini Calendar -->
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
</head>
<body>

<div class="admin-wrapper">

    <!-- SIDEBAR -->
    <div class="sidebar">
        <h2>EventFlow</h2>
        <ul>
            <li><a href="admin_panel.php" class="active">
                <i class="fa-solid fa-chart-line"></i> Dashboard
            </a></li>

            <li><a href="/EVENT/EVENTS/events.php">
                <i class="fa-solid fa-calendar"></i> Events
            </a></li>

            <?php if ($user_role === "Admin") : ?>
                <li><a href="/EVENT/PRT/participants.php">
                    <i class="fa-solid fa-users"></i> Participants
                </a></li>

                <li><a href="/EVENT/SPK/speakers.php">
                    <i class="fa-solid fa-microphone"></i> Speakers
                </a></li>
            <?php endif; ?>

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
            <h1>EventFlow | Dashboard</h1>
        </div>

        <!-- DASHBOARD CARDS -->
        <div class="dashboard-cards">

            <div class="card">
                <a href="/EVENT/EVENTS/events.php">
                    <i class="fa-solid fa-calendar card-icon"></i>
                    <h4>Total Events</h4>
                </a>
                <div class="count" data-target="<?php echo $totalEvents; ?>">0</div>
            </div>
            
            <div class="card">
                <a href="/EVENT/PRT/participants.php">
                    <i class="fa-solid fa-users card-icon"></i>
                    <h4>Total Participants</h4>
                </a>
                <div class="count" data-target="<?php echo $totalParticipants; ?>">0</div>
            </div>

            <div class="card">
                <a href="/EVENT/SPK/speakers.php">
                    <i class="fa-solid fa-microphone"></i>
                    <h4>Total Speakers</h4>
                </a>
                <div class="count" data-target="<?php echo $totalSpeakers; ?>">0</div>
            </div>
            
            <div class="card">
                <i class="fa-solid fa-clock card-icon"></i>
                <h4>Upcoming</h4>
                <div class="count" data-target="<?php echo $upcoming; ?>">0</div>
            </div>

            <div class="card">
                <i class="fa-solid fa-play card-icon"></i>
                <h4>Ongoing</h4>
                <div class="count" data-target="<?php echo $ongoing; ?>">0</div>
            </div>

            <div class="card">
                <i class="fa-solid fa-check card-icon"></i>
                <h4>Completed</h4>
                <div class="count" data-target="<?php echo $completed; ?>">0</div>
            </div>

        </div>

        <!-- MINI CALENDAR -->
        <br><br>
        <div class="card calendar-card">
            <h3>📅 Events Calendar</h3>
            <div id="miniCalendar"></div>
        </div>

        <!-- UPCOMING EVENTS TABLE -->
        <div class="table-box">
            <h3>Upcoming Events</h3>
            <table>
                <thead>
                    <tr>
                        <th>Event Title</th>
                        <th>Date</th>
                        <th>Participants</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $upcomingEvents->fetch_assoc()) : ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td><?php echo date("F d, Y", strtotime($row['event_start'])); ?></td>
                        <td><?php echo $row['participant_count']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="footer">
            © <?php echo date("Y"); ?> EventFlow Admin Panel
        </div>

    </div>
</div>

<script>
// ===============================
// MINI CALENDAR WITH COLOR CODING
// ===============================
document.addEventListener('DOMContentLoaded', function() {

    var calendar = new FullCalendar.Calendar(
        document.getElementById('miniCalendar'), {
        initialView: 'dayGridMonth',
        height: 400,
        headerToolbar: {
            left: 'prev,next',
            center: 'title',
            right: ''
        },

        events: [
            <?php
            $result = $conn->query("SELECT name, event_start, type FROM events");
            while($row = $result->fetch_assoc()){

                // Default color
                $color = "#d4af37"; // Others (Gold)

                if($row['type'] == "Seminar") $color = "#2563eb";
                if($row['type'] == "Training") $color = "#16a34a";
                if($row['type'] == "Orientation") $color = "#9333ea";
                if($row['type'] == "Business Meeting") $color = "#ea580c";

                echo "{
                    title: '".addslashes($row['name'])."',
                    start: '".$row['event_start']."',
                    backgroundColor: '$color',
                    borderColor: '$color'
                },";
            }
            ?>
        ]
    });

    calendar.render();
});

// ===============================
// ANIMATED COUNTERS
// ===============================
const counters = document.querySelectorAll('.count');

counters.forEach(counter => {
    counter.innerText = '0';
    const updateCounter = () => {
        const target = +counter.getAttribute('data-target');
        const current = +counter.innerText;
        const increment = target / 100;

        if (current < target) {
            counter.innerText = Math.ceil(current + increment);
            setTimeout(updateCounter, 20);
        } else {
            counter.innerText = target;
        }
    };
    updateCounter();
});
</script>

</body>
</html>