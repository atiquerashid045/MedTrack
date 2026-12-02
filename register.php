<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$error = '';
$name = '';
$email = '';

// This runs only when the form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    // Check the input
    if ($name == '' || $email == '' || $password == '') {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password != $confirm) {
        $error = 'Passwords do not match.';
    } else {
        // Is this email already used?
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $error = 'This email is already registered.';
        } else {
            // Never save the real password. Save the hash.
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)");
            $stmt->execute([$name, $email, $hash]);

            $_SESSION['message'] = 'Registration successful. Please log in.';
            header('Location: login.php');
            exit;
        }
    }
}

$page_title = 'Register';
include 'includes/header.php';
?>
<div class="card mx-auto" style="max-width: 450px;">
    <div class="card-body">
        <h1 class="h4 mb-3">Create account</h1>

        <?php if ($error != '') { ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php } ?>

        <form method="post">
            <label class="form-label">Full name</label>
            <input type="text" name="name" class="form-control mb-3" value="<?= e($name) ?>" required>

            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control mb-3" value="<?= e($email) ?>" required>

            <label class="form-label">Password (at least 8 characters)</label>
            <input type="password" name="password" class="form-control mb-3" required>

            <label class="form-label">Confirm password</label>
            <input type="password" name="confirm_password" class="form-control mb-3" required>

            <button type="submit" class="btn btn-success w-100">Register</button>
        </form>
        <p class="mt-3 mb-0 text-center">Already registered? <a href="login.php">Login</a></p>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
