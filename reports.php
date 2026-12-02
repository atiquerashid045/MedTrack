<?php
require_once 'includes/auth.php';

// These lists will be used by the chart
$labels = [];
$taken = [];
$not_taken = [];
$missed = [];

// Go through the last 7 days (6 days ago ... today)
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days"));

    // Count this day's doses for each status
    $count = ['taken' => 0, 'not_taken' => 0, 'missed' => 0];

    $stmt = $pdo->prepare(
        "SELECT d.status, COUNT(*) AS total
         FROM dose_logs d
         JOIN schedules s ON s.schedule_id = d.schedule_id
         JOIN medicines m ON m.medicine_id = s.medicine_id
         WHERE m.user_id = ? AND DATE(d.scheduled_time) = ?
         AND d.status <> 'pending'
         GROUP BY d.status");
    $stmt->execute([$user_id, $day]);

    foreach ($stmt->fetchAll() as $row) {
        $count[$row['status']] = $row['total'];
    }

    $labels[] = date('D d M', strtotime($day));
    $taken[] = $count['taken'];
    $not_taken[] = $count['not_taken'];
    $missed[] = $count['missed'];
}

$total_taken = array_sum($taken);
$total_not_taken = array_sum($not_taken);
$total_missed = array_sum($missed);
$total = $total_taken + $total_not_taken + $total_missed;

$percent = 0;
if ($total > 0) {
    $percent = round($total_taken * 100 / $total);
}

$page_title = 'Reports';
include 'includes/header.php';
?>
<h1 class="h3 mb-3">Weekly report</h1>

<div class="card mb-3">
    <div class="card-body">
        <div style="height: 300px;">
            <canvas id="weekly-chart"></canvas>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h2 class="h5">Summary (last 7 days)</h2>
        <p class="mb-1">Total completed doses: <strong><?= $total ?></strong></p>
        <p class="mb-1">Taken: <strong><?= $total_taken ?></strong>,
           Not Taken: <strong><?= $total_not_taken ?></strong>,
           Missed: <strong><?= $total_missed ?></strong></p>
        <p class="mb-0">Doses marked as taken: <strong><?= $percent ?>%</strong></p>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
// PHP gives the numbers to JavaScript with json_encode
var chart = new Chart(document.getElementById('weekly-chart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($labels) ?>,
        datasets: [
            { label: 'Taken', data: <?= json_encode($taken) ?>, backgroundColor: 'green' },
            { label: 'Not Taken', data: <?= json_encode($not_taken) ?>, backgroundColor: 'gray' },
            { label: 'Missed', data: <?= json_encode($missed) ?>, backgroundColor: 'red' }
        ]
    },
    options: { maintainAspectRatio: false }
});
</script>
<?php include 'includes/footer.php'; ?>
