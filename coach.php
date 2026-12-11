<?php
require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/BookingSystem.php';

$db = (new Database())->getConnection();
$auth = new Auth($db);
$system = new BookingSystem($db);
$user = $auth->user();

$coachId = (int)($_GET['id'] ?? 0);
$coach = $coachId > 0 ? $system->getCoachById($coachId) : null;

if (!$coach) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$hireFeedback = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hire_coach'])) {
    if (!$user) {
        header('Location: login.php');
        exit;
    }
    $hireFeedback = $system->hireCoach(
        (int)$user['id'],
        (int)$coach['id'],
        $_POST['plan_type'] ?? 'monthly',
        $_POST['goal_note'] ?? ''
    );
    $coach = $system->getCoachById($coachId);
}

$coachSlots = $system->getSlotsByTrainer((int)$coach['id']);
$bookedSlotIds = $user ? $system->getUserBookedSlotIds((int)$user['id']) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($coach['name']) ?> — Coach Profile | Iron Slot</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">IRON SLOT</a>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-light btn-sm" href="index.php">Slots</a>
            <a class="btn btn-outline-info btn-sm" href="coaches.php">Coaches</a>
            <?php if ($user): ?>
                <a class="btn btn-outline-light btn-sm" href="dashboard.php">Dashboard</a>
                <a class="btn btn-warning btn-sm" href="logout.php">Logout</a>
            <?php else: ?>
                <a class="btn btn-outline-light btn-sm" href="login.php">Login</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main class="container py-4">
    <a href="coaches.php" class="btn btn-sm btn-outline-light mb-3">← Back to All Coaches</a>

    <?php if ($hireFeedback): ?>
        <div class="alert <?= $hireFeedback['ok'] ? 'alert-success' : 'alert-danger' ?>">
            <?= htmlspecialchars($hireFeedback['message']) ?>
            <?php if ($hireFeedback['ok']): ?>
                <a href="dashboard.php" class="alert-link ms-2">View in Dashboard</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="surface-card p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <span class="badge bg-info text-dark mb-2"><?= htmlspecialchars($coach['specialization'] ?: 'Fitness Coach') ?></span>
                        <h1 class="h2 fw-bold mb-1"><?= htmlspecialchars($coach['name']) ?></h1>
                        <div class="text-info fw-semibold"><?= htmlspecialchars($coach['title']) ?></div>
                    </div>
                    <span class="badge bg-warning text-dark fs-6">★ <?= number_format((float)$coach['rating'], 1) ?></span>
                </div>

                <div class="row g-3 my-3">
                    <div class="col-sm-4">
                        <div class="p-3 rounded" style="background: rgba(255,255,255,0.04);">
                            <div class="small text-muted">Experience</div>
                            <div class="h5 fw-bold mb-0"><?= (int)$coach['experience_years'] ?> Years</div>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="p-3 rounded" style="background: rgba(255,255,255,0.04);">
                            <div class="small text-muted">Monthly Coaching</div>
                            <div class="h5 fw-bold text-info mb-0">৳<?= number_format((float)$coach['monthly_fee'], 0) ?></div>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="p-3 rounded" style="background: rgba(255,255,255,0.04);">
                            <div class="small text-muted">Single Session</div>
                            <div class="h5 fw-bold mb-0">৳<?= number_format((float)$coach['session_fee'], 0) ?></div>
                        </div>
                    </div>
                </div>

                <h2 class="h5 fw-bold mt-4 mb-2">Coach Biodata & Approach</h2>
                <p class="mb-0" style="line-height: 1.7;">
                    <?= nl2br(htmlspecialchars($coach['bio'] ?: 'Dedicated coach focused on safe progression, technique refinement, structured training blocks, and sustainable fitness outcomes.')) ?>
                </p>
            </div>

            <div class="surface-card p-4">
                <h2 class="h5 fw-bold mb-3">Training Slots With <?= htmlspecialchars($coach['name']) ?></h2>
                <?php if (empty($coachSlots)): ?>
                    <p class="text-muted mb-0">No individual slots scheduled yet. Check <a href="index.php" class="text-info">All Slots</a> for gym sessions.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($coachSlots as $s): ?>
                            <?php $isBooked = in_array((int)$s['id'], $bookedSlotIds, true); ?>
                            <div class="list-group-item bg-transparent text-light d-flex flex-wrap justify-content-between align-items-center gap-2 px-0" style="border-color: rgba(255,255,255,0.09);">
                                <div>
                                    <strong><?= htmlspecialchars($s['slot_date']) ?></strong> •
                                    <?= htmlspecialchars(substr($s['start_time'], 0, 5)) ?> – <?= htmlspecialchars(substr($s['end_time'], 0, 5)) ?>
                                    <span class="small text-muted ms-2">(<?= (int)$s['booked_count'] ?> / <?= (int)$s['max_capacity'] ?> booked)</span>
                                </div>
                                <span class="badge <?= $isBooked ? 'bg-success' : 'bg-secondary' ?>">
                                    <?= $isBooked ? 'Booked by You' : 'Available on Slots Page' ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="surface-card p-4">
                <h2 class="h5 fw-bold mb-2">Hire <?= htmlspecialchars($coach['name']) ?></h2>
                <p class="small text-muted mb-3">Choose a coaching plan and share your primary goal.</p>

                <?php if (!$user): ?>
                    <div class="alert alert-info">Please <a href="login.php" class="alert-link">login</a> to hire this coach.</div>
                <?php else: ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Coaching Plan</label>
                            <select name="plan_type" class="form-select" required>
                                <option value="monthly">Monthly Plan — ৳<?= number_format((float)$coach['monthly_fee'], 0) ?> / month</option>
                                <option value="session">Per Session Plan — ৳<?= number_format((float)$coach['session_fee'], 0) ?> / session</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Your Fitness Goal (Optional)</label>
                            <input type="text" name="goal_note" class="form-control" placeholder="e.g. Muscle gain, fat loss, strength, conditioning">
                        </div>
                        <button type="submit" name="hire_coach" class="btn btn-info text-dark fw-bold w-100">Confirm & Hire Coach</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<script src="assets/js/no-ai-badge.js"></script>
</body>
</html>