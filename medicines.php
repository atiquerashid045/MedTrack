<?php
require_once 'includes/auth.php';

// Search box: if nothing is typed, $search is empty and all medicines show
$search = '';
if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
}

// % means "any letters", so LIKE '%para%' finds "Paracetamol"
$stmt = $pdo->prepare(
    "SELECT * FROM medicines
     WHERE user_id = ? AND medicine_name LIKE ?
     ORDER BY medicine_name");
$stmt->execute([$user_id, '%' . $search . '%']);
$medicines = $stmt->fetchAll();

$page_title = 'Medicines';
include 'includes/header.php';
?>
<div class="d-flex justify-content-between mb-3">
    <h1 class="h3">Medicines</h1>
    <a href="add_medicine.php" class="btn btn-success">+ Add Medicine</a>
</div>

<form method="get" class="input-group mb-3">
    <input type="text" name="search" class="form-control" placeholder="Search by name" value="<?= e($search) ?>">
    <button class="btn btn-outline-success" type="submit">Search</button>
    <a class="btn btn-outline-secondary" href="medicines.php">Clear</a>
</form>

<div class="card">
    <div class="card-body table-responsive">
        <?php if (count($medicines) == 0) { ?>
            <p class="mb-0">No medicines found.</p>
        <?php } else { ?>
            <table class="table">
                <tr><th>Name</th><th>Dosage</th><th>Instructions</th><th>Stock</th><th>Actions</th></tr>
                <?php foreach ($medicines as $row) { ?>
                    <tr>
                        <td><?= e($row['medicine_name']) ?></td>
                        <td><?= e($row['dosage']) ?></td>
                        <td><?= e($row['instructions']) ?></td>
                        <td>
                            <?= $row['stock_quantity'] ?>
                            <?php if ($row['stock_quantity'] <= 5) { ?>
                                <span class="badge bg-danger">Low stock</span>
                            <?php } ?>
                        </td>
                        <td>
                            <a class="btn btn-sm btn-outline-success" href="edit_medicine.php?id=<?= $row['medicine_id'] ?>">Edit</a>
                            <a class="btn btn-sm btn-outline-danger"
                               href="delete_medicine.php?id=<?= $row['medicine_id'] ?>"
                               onclick="return confirm('Delete this medicine and its schedules?');">Delete</a>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        <?php } ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
