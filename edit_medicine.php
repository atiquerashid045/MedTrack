<?php
require_once 'includes/auth.php';

$id = (int) $_GET['id'];   // (int) makes sure it is a number
$error = '';

// Get the medicine. "AND user_id = ?" means a user can open only their own medicine.
$stmt = $pdo->prepare("SELECT * FROM medicines WHERE medicine_id = ? AND user_id = ?");
$stmt->execute([$id, $user_id]);
$medicine = $stmt->fetch();

if (!$medicine) {
    die('Medicine not found.');
}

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
            "UPDATE medicines
             SET medicine_name = ?, dosage = ?, instructions = ?, stock_quantity = ?
             WHERE medicine_id = ? AND user_id = ?");
        $stmt->execute([$name, $dosage, $instructions, $stock, $id, $user_id]);

        $_SESSION['message'] = 'Medicine updated.';
        header('Location: medicines.php');
        exit;
    }

    // If there was an error, keep what the user typed
    $medicine['medicine_name'] = $name;
    $medicine['dosage'] = $dosage;
    $medicine['instructions'] = $instructions;
    $medicine['stock_quantity'] = $stock;
}

$page_title = 'Edit Medicine';
include 'includes/header.php';
?>
<h1 class="h3 mb-3">Edit Medicine</h1>

<div class="card" style="max-width: 600px;">
    <div class="card-body">
        <?php if ($error != '') { ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php } ?>

        <form method="post">
            <label class="form-label">Medicine name</label>
            <input type="text" name="medicine_name" class="form-control mb-3" value="<?= e($medicine['medicine_name']) ?>" required>

            <label class="form-label">Dosage</label>
            <input type="text" name="dosage" class="form-control mb-3" value="<?= e($medicine['dosage']) ?>" required>

            <label class="form-label">Instructions</label>
            <textarea name="instructions" class="form-control mb-3"><?= e($medicine['instructions']) ?></textarea>

            <label class="form-label">Available stock</label>
            <input type="number" name="stock_quantity" class="form-control mb-3" min="0" value="<?= e($medicine['stock_quantity']) ?>" required>

            <button type="submit" class="btn btn-success">Update</button>
            <a href="medicines.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
