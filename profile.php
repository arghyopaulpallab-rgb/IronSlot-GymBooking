<?php
require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/classes/Auth.php';

$db = (new Database())->getConnection();
$auth = new Auth($db);
$auth->requireLogin();
$user = $auth->user();
$feedback = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $feedback = $auth->updateProfile((int)$user['id'], $_POST['name'] ?? '', $_POST['new_password'] ?? null);
    $user = $auth->user();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile — Iron Slot</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">Iron Slot</a>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-light btn-sm" href="index.php">Home</a>
            <a class="btn btn-outline-light btn-sm" href="dashboard.php">Dashboard</a>
            <a class="btn btn-warning btn-sm" href="logout.php">Logout</a>
        </div>
    </div>
</nav>
<main class="container py-4" style="max-width: 540px;">
    <div class="card shadow-sm p-4">
        <h1 class="h4 mb-3">Edit Profile</h1>
        <?php if ($feedback): ?>
            <div class="alert <?= $feedback['ok'] ? 'alert-success' : 'alert-danger' ?>"><?= htmlspecialchars($feedback['message']) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Email (cannot be changed)</label>
                <input type="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" disabled>
            </div>
            <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">New Password (leave blank to keep current)</label>
                <input type="password" name="new_password" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary">Save Changes</button>
        </form>
    </div>
</main>
</body>
</html>