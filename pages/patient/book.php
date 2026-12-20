<?php
// pages/patient/book.php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('patient');

$pageTitle = 'Book Appointment';

$stmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$patientId = $stmt->fetchColumn();

if (!$patientId) {
    flash('error', 'Your patient profile was not found. Please contact the administrator.');
    redirect('/pages/patient/my-appointments.php');
}

$departments = $pdo->query("
    SELECT id, name
    FROM departments
    WHERE is_active = 1
    ORDER BY name
")->fetchAll();

$departmentId = $_GET['department_id'] ?? $_POST['department_id'] ?? '';
$doctorId = $_GET['doctor_id'] ?? $_POST['doctor_id'] ?? '';
$date = $_GET['appointment_date'] ?? $_POST['appointment_date'] ?? '';

$doctors = [];
if ($departmentId !== '') {
    $stmt = $pdo->prepare("
        SELECT d.id, u.full_name
        FROM doctors d
        INNER JOIN users u ON u.id = d.user_id
        WHERE d.department_id = ? AND u.is_active = 1
        ORDER BY u.full_name
    ");
    $stmt->execute([$departmentId]);
    $doctors = $stmt->fetchAll();
}

$errors = [];
$freeTimes = [];
$showTimes = false;

$today = date('Y-m-d');
$maximumDate = date('Y-m-d', strtotime('+30 days'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $reason = trim($_POST['reason'] ?? '');
    $selectedTime = trim($_POST['appointment_time'] ?? '');

    $departmentCheck = filter_var($departmentId, FILTER_VALIDATE_INT);
    $doctorCheck = filter_var($doctorId, FILTER_VALIDATE_INT);

    if (!$departmentCheck) {
        $errors[] = 'Please select a department.';
    }

    if (!$doctorCheck) {
        $errors[] = 'Please select a doctor.';
    }

    if (!$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $errors[] = 'Please select a valid appointment date.';
    } else {
        $dateObject = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$dateObject || $dateObject->format('Y-m-d') !== $date) {
            $errors[] = 'Please select a valid appointment date.';
        } elseif ($date <= $today || $date > $maximumDate) {
            $errors[] = 'Appointments must be booked for a future date within the next 30 days.';
        }
    }

    if (strlen($reason) > 255) {
        $errors[] = 'The reason must not exceed 255 characters.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare("
            SELECT d.id
            FROM doctors d
            INNER JOIN users u ON u.id = d.user_id
            INNER JOIN departments dep ON dep.id = d.department_id
            WHERE d.id = ? AND d.department_id = ? AND u.is_active = 1 AND dep.is_active = 1
        ");
        $stmt->execute([$doctorCheck, $departmentCheck]);

        if (!$stmt->fetchColumn()) {
            $errors[] = 'The selected doctor is not available in that department.';
        }
    }

    if (!$errors) {
        $day = (int) date('N', strtotime($date));

        $stmt = $pdo->prepare("
            SELECT start_time, end_time, slot_minutes
            FROM doctor_schedules
            WHERE doctor_id = ? AND day_of_week = ?
        ");
        $stmt->execute([$doctorCheck, $day]);
        $schedule = $stmt->fetch();

        if (!$schedule) {
            $errors[] = 'This doctor does not work on the selected day.';
        } else {
            $start = strtotime($schedule['start_time']);
            $end = strtotime($schedule['end_time']);
            $slotSeconds = (int) $schedule['slot_minutes'] * 60;

            $validSlot = false;

            if ($selectedTime && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $selectedTime)) {
                for ($time = $start; $time < $end; $time += $slotSeconds) {
                    if (date('H:i', $time) === $selectedTime) {
                        $validSlot = true;
                        break;
                    }
                }
            }

            if (!$validSlot) {
                $errors[] = 'Please choose a valid time from the available slots.';
            }

            if ($validSlot) {
                $stmt = $pdo->prepare("
                    SELECT id
                    FROM appointments
                    WHERE doctor_id = ?
                      AND appointment_date = ?
                      AND appointment_time = ?
                      AND slot_active = 1
                ");
                $stmt->execute([$doctorCheck, $date, $selectedTime]);

                if ($stmt->fetch()) {
                    $errors[] = 'That time has just been booked. Please choose another time.';
                }
            }
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO appointments
                    (patient_id, doctor_id, appointment_date, appointment_time, reason, status, slot_active)
                VALUES (?, ?, ?, ?, ?, 'booked', 1)
            ");

            $stmt->execute([
                $patientId,
                $doctorCheck,
                $date,
                $selectedTime,
                $reason !== '' ? $reason : null
            ]);

            flash('success', 'Your appointment has been booked successfully.');
            redirect('/pages/patient/my-appointments.php');

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'That appointment time is no longer available. Please select another time.';
            } else {
                throw $e;
            }
        }
    }

    $showTimes = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['show_times'])) {
    $showTimes = true;
}

if ($showTimes && !$errors) {
    $doctorCheck = filter_var($doctorId, FILTER_VALIDATE_INT);

    if (!$doctorCheck || !$date) {
        $errors[] = 'Please select a department, doctor and date first.';
    } elseif ($date <= $today || $date > $maximumDate) {
        $errors[] = 'Choose a future date within the next 30 days.';
    } else {
        $day = (int) date('N', strtotime($date));

        $stmt = $pdo->prepare("
            SELECT start_time, end_time, slot_minutes
            FROM doctor_schedules
            WHERE doctor_id = ? AND day_of_week = ?
        ");
        $stmt->execute([$doctorCheck, $day]);
        $schedule = $stmt->fetch();

        if (!$schedule) {
            $errors[] = 'This doctor does not work on the selected day.';
        } else {
            $stmt = $pdo->prepare("
                SELECT appointment_time
                FROM appointments
                WHERE doctor_id = ?
                  AND appointment_date = ?
                  AND slot_active = 1
            ");
            $stmt->execute([$doctorCheck, $date]);

            $taken = array_map(
                fn($time) => substr($time, 0, 5),
                $stmt->fetchAll(PDO::FETCH_COLUMN)
            );

            $start = strtotime($schedule['start_time']);
            $end = strtotime($schedule['end_time']);
            $slotSeconds = (int) $schedule['slot_minutes'] * 60;

            for ($time = $start; $time < $end; $time += $slotSeconds) {
                $slot = date('H:i', $time);

                if (!in_array($slot, $taken, true)) {
                    $freeTimes[] = $slot;
                }
            }

            if (!$freeTimes) {
                $errors[] = 'No available times remain for this date.';
            }
        }
    }
}

require __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <h1>Book an Appointment</h1>
    <p>Choose a department, doctor and date to find an available time.</p>
</div>

<div class="card">
    <?php if ($errors): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="get">
        <label>
            Department
            <select name="department_id" required onchange="this.form.submit()">
                <option value="">Choose a department</option>
                <?php foreach ($departments as $department): ?>
                    <option value="<?= e($department['id']) ?>"
                        <?= (string)$departmentId === (string)$department['id'] ? 'selected' : '' ?>>
                        <?= e($department['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Doctor
            <select name="doctor_id" required>
                <option value="">Choose a doctor</option>
                <?php foreach ($doctors as $doctor): ?>
                    <option value="<?= e($doctor['id']) ?>"
                        <?= (string)$doctorId === (string)$doctor['id'] ? 'selected' : '' ?>>
                        <?= e($doctor['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Appointment Date
            <input type="date" name="appointment_date"
                min="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>"
                max="<?= e($maximumDate) ?>"
                value="<?= e($date) ?>" required>
        </label>

        <button type="submit" name="show_times" value="1" class="btn btn-primary">
            Show Available Times
        </button>
    </form>
</div>

<?php if ($showTimes && $freeTimes): ?>
    <div class="card">
        <h2>Available Times</h2>

        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="department_id" value="<?= e($departmentId) ?>">
            <input type="hidden" name="doctor_id" value="<?= e($doctorId) ?>">
            <input type="hidden" name="appointment_date" value="<?= e($date) ?>">

            <?php foreach ($freeTimes as $time): ?>
                <label>
                    <input type="radio" name="appointment_time"
                        value="<?= e($time) ?>" required>
                    <?= e(date('g:i A', strtotime($time))) ?>
                </label>
            <?php endforeach; ?>

            <label>
                Reason for Appointment
                <input type="text" name="reason" maxlength="255"
                    placeholder="Briefly describe why you need an appointment">
            </label>

            <button type="submit" class="btn btn-primary">
                Confirm Booking
            </button>
        </form>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
