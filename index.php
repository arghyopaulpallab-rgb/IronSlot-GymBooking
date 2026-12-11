<?php
require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/BookingSystem.php';

$db = (new Database())->getConnection();
$auth = new Auth($db);
$system = new BookingSystem($db);
$user = $auth->user();

$dateFilter = trim($_GET['date'] ?? '');
$trainerFilter = trim($_GET['trainer'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));

$result = $system->getFilteredSlots($dateFilter, $trainerFilter, $page, 10);
$bookedSlotIds = $user ? $system->getUserBookedSlotIds((int)$user['id']) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iron Slot — Gym & Trainer Booking</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">IRON SLOT</a>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-info btn-sm" href="coaches.php">Coaches</a>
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
    <div class="hero-banner p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1">Available Gym & Trainer Slots</h1>
            <p class="text-muted mb-0">Book training slots in real time or explore coach profiles and transparent fees.</p>
        </div>
        <div class="d-flex align-items-center gap-3">
            <a href="coaches.php" class="btn btn-info text-dark fw-semibold btn-sm">Browse All Coaches</a>
            <div id="ajaxLoader" class="loading-overlay text-info fw-semibold">
                <span class="spinner-border spinner-border-sm" role="status"></span>
                <span>Updating...</span>
            </div>
        </div>
    </div>

    <form method="GET" class="row g-2 surface-card p-3 mb-3">
        <div class="col-md-4">
            <label class="form-label small text-muted">Filter by Date</label>
            <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($dateFilter) ?>">
        </div>
        <div class="col-md-5">
            <label class="form-label small text-muted">Search Trainer Name</label>
            <input type="text" name="trainer" class="form-control" placeholder="e.g. Rafiq" value="<?= htmlspecialchars($trainerFilter) ?>">
        </div>
        <div class="col-md-3 d-flex align-items-end gap-2">
            <button type="submit" class="btn btn-info text-dark fw-semibold w-100">Filter</button>
            <a href="index.php" class="btn btn-outline-light">Reset</a>
        </div>
    </form>

    <div id="ajaxMessage"></div>

    <div class="row g-3">
        <?php if (empty($result['slots'])): ?>
            <div class="col-12">
                <div class="alert alert-secondary">No slots match your current filter.</div>
            </div>
        <?php else: ?>
            <?php foreach ($result['slots'] as $slot): ?>
                <?php
                $slotId = (int)$slot['id'];
                $bookedCount = (int)$slot['booked_count'];
                $maxCap = (int)$slot['max_capacity'];
                $isBooked = in_array($slotId, $bookedSlotIds, true);
                $isFull = $bookedCount >= $maxCap;
                $trainerId = !empty($slot['trainer_id']) ? (int)$slot['trainer_id'] : 0;
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card slot-card h-100">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="fw-bold"><?= htmlspecialchars($slot['slot_date']) ?></span>
                                    <span class="badge bg-secondary"
                                          data-badge-for="<?= $slotId ?>"
                                          data-booked="<?= $bookedCount ?>"
                                          data-capacity="<?= $maxCap ?>">Checking...</span>
                                </div>
                                <p class="mb-1"><strong>Time:</strong> <?= htmlspecialchars(substr($slot['start_time'], 0, 5)) ?> – <?= htmlspecialchars(substr($slot['end_time'], 0, 5)) ?></p>
                                <p class="mb-1">
                                    <strong>Trainer:</strong>
                                    <?php if ($trainerId > 0): ?>
                                        <a href="coach.php?id=<?= $trainerId ?>" class="text-info text-decoration-none fw-semibold">
                                            <?= htmlspecialchars($slot['trainer_name']) ?>
                                        </a>
                                    <?php else: ?>
                                        Open Gym
                                    <?php endif; ?>
                                </p>
                                <?php if (!empty($slot['specialization'])): ?>
                                    <p class="small text-muted mb-1"><?= htmlspecialchars($slot['specialization']) ?></p>
                                <?php endif; ?>
                                <?php if ($trainerId > 0 && isset($slot['monthly_fee'])): ?>
                                    <p class="small text-info mb-2">Monthly: ৳<?= number_format((float)$slot['monthly_fee'], 0) ?> • Session: ৳<?= number_format((float)$slot['session_fee'], 0) ?></p>
                                <?php endif; ?>
                            </div>

                            <div class="pt-2 border-top d-flex justify-content-between align-items-center" style="border-color: rgba(255,255,255,0.09) !important;">
                                <span class="small">Seats: <strong data-count-for="<?= $slotId ?>"><?= $bookedCount ?> / <?= $maxCap ?></strong></span>
                                <?php if ($user): ?>
                                    <?php if ($isBooked): ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger js-booking-btn" data-slot-id="<?= $slotId ?>" data-action="cancel">Cancel Booking</button>
                                    <?php elseif ($isFull): ?>
                                        <button type="button" class="btn btn-sm btn-secondary" disabled>Slot Full</button>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-sm btn-info text-dark fw-semibold js-booking-btn" data-slot-id="<?= $slotId ?>" data-action="book">Book Slot</button>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <a href="login.php" class="btn btn-sm btn-outline-info">Login to Book</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if ($result['totalPages'] > 1): ?>
        <nav class="mt-4">
            <ul class="pagination justify-content-center">
                <?php for ($p = 1; $p <= $result['totalPages']; $p++): ?>
                    <?php
                    $query = http_build_query([
                        'date' => $dateFilter,
                        'trainer' => $trainerFilter,
                        'page' => $p,
                    ]);
                    ?>
                    <li class="page-item <?= $p === $result['page'] ? 'active' : '' ?>">
                        <a class="page-link" href="?<?= htmlspecialchars($query) ?>"><?= $p ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</main>


<script src="assets/js/app.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const loader = document.getElementById('ajaxLoader');
    if (loader) {
        loader.classList.remove('is-active');
        loader.style.display = 'none';
    }

    document.querySelectorAll('[data-badge-for]').forEach((badge) => {
        const booked = Number(badge.dataset.booked) || 0;
        const cap = Number(badge.dataset.capacity) || 0;
        const left = Math.max(0, cap - booked);

        badge.classList.remove('bg-secondary', 'bg-success', 'bg-warning', 'bg-danger', 'text-dark');

        if (cap > 0 && booked >= cap) {
            badge.classList.add('bg-danger');
            badge.textContent = 'Full';
        } else if (left > 0 && left <= 3) {
            badge.classList.add('bg-warning', 'text-dark');
            badge.textContent = left + (left === 1 ? ' spot left' : ' spots left');
        } else {
            badge.classList.add('bg-success');
            badge.textContent = left + (left === 1 ? ' spot open' : ' spots open');
        }
    });
});
</script>
</body>
</html>