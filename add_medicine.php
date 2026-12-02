<?php
require_once 'includes/auth.php';

$error = '';
$name = '';
$dosage = '';
$instructions = '';
$stock = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['medicine_name']);
    $dosage = trim($_POST['dosage']);
    $instructions = trim($_POST['instructions']);
    $stock = trim($_POST['stock_quantity']);

    if ($name == '' || $dosage == '') {
        $error = 'Medicine name and dosage are required.';
    } elseif (!is_numeric($stock) || $stock < 0) {
        $error = 'Stock must be a number (0 or more).';
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO medicines (user_id, medicine_name, dosage, instructions, stock_quantity)
             VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $name, $dosage, $instructions, $stock]);

        $_SESSION['message'] = 'Medicine added. Now create a schedule for it.';
        header('Location: medicines.php');
        exit;
    }
}

$page_title = 'Add Medicine';
include 'includes/header.php';
?>
<h1 class="h3 mb-3">Add Medicine</h1>

<div class="card" style="max-width: 600px;">
    <div class="card-body">
        <?php if ($error != '') { ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php } ?>

        <form method="post">
            <label class="form-label">Medicine name</label>
            <input type="text" name="medicine_name" class="form-control mb-3" value="<?= e($name) ?>" required>

            <label class="form-label">Dosage (example: 1 tablet)</label>
            <input type="text" name="dosage" class="form-control mb-3" value="<?= e($dosage) ?>" required>

            <label class="form-label">Instructions</label>
            <textarea name="instructions" class="form-control mb-3"><?= e($instructions) ?></textarea>

            <label class="form-label">Available stock</label>
            <input type="number" name="stock_quantity" class="form-control mb-3" min="0" value="<?= e($stock) ?>" required>

            <button type="submit" class="btn btn-success">Save</button>
            <a href="medicines.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
