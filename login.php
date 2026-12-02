<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Find the user with this email
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // password_verify compares the typed password with the saved hash
    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['name'] = $user['name'];
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Incorrect email or password.';
    }
}

$page_title = 'Login';
include 'includes/header.php';
?>
<div class="card mx-auto" style="max-width: 450px;">
    <div class="card-body">
        <h1 class="h4 mb-3">Login</h1>

        <?php if ($error != '') { ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php } ?>

        <form method="post">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control mb-3" required>

            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control mb-3" required>

            <button type="submit" class="btn btn-success w-100">Login</button>
        </form>
        <p class="mt-3 mb-0 text-center">New user? <a href="register.php">Register</a></p>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
