<?php
require 'event_config.php';

$allowed_roles = ['speaker_staff', 'speaker'];

if (!isset($_SESSION['user_role']) || !in_array($_SESSION['user_role'], $allowed_roles)) {
    header("Location: ev_login.php");
    exit();
}

/* ================= FETCH SPEAKERS ================= */
$result = $conn->query("
    SELECT speakers.*, events.name AS event_name
    FROM speakers
    LEFT JOIN events
    ON speakers.event_id = events.id
    ORDER BY speakers.id DESC
");
?>

<!DOCTYPE html>
<html>

<head>

    <title>Speaker Staff Dashboard</title>

    <link rel="stylesheet" href="spk_event.css">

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
                <a href="speaker_staff.php" class="active">
                    <i class="fa-solid fa-chart-line"></i> Dashboard
                </a>
            </li>

            <li>
                <a href="/EVENT/SPK/spk_staff.php">
                    <i class="fa-solid fa-microphone"></i> Manage Speakers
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
            <h1>Speaker Staff Dashboard</h1>
        </div>


        <!-- STATISTICS -->
        <div class="stats-grid">

            <div class="stat-card">

                <a href="/EVENT/SPK/spk_staff.php">
                    <i class="fa-solid fa-microphone"></i>
                    <h4>Total Speakers</h4>
                </a>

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

    </div>

</div>


<!-- SPEAKER MODAL -->
<div class="speaker-modal" id="speakerModal">

    <div class="modal-content">

        <span class="close-modal">&times;</span>

        <div id="modalBody"></div>

    </div>

</div>


<script>

/* VIEW MODAL */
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

</script>

</body>
</html>