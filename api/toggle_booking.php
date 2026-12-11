<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/BookingSystem.php';

$db = (new Database())->getConnection();
$auth = new Auth($db);

if (!$auth->check()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Please log in first.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? '';
$slotId = (int)($input['slot_id'] ?? 0);
$currentUser = $auth->user();
$system = new BookingSystem($db);

if ($slotId <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid slot ID.']);
    exit;
}

if ($action === 'book') {
    $result = $system->bookSlot((int)$currentUser['id'], $slotId);
    echo json_encode($result);
    exit;
}

if ($action === 'cancel') {
    $result = $system->cancelBooking((int)$currentUser['id'], $currentUser['role'], $slotId);
    echo json_encode($result);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'message' => 'Unsupported action.']);