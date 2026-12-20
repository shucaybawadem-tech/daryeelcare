<?php
// pages/patient/history.php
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
        v.id AS visit_id,
        v.diagnosis,
        v.prescription,
        v.notes,
        v.created_at,
        a.appointment_date,
        a.appointment_time,
        u.full_name AS doctor_name,
        dep.name AS department_name
    FROM visits v
    INNER JOIN appointments a ON a.id = v.appointment_id
    INNER JOIN doctors d ON d.id = a.doctor_id
    INNER JOIN users u ON u.id = d.user_id
    INNER JOIN departments dep ON dep.id = d.department_id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
$stmt->execute([$patientId]);
$visits = $stmt->fetchAll();

// Load lab results for these visits in one query
$labsByVisit = [];
if ($visits) {
    $visitIds = array_column($visits, 'visit_id');
    $placeholders = implode(',', array_fill(0, count($visitIds), '?'));

    $labStmt = $pdo->prepare("
        SELECT visit_id, test_name, result, file_path, created_at
        FROM lab_results
        WHERE visit_id IN ($placeholders)
        ORDER BY created_at DESC
    ");
    $labStmt->execute($visitIds);

    foreach ($labStmt->fetchAll() as $lab) {
        $labsByVisit[$lab['visit_id']][] = $lab;
    }
}

$pageTitle = 'Medical History';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Medical History</h1>
    <a class="btn btn-light" href="my-appointments.php">My Appointments</a>
</div>

<?php if (!$visits): ?>
    <div class="card">
        <p class="muted">You don't have any recorded visits yet.</p>
    </div>
<?php else: ?>
    <?php foreach ($visits as $visit): ?>
        <div class="card">
            <h2><?= e(date('d M Y', strtotime($visit['appointment_date']))) ?> · <?= e(date('g:i A', strtotime($visit['appointment_time']))) ?></h2>
            <p class="muted">
                <b><?= e($visit['doctor_name']) ?></b> · <?= e($visit['department_name']) ?>
            </p>
            <p><b>Diagnosis:</b> <?= e($visit['diagnosis']) ?></p>
            <p><b>Prescription:</b><br><?= nl2br(e($visit['prescription'] ?: 'No prescription recorded.')) ?></p>
            <?php if (!empty($visit['notes'])): ?>
                <p><b>Doctor's Notes:</b><br><?= nl2br(e($visit['notes'])) ?></p>
            <?php endif; ?>

            <?php $visitLabs = $labsByVisit[$visit['visit_id']] ?? []; ?>
            <?php if ($visitLabs): ?>
                <h3>Lab Results</h3>
                <table class="table">
                    <tr>
                        <th>Test</th>
                        <th>Result</th>
                        <th>File</th>
                    </tr>
                    <?php foreach ($visitLabs as $lab): ?>
                        <tr>
                            <td><b><?= e($lab['test_name']) ?></b></td>
                            <td><?= e($lab['result'] ?: '—') ?></td>
                            <td>
                                <?php if ($lab['file_path']): ?>
                                    <a class="btn btn-light btn-sm"
                                       href="<?= BASE_URL ?>/uploads/<?= e($lab['file_path']) ?>"
                                       target="_blank">View file</a>
                                <?php else: ?>
                                    <span class="muted">No file</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
