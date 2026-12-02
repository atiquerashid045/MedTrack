<?php
require_once 'includes/auth.php';

$id = (int) $_GET['id'];

// Schedules and history of this medicine are deleted automatically (ON DELETE CASCADE)
$stmt = $pdo->prepare("DELETE FROM medicines WHERE medicine_id = ? AND user_id = ?");
$stmt->execute([$id, $user_id]);

$_SESSION['message'] = 'Medicine deleted.';
header('Location: medicines.php');
exit;
