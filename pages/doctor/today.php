<?php
// pages/doctor/today.php — PART B · TASK 3
// READ: today's appointments of this doctor.
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

$stmt = $pdo->prepare('SELECT id FROM doctors WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$doctorId = $stmt->fetchColumn();

if (!$doctorId) {
    flash('error', 'Your doctor profile was not found. Please contact the administrator.');
    redirect('/pages/doctor/dashboard.php');
}

$stmt = $pdo->prepare("
    SELECT
        a.id,
        a.patient_id,
        a.appointment_time,
        a.reason,
        a.status,
        u.full_name AS patient_name,
        v.id AS visit_id
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN users u ON u.id = p.user_id
    LEFT JOIN visits v ON v.appointment_id = a.id
    WHERE a.doctor_id = ?
      AND a.appointment_date = CURDATE()
    ORDER BY a.appointment_time ASC
");
$stmt->execute([$doctorId]);
$appointments = $stmt->fetchAll();

$pageTitle = "Today's appointments";
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Today's appointments</h1>
    <span class="chip"><i class="icon ic-calendar"></i> <?= date('l, j F Y') ?></span>
</div>

<table class="table">
    <tr>
        <th>Time</th>
        <th>Patient</th>
        <th>Reason</th>
        <th>Status</th>
        <th></th>
    </tr>
    <?php foreach ($appointments as $a): ?>
        <tr>
            <td><b><?= e(date('g:i A', strtotime($a['appointment_time']))) ?></b></td>
            <td><?= e($a['patient_name']) ?></td>
            <td><?= e($a['reason'] ?: '—') ?></td>
            <td>
                <?php if (in_array($a['status'], ['booked', 'completed'], true)): ?>
                    <span class="status on"><?= e(ucwords(str_replace('_', ' ', $a['status']))) ?></span>
                <?php else: ?>
                    <span class="status off"><?= e(ucwords(str_replace('_', ' ', $a['status']))) ?></span>
                <?php endif; ?>
            </td>
            <td class="row-actions">
                <?php if ($a['status'] === 'booked'): ?>
                    <a class="btn btn-primary btn-sm"
                       href="visit.php?appointment=<?= (int) $a['id'] ?>">Record visit</a>
                    <form method="post" action="no-show.php" class="inline"
                          onsubmit="return confirm('Mark this appointment as no-show?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                        <button type="submit" class="btn btn-light btn-sm">No-show</button>
                    </form>
                <?php elseif ($a['status'] === 'completed' && !empty($a['visit_id'])): ?>
                    <a class="btn btn-light btn-sm"
                       href="lab-result.php?visit=<?= (int) $a['visit_id'] ?>">Lab result</a>
                <?php endif; ?>
                <a class="btn btn-light btn-sm"
                   href="history.php?patient=<?= (int) $a['patient_id'] ?>">History</a>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$appointments): ?>
        <tr><td colspan="5" class="muted">No appointments scheduled for today.</td></tr>
    <?php endif; ?>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
