<?php
require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/BookingSystem.php';

$db = (new Database())->getConnection();
$auth = new Auth($db);
$auth->requireLogin();

$user = $auth->user();
$system = new BookingSystem($db);
$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user['role'] === 'admin') {
    if (isset($_POST['create_slot'])) {
        $flash = $system->createSlot(
            $_POST['slot_date'] ?? '',
            $_POST['start_time'] ?? '',
            $_POST['end_time'] ?? '',
            (int)($_POST['max_capacity'] ?? 15),
            !empty($_POST['trainer_id']) ? (int)$_POST['trainer_id'] : null
        );
    } elseif (isset($_POST['delete_slot'])) {
        $flash = $system->deleteSlot((int)($_POST['slot_id'] ?? 0));
    }
}

$reminders = $system->getUpcomingReminders((int)$user['id']);
$hiredCoaches = $system->getUserCoachHires((int)$user['id']);
$adminStats = $user['role'] === 'admin' ? $system->getAdminStats() : null;
$trainers = $user['role'] === 'admin' ? $system->getTrainersList() : [];
$allSlots = $user['role'] === 'admin' ? $system->getFilteredSlots('', '', 1, 20)['slots'] : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Iron Slot</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar navbar-dark sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">IRON SLOT</a>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-light btn-sm" href="index.php">Browse Slots</a>
            <a class="btn btn-outline-info btn-sm" href="coaches.php">Coaches</a>
            <a class="btn btn-outline-light btn-sm" href="profile.php">Profile</a>
            <a class="btn btn-warning btn-sm" href="logout.php">Logout</a>
        </div>
    </div>
</nav>

<main class="container py-4">
    <h1 class="h3 fw-bold mb-1">Welcome, <?= htmlspecialchars($user['name']) ?></h1>
    <p class="text-muted">Role: <span class="badge bg-info text-dark"><?= htmlspecialchars(strtoupper($user['role'])) ?></span></p>

    <?php if ($flash): ?>
        <div class="alert <?= $flash['ok'] ? 'alert-success' : 'alert-danger' ?>">
            <?= htmlspecialchars($flash['message']) ?>
        </div>
    <?php endif; ?>

    <div class="surface-card p-4 mb-4">
        <h2 class="h5 fw-bold mb-3">Hired Coaches</h2>
        <?php if (empty($hiredCoaches)): ?>
            <p class="text-muted mb-0">No active coach hired yet. <a href="coaches.php" class="text-info">Explore coaches</a>.</p>
        <?php else: ?>
            <div class="list-group list-group-flush">
                <?php foreach ($hiredCoaches as $hc): ?>
                    <div class="list-group-item bg-transparent text-light d-flex flex-wrap justify-content-between align-items-center px-0" style="border-color: rgba(255,255,255,0.09);">
                        <div>
                            <a href="coach.php?id=<?= (int)$hc['trainer_id'] ?>" class="fw-bold text-info text-decoration-none">
                                <?= htmlspecialchars($hc['trainer_name']) ?>
                            </a>
                            <span class="badge bg-secondary ms-2"><?= htmlspecialchars(ucfirst($hc['plan_type'])) ?></span>
                            <?php if (!empty($hc['goal_note'])): ?>
                                <div class="small text-muted">Goal: <?= htmlspecialchars($hc['goal_note']) ?></div>
                            <?php endif; ?>
                        </div>
                        <span class="fee-pill">
                            ৳<?= number_format((float)($hc['plan_type'] === 'monthly' ? $hc['monthly_fee'] : $hc['session_fee']), 0) ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="surface-card p-4 mb-4">
        <h2 class="h5 fw-bold mb-3">Upcoming Session Reminders</h2>
        <?php if (empty($reminders)): ?>
            <p class="text-muted mb-0">You have no upcoming booked sessions. <a href="index.php" class="text-info">Book a slot</a>.</p>
        <?php else: ?>
            <ul class="list-group list-group-flush">
                <?php foreach ($reminders as $rem): ?>
                    <li class="list-group-item bg-transparent text-light px-0" style="border-color: rgba(255,255,255,0.09);">
                        <strong><?= htmlspecialchars($rem['slot_date']) ?></strong> at
                        <?= htmlspecialchars(substr($rem['start_time'], 0, 5)) ?> – <?= htmlspecialchars(substr($rem['end_time'], 0, 5)) ?>
                        <?php if (!empty($rem['trainer_name'])): ?>
                            (Trainer: <span class="text-info"><?= htmlspecialchars($rem['trainer_name']) ?></span>)
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <?php if ($user['role'] === 'admin' && $adminStats): ?>
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="surface-card p-3">
                    <div class="small text-muted">Total Users</div>
                    <div class="h4 fw-bold mb-0"><?= $adminStats['total_users'] ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="surface-card p-3">
                    <div class="small text-muted">Active Bookings</div>
                    <div class="h4 fw-bold mb-0"><?= $adminStats['active_bookings'] ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="surface-card p-3">
                    <div class="small text-muted">Total Slots</div>
                    <div class="h4 fw-bold mb-0"><?= $adminStats['total_slots'] ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="surface-card p-3">
                    <div class="small text-muted">Top Slot Bookings</div>
                    <div class="h5 fw-bold mb-0">
                        <?= $adminStats['popular_slot'] ? (int)$adminStats['popular_slot']['total_bookings'] . ' bookings' : 'N/A' ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="surface-card p-4 mb-4">
            <h2 class="h5 fw-bold mb-3">Create New Slot (Admin Only)</h2>
            <form method="POST" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Date</label>
                    <input type="date" name="slot_date" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Start</label>
                    <input type="time" name="start_time" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">End</label>
                    <input type="time" name="end_time" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Max Seats</label>
                    <input type="number" name="max_capacity" class="form-control" min="1" value="15" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Trainer</label>
                    <select name="trainer_id" class="form-select">
                        <option value="">Open Gym (No Trainer)</option>
                        <?php foreach ($trainers as $tr): ?>
                            <option value="<?= (int)$tr['id'] ?>"><?= htmlspecialchars($tr['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <button type="submit" name="create_slot" class="btn btn-info text-dark fw-semibold">Add Slot</button>
                </div>
            </form>
        </div>

        <div class="surface-card p-4">
            <h2 class="h5 fw-bold mb-3">Manage Slots</h2>
            <div class="table-responsive">
                <table class="table table-dark table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Trainer</th>
                            <th>Booked</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allSlots as $s): ?>
                            <tr>
                                <td><?= htmlspecialchars($s['slot_date']) ?></td>
                                <td><?= htmlspecialchars(substr($s['start_time'], 0, 5)) ?> - <?= htmlspecialchars(substr($s['end_time'], 0, 5)) ?></td>
                                <td><?= htmlspecialchars($s['trainer_name'] ?? 'Open Gym') ?></td>
                                <td><?= (int)$s['booked_count'] ?> / <?= (int)$s['max_capacity'] ?></td>
                                <td>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this slot?');">
                                        <input type="hidden" name="slot_id" value="<?= (int)$s['id'] ?>">
                                        <button type="submit" name="delete_slot" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</main>
</body>
</html>