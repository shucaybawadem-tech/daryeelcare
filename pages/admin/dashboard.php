<?php
// pages/admin/dashboard.php — only a logged-in admin can open this page
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');            // authorisation: check the role on EVERY private page

$user = current_user();

$todayAppointments = (int) $pdo->query("
    SELECT COUNT(*) FROM appointments
    WHERE appointment_date = CURDATE()
")->fetchColumn();

$todayVisits = (int) $pdo->query("
    SELECT COUNT(*)
    FROM visits v
    JOIN appointments a ON a.id = v.appointment_id
    WHERE a.appointment_date = CURDATE()
")->fetchColumn();

$todayNoShows = (int) $pdo->query("
    SELECT COUNT(*) FROM appointments
    WHERE appointment_date = CURDATE()
      AND status = 'no_show'
")->fetchColumn();

$pageTitle = 'Admin dashboard';
require __DIR__ . '/../../includes/header.php';
?>
<section class="welcome">
    <div>
        <p class="eyebrow">Admin dashboard</p>
        <h1>Welcome, <?= e($user['name']) ?></h1>
        <p>You are logged in as <b>admin</b>. Manage the clinic below.</p>
    </div>
    <span class="chip"><i class="icon ic-calendar"></i> <?= date('l, j F Y') ?></span>
</section>

<div class="section section-head"><h2>Today in numbers</h2></div>
<div class="tiles">
    <div class="tile">
        <span class="icon-box"><i class="icon ic-calendar"></i></span>
        <b><?= $todayAppointments ?></b><span>Appointments today</span>
    </div>
    <div class="tile">
        <span class="icon-box"><i class="icon ic-clipboard"></i></span>
        <b><?= $todayVisits ?></b><span>Visits recorded today</span>
    </div>
    <div class="tile">
        <span class="icon-box"><i class="icon ic-chart"></i></span>
        <b><?= $todayNoShows ?></b><span>No-shows today</span>
    </div>
</div>

<div class="section section-head"><h2>Manage the clinic</h2></div>
<div class="tiles">
    <a class="tile" href="<?= BASE_URL ?>/pages/admin/departments/index.php">
        <span class="icon-box"><i class="icon ic-building"></i></span>
        <b>Departments</b><span>Add and edit clinic sections</span><em>Open</em>
    </a>
    <a class="tile" href="<?= BASE_URL ?>/pages/admin/doctors/index.php">
        <span class="icon-box"><i class="icon ic-users"></i></span>
        <b>Doctors</b><span>Add, edit and deactivate doctors</span><em>Open</em>
    </a>
    <a class="tile" href="<?= BASE_URL ?>/pages/admin/schedules/index.php">
        <span class="icon-box"><i class="icon ic-clock"></i></span>
        <b>Schedules</b><span>Working days and hours</span><em>Open</em>
    </a>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
