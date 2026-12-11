<?php
require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/BookingSystem.php';

$db = (new Database())->getConnection();
$auth = new Auth($db);
$system = new BookingSystem($db);
$user = $auth->user();

$search = trim($_GET['q'] ?? '');
$coaches = $system->getAllCoaches($search);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coaches — Iron Slot</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">IRON SLOT</a>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-light btn-sm" href="index.php">Slots</a>
            <a class="btn btn-info btn-sm text-dark fw-semibold" href="coaches.php">Coaches</a>
            <?php if ($user): ?>
                <a class="btn btn-outline-light btn-sm" href="dashboard.php">Dashboard</a>
                <a class="btn btn-outline-light btn-sm" href="profile.php">Profile</a>
                <a class="btn btn-warning btn-sm" href="logout.php">Logout</a>
            <?php else: ?>
                <a class="btn btn-outline-light btn-sm" href="login.php">Login</a>
                <a class="btn btn-primary btn-sm" href="signup.php">Signup</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main class="container py-4">
    <div class="hero-banner p-4 p-md-5 mb-4">
        <span class="badge bg-info text-dark mb-2">PERSONAL COACHING</span>
        <h1 class="h2 fw-bold mb-2">Find & Hire Your Coach</h1>
        <p class="text-muted mb-0">Explore coach profiles, training specializations, transparent monthly & per-session fees, and open training slots.</p>
    </div>

    <form method="GET" class="row g-2 surface-card p-3 mb-4">
        <div class="col-md-9">
            <input type="text" name="q" class="form-control" placeholder="Search by coach name, specialization, or coaching title..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-info text-dark fw-semibold w-100">Search</button>
            <a href="coaches.php" class="btn btn-outline-light">Reset</a>
        </div>
    </form>

    <div class="row g-4">
        <?php if (empty($coaches)): ?>
            <div class="col-12">
                <div class="alert alert-secondary">No coaches found for your search.</div>
            </div>
        <?php else: ?>
            <?php foreach ($coaches as $coach): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card coach-card h-100">
                        <div class="card-body d-flex flex-column justify-content-between p-4">
                            <div>
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <h2 class="h5 fw-bold mb-1"><?= htmlspecialchars($coach['name']) ?></h2>
                                        <div class="small text-info"><?= htmlspecialchars($coach['title']) ?></div>
                                    </div>
                                    <span class="badge bg-warning text-dark">★ <?= number_format((float)$coach['rating'], 1) ?></span>
                                </div>

                                <p class="small text-muted mb-2">
                                    <strong>Specialty:</strong> <?= htmlspecialchars($coach['specialization'] ?: 'General Fitness & Strength') ?>
                                </p>

                                <p class="small mb-3">
                                    <?= htmlspecialchars(mb_strimwidth($coach['bio'] ?: 'Dedicated coach focused on measurable strength, conditioning, and sustainable habits.', 0, 145, '...')) ?>
                                </p>
                            </div>

                            <div>
                                <div class="d-flex justify-content-between align-items-center small text-muted border-top pt-3 mb-3" style="border-color: rgba(255,255,255,0.09) !important;">
                                    <span>Exp: <strong class="text-light"><?= (int)$coach['experience_years'] ?> yrs</strong></span>
                                    <span>Clients: <strong class="text-light"><?= (int)$coach['active_clients'] ?></strong></span>
                                    <span class="fee-pill">৳<?= number_format((float)$coach['monthly_fee'], 0) ?>/mo</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="small text-muted">Session: ৳<?= number_format((float)$coach['session_fee'], 0) ?></span>
                                    <a href="coach.php?id=<?= (int)$coach['id'] ?>" class="btn btn-sm btn-outline-info">View Profile & Hire</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>

<script src="assets/js/no-ai-badge.js"></script>
</body>
</html>