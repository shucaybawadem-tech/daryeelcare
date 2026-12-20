<?php
// pages/doctor/lab-result.php — PART B · TASK 5
// CREATE: add a lab test to a visit (lab-result.php?visit=...).
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

$stmt = $pdo->prepare('SELECT id FROM doctors WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$doctorId = $stmt->fetchColumn();

if (!$doctorId) {
    flash('error', 'Your doctor profile was not found. Please contact the administrator.');
    redirect('/pages/doctor/today.php');
}

$visitId = filter_var($_GET['visit'] ?? $_POST['visit_id'] ?? '', FILTER_VALIDATE_INT);

if (!$visitId) {
    flash('error', 'Invalid visit selected.');
    redirect('/pages/doctor/today.php');
}
if ($visitId < 1) {
    flash('error', 'Invalid visit selected.');
    redirect('/pages/doctor/today.php');
}

$stmt = $pdo->prepare("
    SELECT
        v.id,
        v.diagnosis,
        a.appointment_date,
        a.appointment_time,
        u.full_name AS patient_name
    FROM visits v
    JOIN appointments a ON a.id = v.appointment_id
    JOIN patients p ON p.id = a.patient_id
    JOIN users u ON u.id = p.user_id
    WHERE v.id = ? AND a.doctor_id = ?
");
$stmt->execute([$visitId, $doctorId]);
$visit = $stmt->fetch();

if (!$visit) {
    flash('error', 'Visit not found or you do not have access to it.');
    redirect('/pages/doctor/today.php');
}

$errors = [];
$old = [
    'test_name' => '',
    'result' => '',
];

$allowedTypes = [
    'application/pdf' => 'pdf',
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
];
$maxSize = 5 * 1024 * 1024; // 5 MB

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $old['test_name'] = trim($_POST['test_name'] ?? '');
    $old['result'] = trim($_POST['result'] ?? '');

    if ($old['test_name'] === '') {
        $errors[] = 'Please enter the test name.';
    } elseif (mb_strlen($old['test_name']) > 100) {
        $errors[] = 'Test name must not exceed 100 characters.';
    }

    if (mb_strlen($old['result']) > 255) {
        $errors[] = 'Result must not exceed 255 characters.';
    }

    $storedFileName = null;
    $hasFile = isset($_FILES['lab_file']) && $_FILES['lab_file']['error'] !== UPLOAD_ERR_NO_FILE;

    if ($hasFile) {
        $file = $_FILES['lab_file'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The file could not be uploaded. Please try again.';
        } elseif ($file['size'] > $maxSize) {
            $errors[] = 'The file must be 5 MB or smaller.';
        } else {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            if (!array_key_exists($mime, $allowedTypes)) {
                $errors[] = 'Only PDF, JPG, and PNG files are allowed.';
            } else {
                $uploadDir = __DIR__ . '/../../uploads';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $storedFileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];
                $destination = $uploadDir . '/' . $storedFileName;

                if (!move_uploaded_file($file['tmp_name'], $destination)) {
                    $errors[] = 'Could not save the uploaded file.';
                    $storedFileName = null;
                }
            }
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare("
            INSERT INTO lab_results (visit_id, test_name, result, file_path)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $visitId,
            $old['test_name'],
            $old['result'] !== '' ? $old['result'] : null,
            $storedFileName,
        ]);

        flash('success', 'Lab result added successfully.');
        redirect('/pages/doctor/lab-result.php?visit=' . $visitId);
    } elseif ($storedFileName !== null) {
        $oldPath = __DIR__ . '/../../uploads/' . $storedFileName;
        if (is_file($oldPath)) {
            unlink($oldPath);
        }
    }
}

$stmt = $pdo->prepare("
    SELECT id, test_name, result, file_path, created_at
    FROM lab_results
    WHERE visit_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$visitId]);
$labs = $stmt->fetchAll();

$pageTitle = 'Lab results';
require __DIR__ . '/../../includes/header.php';
?>
<div class="card form-card">
    <h1>Add lab result</h1>
    <p class="muted">
        <b><?= e($visit['patient_name']) ?></b> ·
        <?= e(date('d M Y', strtotime($visit['appointment_date']))) ?> ·
        Diagnosis: <?= e($visit['diagnosis']) ?>
    </p>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="visit_id" value="<?= (int) $visitId ?>">

        <label>Test name
            <input name="test_name" maxlength="100" value="<?= e($old['test_name']) ?>"
                   placeholder="e.g. Malaria RDT, Complete Blood Count" required>
        </label>

        <label>Result
            <input name="result" maxlength="255" value="<?= e($old['result']) ?>"
                   placeholder="e.g. Negative / Normal (optional)">
        </label>

        <label>Lab file (optional — PDF, JPG, or PNG, max 5 MB)
            <input type="file" name="lab_file" accept=".pdf,.jpg,.jpeg,.png">
        </label>

        <button type="submit" class="btn btn-primary">Save lab result</button>
        <a class="btn btn-light" href="today.php">Back to Today</a>
    </form>
</div>

<div class="section section-head"><h2>Saved lab results</h2></div>
<table class="table">
    <tr>
        <th>Test</th>
        <th>Result</th>
        <th>File</th>
        <th>Added</th>
    </tr>
    <?php foreach ($labs as $lab): ?>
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
            <td class="muted"><?= e(date('d M Y, g:i A', strtotime($lab['created_at']))) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$labs): ?>
        <tr><td colspan="4" class="muted">No lab results added to this visit yet.</td></tr>
    <?php endif; ?>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
