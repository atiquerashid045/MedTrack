<?php
require_once 'includes/auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $grace = (int) $_POST['grace_minutes'];

    if ($name == '') {
        $error = 'Name cannot be empty.';
    } elseif ($grace < 1 || $grace > 240) {
        $error = 'Grace period must be between 1 and 240 minutes.';
    } else {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, grace_minutes = ? WHERE user_id = ?");
        $stmt->execute([$name, $grace, $user_id]);

        $_SESSION['name'] = $name;
        $_SESSION['message'] = 'Settings saved.';
        header('Location: settings.php');
        exit;
    }
}

// Get the current settings to show in the form
$stmt = $pdo->prepare("SELECT name, email, grace_minutes FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$page_title = 'Settings';
include 'includes/header.php';
?>
<h1 class="h3 mb-3">Settings</h1>

<div class="card" style="max-width: 600px;">
    <div class="card-body">
        <?php if ($error != '') { ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php } ?>

        <form method="post">
            <label class="form-label">Name</label>
            <input type="text" name="name" class="form-control mb-3" value="<?= e($user['name']) ?>" required>

            <label class="form-label">Email (cannot be changed)</label>
            <input type="email" class="form-control mb-3" value="<?= e($user['email']) ?>" readonly>

            <label class="form-label">Grace period in minutes (1 to 240)</label>
            <input type="number" name="grace_minutes" class="form-control mb-1" min="1" max="240" value="<?= $user['grace_minutes'] ?>" required>
            <p class="text-muted small">If you do not answer a reminder within this time, it becomes "Missed".</p>

            <button type="submit" class="btn btn-success">Save settings</button>
        </form>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
