<?php
// pages/doctor/history.php — PART B · TASK 3
// READ: the past visits of one patient (history.php?patient=...).
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

$stmt = $pdo->prepare('SELECT id FROM doctors WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$doctorId = $stmt->fetchColumn();

if (!$doctorId) {
    flash('error', 'Your doctor profile was not found.');
    redirect('/pages/doctor/today.php');
}

$patientId = filter_var($_GET['patient'] ?? '', FILTER_VALIDATE_INT);

if (!$patientId || $patientId < 1) {
    flash('error', 'Invalid patient selected.');
    redirect('/pages/doctor/today.php');
}

// Only allow viewing patients who have at least one appointment with THIS doctor
$stmt = $pdo->prepare("
    SELECT id FROM appointments
    WHERE patient_id = ? AND doctor_id = ?
    LIMIT 1
");
$stmt->execute([$patientId, $doctorId]);
if (!$stmt->fetch()) {
    flash('error', 'You do not have permission to view this patient\'s history.');
    redirect('/pages/doctor/today.php');
}

$stmt = $pdo->prepare("
    SELECT u.full_name
    FROM patients p
    JOIN users u ON u.id = p.user_id
    WHERE p.id = ?
");
$stmt->execute([$patientId]);
$patientName = $stmt->fetchColumn() ?: 'Patient';

$stmt = $pdo->prepare("
    SELECT
        a.appointment_date,
        a.appointment_time,
        v.diagnosis,
        v.prescription,
        v.notes,
        u.full_name AS doctor_name
    FROM visits v
    JOIN appointments a ON a.id = v.appointment_id
    JOIN doctors d ON d.id = a.doctor_id
    JOIN users u ON u.id = d.user_id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
$stmt->execute([$patientId]);
$visits = $stmt->fetchAll();

$pageTitle = 'Patient history';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>History: <?= e($patientName) ?></h1>
    <a class="btn btn-light" href="today.php">Back to Today</a>
</div>

<table class="table">
    <tr>
        <th>Date</th>
        <th>Doctor</th>
        <th>Diagnosis</th>
        <th>Prescription</th>
        <th>Notes</th>
    </tr>
    <?php foreach ($visits as $visit): ?>
        <tr>
            <td>
                <b><?= e(date('d M Y', strtotime($visit['appointment_date']))) ?></b><br>
                <span class="muted"><?= e(date('g:i A', strtotime($visit['appointment_time']))) ?></span>
            </td>
            <td><?= e($visit['doctor_name']) ?></td>
            <td><?= e($visit['diagnosis']) ?></td>
            <td><?= nl2br(e($visit['prescription'] ?: '—')) ?></td>
            <td><?= nl2br(e($visit['notes'] ?: '—')) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$visits): ?>
        <tr><td colspan="5" class="muted">No past visits recorded for this patient yet.</td></tr>
    <?php endif; ?>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
