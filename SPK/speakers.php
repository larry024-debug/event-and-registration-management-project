<?php
require 'event_config.php';

/* =========================
   ROLE PROTECTION
========================= */
if (
    !isset($_SESSION['user_role']) ||
    !in_array($_SESSION['user_role'], ['Admin','speaker_staff'])
) {
    header("Location: ev_login.php");
    exit();
}

$user_role = $_SESSION['user_role'];


/* =========================
   ADD SPEAKER
========================= */
if (isset($_POST['add'])) {

    $name    = $conn->real_escape_string($_POST['fullname']);
    $email   = $conn->real_escape_string($_POST['email']);
    $contact = $conn->real_escape_string($_POST['contact']);
    $bio     = $conn->real_escape_string($_POST['bio']);
    $event   = intval($_POST['event_id']);

    $photo = "";

    if (!empty($_FILES['photo']['name'])) {

        $photo = time() . "_" . $_FILES['photo']['name'];

        move_uploaded_file(
            $_FILES['photo']['tmp_name'],
            "uploads/" . $photo
        );
    }

    $stmt = $conn->prepare("
        INSERT INTO speakers
        (fullname,email,contact,bio,event_id,photo)
        VALUES (?,?,?,?,?,?)
    ");

    $stmt->bind_param(
        "ssssis",
        $name,
        $email,
        $contact,
        $bio,
        $event,
        $photo
    );

    $stmt->execute();
}

/* =========================
   UPDATE SPEAKER
========================= */
if (isset($_POST['update'])) {

    $id      = intval($_POST['id']);
    $name    = $conn->real_escape_string($_POST['fullname']);
    $email   = $conn->real_escape_string($_POST['email']);
    $contact = $conn->real_escape_string($_POST['contact']);
    $bio     = $conn->real_escape_string($_POST['bio']);
    $event   = intval($_POST['event_id']);

    $photo = $_POST['old_photo'];

    if (!empty($_FILES['photo']['name'])) {

        $photo = time() . "_" . $_FILES['photo']['name'];

        move_uploaded_file(
            $_FILES['photo']['tmp_name'],
            "uploads/" . $photo
        );
    }

    $stmt = $conn->prepare("
        UPDATE speakers
        SET fullname=?, email=?, contact=?, bio=?, event_id=?, photo=?
        WHERE id=?
    ");

    $stmt->bind_param(
        "ssssisi",
        $name,
        $email,
        $contact,
        $bio,
        $event,
        $photo,
        $id
    );

    $stmt->execute();
}

/* =========================
   DELETE SPEAKER
========================= */
if (isset($_GET['delete'])) {

    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM speakers WHERE id=$id");
}


/* =========================
   FETCH SPEAKERS
========================= */
$result = $conn->query("
    SELECT speakers.*,events.name AS event_name
    FROM speakers
    LEFT JOIN events
    ON speakers.event_id = events.id
    ORDER BY speakers.id DESC
");
?>

<!DOCTYPE html>
<html>

<head>

    <title>Speakers | EventFlow</title>

    <link rel="stylesheet" href="spk_event.css">

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"
    >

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
                
                <?php if ($user_role === "Admin"): ?>
                    <li>
                        <a href="/EVENT/EVENTS/events.php">
                            <i class="fa-solid fa-calendar"></i> Events
                        </a>
                    </li>

                    <li>
                        <a href="/EVENT/PRT/participants.php">
                            <i class="fa-solid fa-users"></i> Participants
                        </a>
                    </li>

                <?php endif; ?>

                <li>
                    <a href="speakers.php" class="active">
                        <i class="fa-solid fa-microphone"></i> Speakers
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
                <h2>EventFlow | Speakers/Hosts Directory</h2>
            </div>


            <!-- STATISTICS -->
            <div class="stats-grid">

                <div class="stat-card">

                    <h4>Total Speakers</h4>

                    <div class="stat-number">
                        <?php
                        $c = $conn->query("SELECT COUNT(*) total FROM speakers");
                        echo $c->fetch_assoc()['total'];
                        ?>
                    </div>

                </div>


                <div class="stat-card">

                    <h4>Events With Speakers</h4>

                    <div class="stat-number">
                        <?php
                        $c = $conn->query("SELECT COUNT(DISTINCT event_id) total FROM speakers");
                        echo $c->fetch_assoc()['total'];
                        ?>
                    </div>

                </div>

            </div>


            <!-- SEARCH + FILTER -->
            <div class="directory-toolbar">

                <input
                    type="text"
                    id="speakerSearch"
                    placeholder="Search speaker..."
                >

                <select id="eventFilter">

                    <option value="">All Events</option>

                    <?php
                    $events = $conn->query("SELECT id,name FROM events");

                    while ($e = $events->fetch_assoc()) {
                        echo "<option value='" . strtolower($e['name']) . "'>" . $e['name'] . "</option>";
                    }
                    ?>

                </select>

            </div>


            <!-- SPEAKER GRID -->
            <div class="speaker-grid">

                <?php while ($sp = $result->fetch_assoc()): ?>

                    <div
                        class="speaker-card"
                        data-name="<?php echo strtolower($sp['fullname']); ?>"
                        data-event="<?php echo strtolower($sp['event_name']); ?>"
                        data-bio="<?php echo htmlspecialchars($sp['bio']); ?>"
                    >

                        <div class="speaker-avatar">

                            <?php if ($sp['photo']): ?>

                                <img src="uploads/<?php echo $sp['photo']; ?>">

                            <?php else: ?>

                                <div class="avatar-placeholder">
                                    <i class="fa-solid fa-user"></i>
                                </div>

                            <?php endif; ?>

                        </div>


                        <h3><?php echo $sp['fullname']; ?></h3>

                        <span class="event-badge">
                            <?php echo $sp['event_name']; ?>
                        </span>


                        <p class="speaker-email">
                            <i class="fa-solid fa-envelope"></i>
                            <?php echo $sp['email']; ?>
                        </p>

                        <p class="speaker-contact">
                            <i class="fa-solid fa-phone"></i>
                            <?php echo $sp['contact']; ?>
                        </p>


                        <div class="speaker-actions">

                            <button class="edit-btn" onclick="openEditModal(
                                '<?php echo $sp['id']; ?>',
                                '<?php echo htmlspecialchars($sp['fullname']); ?>',
                                '<?php echo htmlspecialchars($sp['email']); ?>',
                                '<?php echo htmlspecialchars($sp['contact']); ?>',
                                '<?php echo htmlspecialchars($sp['bio']); ?>',
                                '<?php echo $sp['event_id']; ?>',
                                '<?php echo $sp['photo']; ?>')">
                                <i class="fa-solid fa-pen"></i>
                            </button>

                            <a
                                href="?delete=<?php echo $sp['id']; ?>"
                                class="delete-btn"
                                onclick="return confirm('Delete speaker?')"
                            >
                                <i class="fa-solid fa-trash"></i>
                            </a>

                            <button
                                class="view-btn"
                                onclick="openModal(this)"
                            >
                                <i class="fa-solid fa-eye"></i>
                            </button>

                        </div>

                    </div>

                <?php endwhile; ?>

            </div>


            <!-- ADD SPEAKER FORM -->
            <div class="speaker-form-panel">

                <h3>Add New Speaker</h3>

                <form method="POST" enctype="multipart/form-data">

                    <label>Full Name</label>
                    <input type="text" name="fullname" required>

                    <label>Email</label>
                    <input type="email" name="email" required>

                    <label>Contact</label>
                    <input type="text" name="contact">

                    <label>Biography</label>
                    <textarea name="bio"></textarea>

                    <label>Event</label>

                    <select name="event_id">

                        <option value="">--Select Event--</option>

                        <?php
                        $events = $conn->query("SELECT * FROM events");

                        while ($e = $events->fetch_assoc()) {
                            echo "<option value='{$e['id']}'>{$e['name']}</option>";
                        }
                        ?>

                    </select>

                    <label>Photo</label>
                    <input type="file" name="photo">

                    <button name="add" class="save-btn">
                        Save Speaker
                    </button>

                </form>

            </div>

        </div>

    </div>


    <!-- SPEAKER MODAL -->
    <div class="speaker-modal" id="speakerModal">

        <div class="modal-content">

            <span class="close-modal">&times;</span>

            <div id="modalBody"></div>

        </div>

    </div>

    <!-- EDIT SPEAKER MODAL -->
    <div class="speaker-modal" id="editSpeakerModal">

        <div class="modal-content">

            <span class="close-modal" onclick="closeEditModal()">&times;</span>

            <h3>Edit Speaker</h3>

            <form method="POST" enctype="multipart/form-data">

                <input type="hidden" name="id" id="edit_id">
                <input type="hidden" name="old_photo" id="old_photo">

                <label>Full Name</label>
                <input type="text" name="fullname" id="edit_fullname" required>

                <label>Email</label>
                <input type="email" name="email" id="edit_email" required>

                <label>Contact</label>
                <input type="text" name="contact" id="edit_contact">

                <label>Biography</label>
                <textarea name="bio" id="edit_bio"></textarea>

                <label>Event</label>
                <select name="event_id" id="edit_event">

                    <?php
                    $events = $conn->query("SELECT * FROM events");
                    while ($e = $events->fetch_assoc()) {
                    echo "<option value='{$e['id']}'>{$e['name']}</option>";
                    }
                    ?>

                </select>

                <label>Photo</label>
                <input type="file" name="photo">

                <button name="update" class="save-btn"> Update Speaker </button>

            </form>

        </div>
    </div>


<script>

/* SEARCH */
document
.getElementById("speakerSearch")
.addEventListener("keyup", function () {

    let val = this.value.toLowerCase();

    document
    .querySelectorAll(".speaker-card")
    .forEach(card => {

        card.style.display =
            card.dataset.name.includes(val)
            ? "block"
            : "none";

    });

});


/* FILTER */
document
.getElementById("eventFilter")
.addEventListener("change", function () {

    let val = this.value;

    document
    .querySelectorAll(".speaker-card")
    .forEach(card => {

        if (val === "" || card.dataset.event.includes(val)) {
            card.style.display = "block";
        } else {
            card.style.display = "none";
        }

    });

});


/* MODAL */
function openModal(btn) {

    let card = btn.closest(".speaker-card");

    let name = card.querySelector("h3").innerText;
    let email = card.querySelector(".speaker-email").innerText;
    let contact = card.querySelector(".speaker-contact").innerText;
    let event = card.querySelector(".event-badge").innerText;
    let bio = card.dataset.bio;
    let avatar = card.querySelector(".speaker-avatar").innerHTML;

    document.getElementById("modalBody").innerHTML = `
        <div class="modal-profile">

            <div class="speaker-avatar">${avatar}</div>

            <h2>${name}</h2>

            <span class="event-badge">${event}</span>

            <div class="modal-contact">
                <p><i class="fa-solid fa-envelope"></i> ${email}</p>
                <p><i class="fa-solid fa-phone"></i> ${contact}</p>
            </div>

            <div class="modal-bio-title">
                Biography
            </div>

            <div class="modal-bio">
                ${bio}
            </div>

        </div>
    `;

    document.getElementById("speakerModal").style.display = "flex";
}

document.querySelector(".close-modal").onclick = function () {

    document.getElementById("speakerModal").style.display = "none";

};

function openEditModal(id, name, email, contact, bio, event, photo){

    document.getElementById("edit_id").value = id;
    document.getElementById("edit_fullname").value = name;
    document.getElementById("edit_email").value = email;
    document.getElementById("edit_contact").value = contact;
    document.getElementById("edit_bio").value = bio;
    document.getElementById("edit_event").value = event;
    document.getElementById("old_photo").value = photo;

    document.getElementById("editSpeakerModal").style.display = "flex";

}

function closeEditModal(){

    document.getElementById("editSpeakerModal").style.display = "none";

}

</script>

</body>
</html>
