<?php
require_once 'includes/auth.php';

$today = date('Y-m-d');
$now = date('H:i:s');

// ----- 1. Count today's doses by status -----
$counts = ['pending' => 0, 'taken' => 0, 'not_taken' => 0, 'missed' => 0];

$stmt = $pdo->prepare(
    "SELECT d.status, COUNT(*) AS total
     FROM dose_logs d
     JOIN schedules s ON s.schedule_id = d.schedule_id
     JOIN medicines m ON m.medicine_id = s.medicine_id
     WHERE m.user_id = ? AND DATE(d.scheduled_time) = ?
     GROUP BY d.status");
$stmt->execute([$user_id, $today]);

foreach ($stmt->fetchAll() as $row) {
    $counts[$row['status']] = $row['total'];
}

// ----- 2. Doses that already became due today -----
$stmt = $pdo->prepare(
    "SELECT d.status, d.scheduled_time, m.medicine_name, m.dosage
     FROM dose_logs d
     JOIN schedules s ON s.schedule_id = d.schedule_id
     JOIN medicines m ON m.medicine_id = s.medicine_id
     WHERE m.user_id = ? AND DATE(d.scheduled_time) = ?
     ORDER BY d.scheduled_time");
$stmt->execute([$user_id, $today]);
$today_doses = $stmt->fetchAll();

// ----- 3. Upcoming: schedules with a time later today -----
$stmt = $pdo->prepare(
    "SELECT s.reminder_time, m.medicine_name
     FROM schedules s
     JOIN medicines m ON m.medicine_id = s.medicine_id
     WHERE m.user_id = ? AND s.start_date <= ?
     AND (s.end_date IS NULL OR s.end_date >= ?)
     AND s.reminder_time > ?
     ORDER BY s.reminder_time");
$stmt->execute([$user_id, $today, $today, $now]);
$upcoming = $stmt->fetchAll();

// ----- 4. Low stock medicines (5 or less) -----
$stmt = $pdo->prepare("SELECT medicine_name, stock_quantity FROM medicines WHERE user_id = ? AND stock_quantity <= 5");
$stmt->execute([$user_id]);
$low_stock = $stmt->fetchAll();

$page_title = 'Dashboard';
include 'includes/header.php';
?>
<h1 class="h3">Welcome, <?= e($_SESSION['name']) ?></h1>
<p class="text-muted"><?= date('l, d F Y') ?></p>

<!-- Four number cards -->
<div class="row g-3 mb-3 text-center">
    <div class="col-6 col-md-3">
        <div class="card border-info"><div class="card-body">
            <h2><?= count($upcoming) + $counts['pending'] ?></h2>Upcoming Doses
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-success"><div class="card-body">
            <h2><?= $counts['taken'] ?></h2>Taken Doses
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-secondary"><div class="card-body">
            <h2><?= $counts['not_taken'] ?></h2>Not Taken Doses
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-danger"><div class="card-body">
            <h2><?= $counts['missed'] ?></h2>Missed Doses
        </div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <h2 class="h5">Today's doses</h2>
                <?php if (count($today_doses) == 0) { ?>
                    <p class="mb-0">No doses have become due yet today.</p>
                <?php } else { ?>
                    <table class="table mb-0">
                        <tr><th>Time</th><th>Medicine</th><th>Dosage</th><th>Status</th></tr>
                        <?php foreach ($today_doses as $row) { ?>
                            <tr>
                                <td><?= date('h:i A', strtotime($row['scheduled_time'])) ?></td>
                                <td><?= e($row['medicine_name']) ?></td>
                                <td><?= e($row['dosage']) ?></td>
                                <td><?= status_badge($row['status']) ?></td>
                            </tr>
                        <?php } ?>
                    </table>
                <?php } ?>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h5">Upcoming reminders</h2>
                <?php if (count($upcoming) == 0) { ?>
                    <p class="mb-0">Nothing more for today.</p>
                <?php } ?>
                <?php foreach ($upcoming as $row) { ?>
                    <p class="mb-1"><?= date('h:i A', strtotime($row['reminder_time'])) ?> - <?= e($row['medicine_name']) ?></p>
                <?php } ?>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h2 class="h5">Low stock</h2>
                <?php if (count($low_stock) == 0) { ?>
                    <p class="mb-0">No low-stock medicines.</p>
                <?php } ?>
                <?php foreach ($low_stock as $row) { ?>
                    <p class="mb-1"><?= e($row['medicine_name']) ?>
                        <span class="badge bg-danger"><?= $row['stock_quantity'] ?> left</span></p>
                <?php } ?>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
