<?php
require_once 'includes/auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $medicine_id = (int) $_POST['medicine_id'];
    $time = $_POST['reminder_time'];
    $start = $_POST['start_date'];
    $end = $_POST['end_date'];

    // Check that this medicine belongs to the logged-in user
    $stmt = $pdo->prepare("SELECT medicine_id FROM medicines WHERE medicine_id = ? AND user_id = ?");
    $stmt->execute([$medicine_id, $user_id]);

    if (!$stmt->fetch()) {
        $error = 'Please select one of your medicines.';
    } elseif ($time == '' || $start == '') {
        $error = 'Reminder time and start date are required.';
    } elseif ($end != '' && $end < $start) {
        $error = 'End date cannot be before start date.';
    } else {
        // Same medicine + same time = duplicate
        $stmt = $pdo->prepare("SELECT schedule_id FROM schedules WHERE medicine_id = ? AND reminder_time = ?");
        $stmt->execute([$medicine_id, $time]);

        if ($stmt->fetch()) {
            $error = 'This medicine already has a schedule at that time.';
        } else {
            // An empty end date is saved as NULL (means "no end")
            if ($end == '') {
                $end = null;
            }
            $stmt = $pdo->prepare(
                "INSERT INTO schedules (medicine_id, reminder_time, start_date, end_date, created_at)
                 VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$medicine_id, $time, $start, $end, date('Y-m-d H:i:s')]);

            $_SESSION['message'] = 'Schedule added.';
            header('Location: schedules.php');
            exit;
        }
    }
}

// Delete a schedule (link has ?delete=ID)
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare(
        "DELETE s FROM schedules s
         JOIN medicines m ON m.medicine_id = s.medicine_id
         WHERE s.schedule_id = ? AND m.user_id = ?");
    $stmt->execute([(int) $_GET['delete'], $user_id]);

    $_SESSION['message'] = 'Schedule deleted.';
    header('Location: schedules.php');
    exit;
}

// Medicines for the drop-down list
$stmt = $pdo->prepare("SELECT medicine_id, medicine_name, dosage FROM medicines WHERE user_id = ? ORDER BY medicine_name");
$stmt->execute([$user_id]);
$medicines = $stmt->fetchAll();

// All schedules of this user
$stmt = $pdo->prepare(
    "SELECT s.*, m.medicine_name, m.dosage
     FROM schedules s
     JOIN medicines m ON m.medicine_id = s.medicine_id
     WHERE m.user_id = ?
     ORDER BY m.medicine_name, s.reminder_time");
$stmt->execute([$user_id]);
$schedules = $stmt->fetchAll();

$page_title = 'Schedules';
include 'includes/header.php';
?>
<h1 class="h3 mb-3">Schedules</h1>

<?php if ($error != '') { ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php } ?>

<div class="card mb-3">
    <div class="card-body">
        <?php if (count($medicines) == 0) { ?>
            <p class="mb-0">First <a href="add_medicine.php">add a medicine</a>.</p>
        <?php } else { ?>
            <p class="text-muted">For a medicine taken twice a day, add two schedules (one for each time). Reminders repeat every day.</p>
            <form method="post" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Medicine</label>
                    <select name="medicine_id" class="form-select" required>
                        <?php foreach ($medicines as $row) { ?>
                            <option value="<?= $row['medicine_id'] ?>"><?= e($row['medicine_name']) ?> (<?= e($row['dosage']) ?>)</option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Reminder time</label>
                    <input type="time" name="reminder_time" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Start date</label>
                    <input type="date" name="start_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">End date</label>
                    <input type="date" name="end_date" class="form-control">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-success">Add Schedule</button>
                </div>
            </form>
        <?php } ?>
    </div>
</div>

<div class="card">
    <div class="card-body table-responsive">
        <?php if (count($schedules) == 0) { ?>
            <p class="mb-0">No schedules yet.</p>
        <?php } else { ?>
            <table class="table">
                <tr><th>Medicine</th><th>Time</th><th>Start</th><th>End</th><th>Action</th></tr>
                <?php foreach ($schedules as $row) { ?>
                    <tr>
                        <td><?= e($row['medicine_name']) ?> (<?= e($row['dosage']) ?>)</td>
                        <td><?= date('h:i A', strtotime($row['reminder_time'])) ?></td>
                        <td><?= date('d M Y', strtotime($row['start_date'])) ?></td>
                        <td><?= $row['end_date'] ? date('d M Y', strtotime($row['end_date'])) : 'No end' ?></td>
                        <td>
                            <a class="btn btn-sm btn-outline-danger"
                               href="schedules.php?delete=<?= $row['schedule_id'] ?>"
                               onclick="return confirm('Delete this schedule?');">Delete</a>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        <?php } ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
