<?php 
require 'event_config.php';

/* ================= ROLE CHECK ================= */
if (!isset($_SESSION['user_role']) || 
   !in_array($_SESSION['user_role'], ['Admin', 'client_staff'])) {
    header("Location: ev_login.php");
    exit();
}

$user_role = $_SESSION['user_role'];

/* ================= ADD ================= */
if (isset($_POST['add'])) {
    $stmt = $conn->prepare("INSERT INTO participants(fullname,email,event_id) VALUES(?,?,?)");
    $stmt->bind_param("ssi", $_POST['fullname'], $_POST['email'], $_POST['event_id']);
    $stmt->execute();
}

/* ================= DELETE ================= */
if (isset($_GET['delete'])) {
    $stmt = $conn->prepare("DELETE FROM participants WHERE id=?");
    $stmt->bind_param("i", $_GET['delete']);
    $stmt->execute();
}

/* ================= UPDATE ================= */
if (isset($_POST['update'])) {
    $stmt = $conn->prepare("UPDATE participants SET fullname=?, email=? WHERE id=?");
    $stmt->bind_param("ssi", $_POST['fullname'], $_POST['email'], $_POST['id']);
    $stmt->execute();
}

/* ================= FETCH PARTICIPANTS ================= */
$result = $conn->query("
    SELECT participants.*, events.name AS event_name
    FROM participants
    LEFT JOIN events ON participants.event_id = events.id
    ORDER BY participants.id DESC
");

/* ================= STATS ================= */
$totalParticipants = $conn->query("SELECT COUNT(*) as total FROM participants")
                          ->fetch_assoc()['total'];

$totalEvents = $conn->query("SELECT COUNT(*) as total FROM events")
                    ->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Participants | EventFlow</title>
    <link rel="stylesheet" href="prt_event.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<div class="admin-wrapper">

    <!-- SIDEBAR -->
    <div class="sidebar">
        <h2>EventFlow</h2>
        <ul>

            <li>
                <a href="/EVENT/ADMIN/admin_panel.php">
                    <i class="fa-solid fa-chart-line"></i> Dashboard
                </a>
            </li>

            <li>
                <a href="/EVENT/EVENTS/events.php">
                    <i class="fa-solid fa-calendar"></i> Events
                </a>
            </li>    

            <?php if ($user_role === "Admin") : ?>
                <li>
                    <a href="/EVENT/PRT/participants.php" class="active">
                        <i class="fa-solid fa-users"></i> Participants
                    </a>
                </li>

                <li>
                    <a href="/EVENT/SPK/speakers.php">
                        <i class="fa-solid fa-microphone"></i> Speakers
                    </a>
                </li>
            <?php endif; ?>

            <li>
                <a href="/EVENT/LOG/logout.php" class="logout-btn">
                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                </a>
            </li>

        </ul>
    </div>

    <!-- MAIN -->
    <div class="main-content">

        <!-- TOPBAR -->
        <div class="topbar">
            <h2>EventFlow | Participants/Client List</h2>
        </div>

        <!-- STATS -->
        <div class="stats-grid">
            <div class="stat-card">
                <h4>Total Participants</h4>
                <div class="stat-number" data-target="<?php echo $totalParticipants; ?>">0</div>
            </div>

            <div class="stat-card">
                <h4>Total Events</h4>
                <div class="stat-number" data-target="<?php echo $totalEvents; ?>">0</div>
            </div>
        </div>

        <!-- SEARCH -->
        <div class="search-box">
            <input 
                type="text" 
                id="participantSearch"
                placeholder="Search participant..."
            >
        </div>
        
        <!-- TABLE -->
        <div class="table-box">
            <h3>Participants List</h3>
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Event</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>

                <?php while($row = $result->fetch_assoc()): ?>
                    <tr 
                    data-name="<?php echo strtolower($row['fullname']); ?>"
                    data-email="<?php echo strtolower($row['email']); ?>"
                    >
                        

                        <td><?php echo htmlspecialchars($row['fullname']); ?></td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td><?php echo htmlspecialchars($row['event_name']); ?></td>
                        <td>
                            <button class="action-btn edit-btn"
                                onclick="openEdit(
                                    '<?php echo $row['id']; ?>',
                                    '<?php echo addslashes($row['fullname']); ?>',
                                    '<?php echo addslashes($row['email']); ?>'
                                )">
                                Edit
                            </button>

                            <a class="action-btn delete-btn"
                               href="?delete=<?php echo $row['id']; ?>"
                               onclick="return confirm('Delete this participant?')">
                               Delete
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>

                </tbody>
            </table>
        </div>

        <!-- ADD FORM -->
        <div class="table-box" style="margin-bottom:30px;">
            <h3>Add Participant</h3>
            <form method="POST">
                <input type="text" name="fullname" placeholder="Full Name" required>
                <input type="email" name="email" placeholder="Email" required>

                <select name="event_id" required>
                    
                    <option value="">--Select Event--</option>

                    <?php
                        $events = $conn->query("SELECT * FROM events");
                        while($e = $events->fetch_assoc()){
                            echo "<option value='{$e['id']}'>{$e['name']}</option>";
                        }
                    ?>
                </select>

                <button name="add">Add Participant</button>
            </form>
        </div>
    </div>
</div>

<!-- EDIT MODAL -->
<div class="modal" id="editModal">
  <div class="modal-content">
    <h3>Edit Participant</h3>
    <form method="POST">
        <input type="hidden" name="id" id="edit_id">
        <input type="text" name="fullname" id="edit_name" required>
        <input type="email" name="email" id="edit_email" required>
        <button name="update">Update</button>
        <button type="button" onclick="closeModal()">Cancel</button>
    </form>
  </div>
</div>

<!-- COUNTER SCRIPT -->
<script>
const counters = document.querySelectorAll(".stat-number");

counters.forEach(counter => {
    const update = () => {
        const target = +counter.getAttribute("data-target");
        const current = +counter.innerText;
        const increment = target / 40;

        if(current < target){
            counter.innerText = Math.ceil(current + increment);
            setTimeout(update, 30);
        } else {
            counter.innerText = target;
        }
    };
    update();
});
</script>

<!-- MODAL SCRIPT -->
<script>
function openEdit(id,name,email){
    document.getElementById("editModal").style.display="flex";
    document.getElementById("edit_id").value=id;
    document.getElementById("edit_name").value=name;
    document.getElementById("edit_email").value=email;
}

function closeModal(){
    document.getElementById("editModal").style.display="none";
}

/* PARTICIPANT SEARCH */
document
.getElementById("participantSearch")
.addEventListener("keyup", function () {

    let val = this.value.toLowerCase();

    document
    .querySelectorAll("tbody tr")
    .forEach(row => {

        let name = row.dataset.name;
        let email = row.dataset.email;

        if(name.includes(val) || email.includes(val)){
            row.style.display = "";
        } else {
            row.style.display = "none";
        }

    });

});
</script>

</body>
</html>
