<?php
// pages/patient/my-appointments.php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('patient');

$stmt = $pdo->prepare('SELECT id FROM patients WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$patientId = $stmt->fetchColumn();

if (!$patientId) {
    flash('error', 'Your patient profile was not found.');
    redirect('/index.php');
}

$stmt = $pdo->prepare("
    SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        a.reason,
        a.status,
        u.full_name AS doctor_name,
        dep.name AS department_name
    FROM appointments a
    INNER JOIN doctors d ON d.id = a.doctor_id
    INNER JOIN users u ON u.id = d.user_id
    INNER JOIN departments dep ON dep.id = d.department_id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
$stmt->execute([$patientId]);
$appointments = $stmt->fetchAll();

$pageTitle = 'My Appointments';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>My Appointments</h1>
    <a href="<?= BASE_URL ?>/pages/patient/book.php" class="btn btn-primary">+ Book Appointment</a>
</div>

<table class="table">
    <tr>
        <th>Doctor</th>
        <th>Department</th>
        <th>Date</th>
        <th>Time</th>
        <th>Reason</th>
        <th>Status</th>
        <th></th>
    </tr>
    <?php foreach ($appointments as $appointment): ?>
        <?php
        $appointmentDateTime = strtotime(
            $appointment['appointment_date'] . ' ' . $appointment['appointment_time']
        );
        $canCancel = $appointment['status'] === 'booked' && $appointmentDateTime > time();
        ?>
        <tr>
            <td><b><?= e($appointment['doctor_name']) ?></b></td>
            <td><?= e($appointment['department_name']) ?></td>
            <td><?= e(date('d M Y', strtotime($appointment['appointment_date']))) ?></td>
            <td><?= e(date('g:i A', strtotime($appointment['appointment_time']))) ?></td>
            <td><?= e($appointment['reason'] ?: '—') ?></td>
            <td>
                <?php if (in_array($appointment['status'], ['booked', 'completed'], true)): ?>
                    <span class="status on"><?= e(ucwords(str_replace('_', ' ', $appointment['status']))) ?></span>
                <?php else: ?>
                    <span class="status off"><?= e(ucwords(str_replace('_', ' ', $appointment['status']))) ?></span>
                <?php endif; ?>
            </td>
            <td class="row-actions">
                <?php if ($canCancel): ?>
                    <a class="btn btn-light btn-sm"
                       href="<?= BASE_URL ?>/pages/patient/cancel.php?id=<?= (int) $appointment['id'] ?>">
                        Cancel
                    </a>
                <?php else: ?>
                    <span class="muted">—</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$appointments): ?>
        <tr><td colspan="7" class="muted">You have no appointments yet. Click "+ Book Appointment".</td></tr>
    <?php endif; ?>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
