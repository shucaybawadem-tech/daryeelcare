<?php
// pages/doctor/no-show.php — PART B · TASK 3
// UPDATE: mark an appointment as no_show.
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/doctor/today.php');
}
check_csrf();

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    flash('error', 'Invalid appointment selected.');
    redirect('/pages/doctor/today.php');
}

$stmt = $pdo->prepare('SELECT id FROM doctors WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$doctorId = $stmt->fetchColumn();

if (!$doctorId) {
    flash('error', 'Your doctor profile was not found.');
    redirect('/pages/doctor/today.php');
}

$stmt = $pdo->prepare("
    UPDATE appointments
    SET status = 'no_show'
    WHERE id = ? AND doctor_id = ? AND status = 'booked'
");
$stmt->execute([$id, $doctorId]);

if ($stmt->rowCount() > 0) {
    flash('success', 'Appointment marked as no-show.');
} else {
    flash('error', 'Appointment could not be updated. It may have already changed.');
}

redirect('/pages/doctor/today.php');
