<?php
require 'event_config.php';

date_default_timezone_set("Asia/Manila");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* SESSION CHECK */
if (!isset($_SESSION['user_role'])) {
    header("Location: ev_login.php");
    exit();
}

$user_role = $_SESSION['user_role'];


/* ADD EVENT */
if (isset($_POST['add_event']) && $user_role === 'Admin') {

    $stmt = $conn->prepare("
        INSERT INTO events
        (name,type,modality,location,event_start,event_end,description)
        VALUES (?,?,?,?,?,?,?)
    ");

    $stmt->bind_param(
        "sssssss",
        $_POST['name'],
        $_POST['type'],
        $_POST['modality'],
        $_POST['location'],
        $_POST['start_date'],
        $_POST['end_date'],
        $_POST['description']
    );

    $stmt->execute();
    $stmt->close();

    header("Location: events.php");
    exit();
}


/* DELETE EVENT */
if (isset($_GET['delete']) && $user_role === 'Admin') {

    $id = intval($_GET['delete']);

    $stmt = $conn->prepare("DELETE FROM events WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    header("Location: events.php");
    exit();
}


/* UPDATE EVENT */
if (isset($_POST['update_event']) && ($user_role === "Admin" || $user_role === "event_staff")) {

    $stmt = $conn->prepare("
        UPDATE events
        SET name=?,type=?,modality=?,location=?,event_start=?,event_end=?,description=?
        WHERE id=?
    ");

    $stmt->bind_param(
        "sssssssi",
        $_POST['name'],
        $_POST['type'],
        $_POST['modality'],
        $_POST['location'],
        $_POST['start_date'],
        $_POST['end_date'],
        $_POST['description'],
        $_POST['id']
    );

    $stmt->execute();
    $stmt->close();
    exit();
}


/* CALENDAR DRAG UPDATE */
if (isset($_POST['drag_update']) && ($user_role === "Admin" || $user_role === "event_staff")) {

    $id = intval($_POST['id']);

    $start = date("Y-m-d H:i:s", strtotime($_POST['start']));
    $end   = date("Y-m-d H:i:s", strtotime($_POST['end']));

    $stmt = $conn->prepare("
        UPDATE events
        SET event_start=?, event_end=?
        WHERE id=?
    ");

    $stmt->bind_param("ssi", $start, $end, $id);
    $stmt->execute();
    $stmt->close();

    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <title>Events Panel</title>

    <link rel="stylesheet" href="/EVENT/EVENTS/event.css">

    <!-- Font Awesome -->
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- FullCalendar -->
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css"
        rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>

</head>

<body>

<div class="admin-wrapper">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <h2>EventFlow</h2>

        <ul>

            <li>
                <a href="/EVENT/ADMIN/admin_panel.php">
                    <i class="fa-solid fa-chart-line"></i>
                    Dashboard
                </a>
            </li>

            <li>
                <a href="/EVENT/EVENTS/events.php" class="active">
                    <i class="fa-solid fa-calendar"></i>
                    Events
                </a>
            </li>

            <?php if ($user_role === "Admin") : ?>

                <li>
                    <a href="/EVENT/PRT/participants.php">
                        <i class="fa-solid fa-users"></i>
                        Participants
                    </a>
                </li>

                <li>
                    <a href="/EVENT/SPK/speakers.php">
                        <i class="fa-solid fa-microphone"></i>
                        Speakers
                    </a>
                </li>

            <?php endif; ?>

            <li>
                <a href="/EVENT/LOG/logout.php" class="logout-btn">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Logout
                </a>
            </li>

        </ul>

    </aside>


    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- HEADER -->
        <header class="topbar">
            <h2>EventFlow | Events Page</h2>
        </header>

        <!-- SEARCH -->
        <section class="card">

            <h3>Search Events</h3>

            <input
                type="text"
                id="searchInput"
                placeholder="Search events..."
                style="width:100%; padding:10px; margin-top:10px;">

        </section>

        <!-- EVENTS TABLE -->
        <section class="card">

            <h3>Available Events</h3>

            <table class="event-table">

                <thead>

                    <tr>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Modality</th>
                        <th>Location</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Status</th>
                        <th>Description</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                <?php
                $result = $conn->query("SELECT * FROM events ORDER BY event_start ASC");

                if ($result && $result->num_rows > 0) :
                    while ($row = $result->fetch_assoc()) :

                        $now = date("Y-m-d H:i:s");

                        if ($now < $row['event_start']) {
                            $status = "Upcoming";
                            $badge = "badge-upcoming";
                        } elseif ($now <= $row['event_end']) {
                            $status = "Ongoing";
                            $badge = "badge-ongoing";
                        } else {
                            $status = "Ended";
                            $badge = "badge-ended";
                        }
                ?>

                    <tr>

                        <td><?= htmlspecialchars($row['name']) ?></td>
                        <td><?= htmlspecialchars($row['type']) ?></td>
                        <td><?= htmlspecialchars($row['modality']) ?></td>
                        <td><?= htmlspecialchars($row['location']) ?></td>

                        <td><?= date("F d, Y h:i A", strtotime($row['event_start'])) ?></td>
                        <td><?= date("F d, Y h:i A", strtotime($row['event_end'])) ?></td>

                        <td>
                            <span class="status-badge <?= $badge ?>">
                                <?= $status ?>
                            </span>
                        </td>

                        <td><?= htmlspecialchars($row['description']) ?></td>

                        <td>

                        <?php if ($user_role == "Admin" || $user_role == "event_staff") : ?>

                            <button class="btn-edit editBtn"
                                data-id="<?= $row['id'] ?>"
                                data-name="<?= htmlspecialchars($row['name']) ?>"
                                data-type="<?= $row['type'] ?>"
                                data-modality="<?= $row['modality'] ?>"
                                data-location="<?= htmlspecialchars($row['location']) ?>"
                                data-start="<?= $row['event_start'] ?>"
                                data-end="<?= $row['event_end'] ?>"
                                data-desc="<?= htmlspecialchars($row['description']) ?>">
                                Edit
                            </button>

                            <?php if ($user_role == "Admin") : ?>

                                <a class="btn-delete"
                                    href="?delete=<?= $row['id'] ?>"
                                    onclick="return confirm('Delete this event?')">
                                    Cancel
                                </a>

                            <?php endif; ?>

                        <?php else : ?>

                            <a class="btn-join"
                                href="join_event.php?id=<?= $row['id'] ?>">
                                Join
                            </a>

                        <?php endif; ?>

                        </td>

                    </tr>

                <?php
                    endwhile;
                endif;
                ?>

                </tbody>

            </table>

        </section>

        <!-- CALENDAR -->
        <section class="card">

            <h3>Calendar View</h3>

            <div id="calendar"></div>

        </section>

        <?php if ($user_role == 'Admin') : ?>

        <section class="card">

            <h3>Add New Event</h3>

            <form method="POST" class="event-form">

                <input type="text"
                    name="name"
                    placeholder="Event Name"
                    required>

                <select name="type">
                    <option>--Select Type--</option>
                    <option>Business Meeting</option>
                    <option>Seminar</option>
                    <option>Orientation</option>
                    <option>Training</option>
                    <option>Others</option>
                </select>

                <select name="modality">
                    <option>--Select Modality--</option>
                    <option>Onsite</option>
                    <option>Online</option>
                    <option>Hybrid</option>
                </select>

                <input type="text"
                    name="location"
                    placeholder="Location or Meeting Link">

                <label for="start_date">Start Time</label>
                <input type="datetime-local"
                    name="start_date"
                    required>

                <label for="end_date">End Time</label>
                <input type="datetime-local"
                    name="end_date"
                    required>

                <textarea name="description"
                    placeholder="Event Description"></textarea>

                <button type="submit"
                    name="add_event"
                    class="btn-primary">
                    Add Event
                </button>

            </form>

        </section>

        <?php endif; ?>

    </main>

</div>

<!-- EDIT EVENT MODAL -->
<div id="editModal" class="modal">

    <div class="modal-content">

        <span class="closeModal">&times;</span>

        <h3>Edit Event</h3>

        <form id="editForm" class="modal-form">

            <input type="hidden" name="id" id="edit_id">

            <div class="form-group">
                <label>Event Name</label>
                <input type="text" name="name" id="edit_name" required>
            </div>

            <div class="form-row">

                <div class="form-group">
                    <label>Event Type</label>
                    <select name="type" id="edit_type">
                        <option>Business Meeting</option>
                        <option>Seminar</option>
                        <option>Orientation</option>
                        <option>Training</option>
                        <option>Others</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Modality</label>
                    <select name="modality" id="edit_modality">
                        <option>Onsite</option>
                        <option>Online</option>
                        <option>Hybrid</option>
                    </select>
                </div>

            </div>

            <div class="form-group">
                <label>Location / Meeting Link</label>
                <input type="text" name="location" id="edit_location">
            </div>

            <div class="form-row">

                <div class="form-group">
                    <label>Start Date</label>
                    <input type="datetime-local" name="start_date" id="edit_start">
                </div>

                <div class="form-group">
                    <label>End Date</label>
                    <input type="datetime-local" name="end_date" id="edit_end">
                </div>

            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" id="edit_desc"></textarea>
            </div>

            <button type="submit" class="btn-primary modal-btn">
                <i class="fa-solid fa-check"></i> Update Event
            </button>

        </form>

    </div>

</div>

<script>

document.addEventListener('DOMContentLoaded', function () {

    var calendarEl = document.getElementById('calendar');

    var calendar = new FullCalendar.Calendar(calendarEl, {

        initialView: 'dayGridMonth',
        
        
        editable: true,

        events: [

            <?php
            $events = $conn->query("SELECT * FROM events");

            if($events && $events->num_rows > 0){
                while($row = $events->fetch_assoc()){

                    $now = date("Y-m-d H:i:s");

                    if($now < $row['event_start']){
                        $color = "#3b82f6"; // upcoming
                    }
                    elseif($now <= $row['event_end']){
                        $color = "#22c55e"; // ongoing
                    }
                    else{
                        $color = "#9ca3af"; // completed
                    }
            ?>
            {
                id:"<?= $row['id'] ?>",
                title:"<?= addslashes($row['name']) ?>",
                start:"<?= $row['event_start'] ?>",
                end:"<?= $row['event_end'] ?>",
                color:"<?= $color ?>"
            },
            <?php
                }
            }
            ?>

        ],

        eventDrop: function(info){

            fetch("events.php",{
                method:"POST",
                headers:{
                    "Content-Type":"application/x-www-form-urlencoded"
                },
                body:
                    "drag_update=1"
                    +"&id="+info.event.id
                    +"&start="+info.event.start.toISOString()
                    +"&end="+(info.event.end ? info.event.end.toISOString() : info.event.start.toISOString())
            });

        }

    });

    calendar.render();


    /* EDIT MODAL */

    const modal = document.getElementById("editModal");
    const closeBtn = document.querySelector(".closeModal");

    document.querySelectorAll(".editBtn").forEach(btn => {

        btn.onclick = () => {

            modal.classList.add("show");

            document.getElementById("edit_id").value = btn.dataset.id;
            document.getElementById("edit_name").value = btn.dataset.name;
            document.getElementById("edit_type").value = btn.dataset.type;
            document.getElementById("edit_modality").value = btn.dataset.modality;
            document.getElementById("edit_location").value = btn.dataset.location;

            document.getElementById("edit_start").value =
            btn.dataset.start.replace(" ","T");

            document.getElementById("edit_end").value =
            btn.dataset.end.replace(" ","T");

            document.getElementById("edit_desc").value = btn.dataset.desc;

        };

    });

    /* CLOSE MODAL */

    closeBtn.onclick = () => modal.classList.remove("show");

    window.onclick = (e) => {
        if(e.target === modal){
            modal.classList.remove("show");
        }
    };

    /* ESC KEY CLOSE */

    document.addEventListener("keydown", function(e){
        if(e.key === "Escape"){
            modal.classList.remove("show");
        }
    });


    /* UPDATE EVENT */

    document.getElementById("editForm").onsubmit = function(e){

        e.preventDefault();

        let data = new FormData(this);
        data.append("update_event",1);

        fetch("events.php",{
            method:"POST",
            body:data
        }).then(()=>{
            location.reload();
        });

    };


    /* LIVE SEARCH */

    document.getElementById("searchInput").addEventListener("keyup", function(){

        let filter = this.value.toLowerCase();
        let rows = document.querySelectorAll(".event-table tbody tr");

        rows.forEach(row => {

            let text = row.innerText.toLowerCase();

            row.style.display =
                text.includes(filter) ? "" : "none";

        });

    });

});

</script>

</body>
</html>