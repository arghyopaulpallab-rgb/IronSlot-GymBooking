<?php
require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/classes/Auth.php';

$db = (new Database())->getConnection();
$auth = new Auth($db);
$feedback = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $feedback = $auth->signup($_POST['name'] ?? '', $_POST['email'] ?? '', $_POST['password'] ?? '');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Signup — Iron Slot</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
<div class="container" style="max-width: 420px;">
    <div class="card shadow-sm p-4">
        <h1 class="h4 mb-3">Create Account</h1>
        <?php if ($feedback): ?>
            <div class="alert <?= $feedback['ok'] ? 'alert-success' : 'alert-danger' ?>"><?= htmlspecialchars($feedback['message']) ?></div>
        <?php endif; ?>
        <form method="POST" id="authForm">
            <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password (min 6 chars)</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-success w-100">Sign Up</button>
        </form>
        <p class="mt-3 mb-0 small text-center">Already registered? <a href="login.php">Login</a> | <a href="index.php">Home</a></p>
    </div>
</div>
<script src="assets/js/app.js"></script>
</body>
</html>