<?php
require_once 'includes/auth.php';

// Which filter button was clicked? (history.php?status=taken)
$allowed = ['all', 'pending', 'taken', 'not_taken', 'missed'];
$filter = 'all';
if (isset($_GET['status']) && in_array($_GET['status'], $allowed)) {
    $filter = $_GET['status'];
}

if ($filter == 'all') {
    $stmt = $pdo->prepare(
        "SELECT d.*, m.medicine_name, m.dosage
         FROM dose_logs d
         JOIN schedules s ON s.schedule_id = d.schedule_id
         JOIN medicines m ON m.medicine_id = s.medicine_id
         WHERE m.user_id = ?
         ORDER BY d.scheduled_time DESC");
    $stmt->execute([$user_id]);
} else {
    $stmt = $pdo->prepare(
        "SELECT d.*, m.medicine_name, m.dosage
         FROM dose_logs d
         JOIN schedules s ON s.schedule_id = d.schedule_id
         JOIN medicines m ON m.medicine_id = s.medicine_id
         WHERE m.user_id = ? AND d.status = ?
         ORDER BY d.scheduled_time DESC");
    $stmt->execute([$user_id, $filter]);
}
$rows = $stmt->fetchAll();

$page_title = 'History';
include 'includes/header.php';
?>
<h1 class="h3 mb-3">Medication history</h1>

<div class="mb-3">
    <?php foreach ($allowed as $name) { ?>
        <a href="history.php?status=<?= $name ?>"
           class="btn btn-sm <?= $filter == $name ? 'btn-success' : 'btn-outline-success' ?>">
            <?= ucwords(str_replace('_', ' ', $name)) ?>
        </a>
    <?php } ?>
</div>

<div class="card">
    <div class="card-body table-responsive">
        <?php if (count($rows) == 0) { ?>
            <p class="mb-0">No records found.</p>
        <?php } else { ?>
            <table class="table table-striped">
                <tr><th>Medicine</th><th>Dosage</th><th>Scheduled</th><th>Status</th><th>Response time</th></tr>
                <?php foreach ($rows as $row) { ?>
                    <tr>
                        <td><?= e($row['medicine_name']) ?></td>
                        <td><?= e($row['dosage']) ?></td>
                        <td><?= date('d M Y, h:i A', strtotime($row['scheduled_time'])) ?></td>
                        <td><?= status_badge($row['status']) ?></td>
                        <td><?= $row['responded_at'] ? date('d M Y, h:i A', strtotime($row['responded_at'])) : '-' ?></td>
                    </tr>
                <?php } ?>
            </table>
        <?php } ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
