<?php
require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/classes/Auth.php';

$db = (new Database())->getConnection();
$auth = new Auth($db);

$successMsg = '';
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $title = trim($_POST['title'] ?? 'Certified Strength & Physique Coach');
    $specialization = trim($_POST['specialization'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $experienceYears = (int)($_POST['experience_years'] ?? 1);
    $hourlyCapacity = (int)($_POST['hourly_capacity'] ?? 5);
    $monthlyFee = (float)($_POST['monthly_fee'] ?? 3500);
    $sessionFee = (float)($_POST['session_fee'] ?? 600);
    $rating = (float)($_POST['rating'] ?? 4.9);

    if ($name === '' || $email === '' || $specialization === '' || strlen($password) < 6) {
        $errorMsg = 'নাম, সঠিক ইমেইল, কমপক্ষে ৬ অক্ষরের পাসওয়ার্ড এবং স্পেশালাইজেশন পূরণ করতে হবে।';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = 'সঠিক ইমেইল ঠিকানা দাও।';
    } else {
        try {
            $checkStmt = $db->prepare('SELECT id FROM users WHERE email = ?');
            $checkStmt->execute([$email]);
            if ($checkStmt->fetch()) {
                $errorMsg = 'এই ইমেইল দিয়ে ইতিমধ্যে একটি অ্যাকাউন্ট আছে।';
            } else {
                $db->beginTransaction();

                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $stmtUser = $db->prepare(
                    'INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)'
                );
                $stmtUser->execute([$name, $email, $passwordHash, 'trainer']);

                $userId = (int)$db->lastInsertId();

                $stmtTrainer = $db->prepare(
                    'INSERT INTO trainers (
                        user_id, specialization, bio, hourly_capacity, title,
                        experience_years, monthly_fee, session_fee, rating
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmtTrainer->execute([
                    $userId,
                    $specialization,
                    $bio !== '' ? $bio : null,
                    max(1, $hourlyCapacity),
                    $title,
                    max(0, $experienceYears),
                    $monthlyFee,
                    $sessionFee,
                    $rating,
                ]);

                $db->commit();
                $successMsg = "নতুন কোচ ({$name}) ও তার যোগ্যতা সফলভাবে যুক্ত হয়েছে!";
            }
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $errorMsg = 'কোচ এড করা যায়নি: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Coach — Iron Slot</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-dark text-light">
<div class="container py-5" style="max-width: 700px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0">Add New Coach</h2>
        <a href="coaches.php" class="btn btn-outline-light btn-sm">Back to Coaches</a>
    </div>

    <?php if ($successMsg): ?>
        <div class="alert alert-success"><?= htmlspecialchars($successMsg) ?></div>
    <?php endif; ?>

    <?php if ($errorMsg): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errorMsg) ?></div>
    <?php endif; ?>

    <form method="POST" class="card bg-secondary bg-opacity-10 border-secondary p-4">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Coach Name</label>
                <input type="text" name="name" class="form-control" placeholder="e.g. Tariq Hasan" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" placeholder="e.g. tariq@ironslot.local" required>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Password (min 6 chars)</label>
                <input type="password" name="password" class="form-control" minlength="6" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Title</label>
                <input type="text" name="title" class="form-control" value="Certified Strength & Physique Coach" required>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Specialization / Qualification</label>
            <input type="text" name="specialization" class="form-control" placeholder="e.g. Hypertrophy, Fat Loss & Contest Prep" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Bio / Qualifications Details</label>
            <textarea name="bio" rows="3" class="form-control" placeholder="Certifications, coaching experience, achievements..."></textarea>
        </div>

        <div class="row">
            <div class="col-md-3 mb-3">
                <label class="form-label">Experience (Yrs)</label>
                <input type="number" name="experience_years" class="form-control" value="3" min="0">
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Hourly Capacity</label>
                <input type="number" name="hourly_capacity" class="form-control" value="5" min="1">
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Monthly Fee</label>
                <input type="number" step="0.01" name="monthly_fee" class="form-control" value="3500.00">
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Session Fee</label>
                <input type="number" step="0.01" name="session_fee" class="form-control" value="600.00">
            </div>
        </div>

        <button type="submit" class="btn btn-info text-dark fw-semibold">Save Coach</button>
    </form>
</div>
</body>
</html>