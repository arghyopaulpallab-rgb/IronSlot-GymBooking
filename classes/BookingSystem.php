<?php

class BookingSystem
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getFilteredSlots(string $date = '', string $trainer = '', int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];

        if ($date !== '') {
            $where[] = 'ts.slot_date = :slot_date';
            $params[':slot_date'] = $date;
        }

        if ($trainer !== '') {
            $where[] = 'u.name LIKE :trainer_name';
            $params[':trainer_name'] = '%' . $trainer . '%';
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $countSql = "
            SELECT COUNT(*)
            FROM time_slots ts
            LEFT JOIN trainers t ON ts.trainer_id = t.id
            LEFT JOIN users u ON t.user_id = u.id
            $whereSql
        ";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $totalRows = (int)$countStmt->fetchColumn();
        $totalPages = max(1, (int)ceil($totalRows / $perPage));

        $sql = "
            SELECT
                ts.id,
                ts.slot_date,
                ts.start_time,
                ts.end_time,
                ts.max_capacity,
                ts.trainer_id,
                u.name AS trainer_name,
                t.specialization,
                t.monthly_fee,
                t.session_fee,
                COUNT(b.id) AS booked_count
            FROM time_slots ts
            LEFT JOIN trainers t ON ts.trainer_id = t.id
            LEFT JOIN users u ON t.user_id = u.id
            LEFT JOIN bookings b ON ts.id = b.slot_id AND b.status = 'booked'
            $whereSql
            GROUP BY ts.id, ts.slot_date, ts.start_time, ts.end_time, ts.max_capacity, ts.trainer_id, u.name, t.specialization, t.monthly_fee, t.session_fee
            ORDER BY ts.slot_date ASC, ts.start_time ASC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'slots' => $stmt->fetchAll(),
            'page' => $page,
            'totalPages' => $totalPages,
            'totalRows' => $totalRows,
        ];
    }

    public function getAllCoaches(string $search = ''): array
    {
        $sql = "
            SELECT
                t.id,
                u.name,
                t.title,
                t.specialization,
                t.bio,
                t.experience_years,
                t.monthly_fee,
                t.session_fee,
                t.rating,
                COUNT(DISTINCT ch.id) AS active_clients,
                COUNT(DISTINCT ts.id) AS available_slots
            FROM trainers t
            INNER JOIN users u ON t.user_id = u.id
            LEFT JOIN coach_hires ch ON t.id = ch.trainer_id AND ch.status = 'active'
            LEFT JOIN time_slots ts ON t.id = ts.trainer_id
        ";
        $params = [];
        if ($search !== '') {
            $sql .= " WHERE u.name LIKE :q OR t.specialization LIKE :q OR t.title LIKE :q ";
            $params[':q'] = '%' . $search . '%';
        }
        $sql .= " GROUP BY t.id, u.name ORDER BY t.rating DESC, t.experience_years DESC, u.name ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getCoachById(int $trainerId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                t.id,
                u.name,
                t.title,
                t.specialization,
                t.bio,
                t.experience_years,
                t.monthly_fee,
                t.session_fee,
                t.rating,
                COUNT(DISTINCT ch.id) AS active_clients
            FROM trainers t
            INNER JOIN users u ON t.user_id = u.id
            LEFT JOIN coach_hires ch ON t.id = ch.trainer_id AND ch.status = 'active'
            WHERE t.id = :id
            GROUP BY t.id, u.name
            LIMIT 1
        ");
        $stmt->execute([':id' => $trainerId]);
        $coach = $stmt->fetch();
        return $coach ?: null;
    }

    public function getSlotsByTrainer(int $trainerId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                ts.id,
                ts.slot_date,
                ts.start_time,
                ts.end_time,
                ts.max_capacity,
                COUNT(b.id) AS booked_count
            FROM time_slots ts
            LEFT JOIN bookings b ON ts.id = b.slot_id AND b.status = 'booked'
            WHERE ts.trainer_id = :trainer_id
            GROUP BY ts.id, ts.slot_date, ts.start_time, ts.end_time, ts.max_capacity
            ORDER BY ts.slot_date ASC, ts.start_time ASC
        ");
        $stmt->execute([':trainer_id' => $trainerId]);
        return $stmt->fetchAll();
    }

    public function hireCoach(int $userId, int $trainerId, string $planType = 'monthly', string $goalNote = ''): array
    {
        if ($userId <= 0 || $trainerId <= 0) {
            return ['ok' => false, 'message' => 'Invalid coach or user selection.'];
        }

        $coach = $this->getCoachById($trainerId);
        if (!$coach) {
            return ['ok' => false, 'message' => 'Coach not found.'];
        }

        $planType = in_array($planType, ['monthly', 'session'], true) ? $planType : 'monthly';
        $goalNote = trim($goalNote);
        if (mb_strlen($goalNote) > 255) {
            $goalNote = mb_substr($goalNote, 0, 255);
        }

        $check = $this->db->prepare("
            SELECT id FROM coach_hires
            WHERE user_id = :user_id AND trainer_id = :trainer_id AND status = 'active'
            LIMIT 1
        ");
        $check->execute([':user_id' => $userId, ':trainer_id' => $trainerId]);
        if ($check->fetch()) {
            return ['ok' => false, 'message' => 'You already have an active coaching plan with ' . $coach['name'] . '.'];
        }

        $stmt = $this->db->prepare("
            INSERT INTO coach_hires (user_id, trainer_id, plan_type, goal_note, status)
            VALUES (:user_id, :trainer_id, :plan_type, :goal_note, 'active')
        ");
        $stmt->execute([
            ':user_id' => $userId,
            ':trainer_id' => $trainerId,
            ':plan_type' => $planType,
            ':goal_note' => $goalNote !== '' ? $goalNote : null,
        ]);

        return ['ok' => true, 'message' => 'Coaching plan activated with ' . $coach['name'] . '!'];
    }

    public function getUserCoachHires(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                ch.id,
                ch.plan_type,
                ch.goal_note,
                ch.status,
                ch.created_at,
                t.id AS trainer_id,
                u.name AS trainer_name,
                t.title,
                t.specialization,
                t.monthly_fee,
                t.session_fee
            FROM coach_hires ch
            INNER JOIN trainers t ON ch.trainer_id = t.id
            INNER JOIN users u ON t.user_id = u.id
            WHERE ch.user_id = :user_id
            ORDER BY ch.created_at DESC
        ");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function getUserBookedSlotIds(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT slot_id
            FROM bookings
            WHERE user_id = :user_id AND status = 'booked'
        ");
        $stmt->execute([':user_id' => $userId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function bookSlot(int $userId, int $slotId): array
    {
        if ($userId <= 0 || $slotId <= 0) {
            return ['ok' => false, 'message' => 'Invalid booking request.'];
        }

        try {
            $this->db->beginTransaction();

            $slotStmt = $this->db->prepare("
                SELECT id, max_capacity
                FROM time_slots
                WHERE id = :slot_id
                FOR UPDATE
            ");
            $slotStmt->execute([':slot_id' => $slotId]);
            $slot = $slotStmt->fetch();

            if (!$slot) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'Slot not found.'];
            }

            $dupStmt = $this->db->prepare("
                SELECT id
                FROM bookings
                WHERE user_id = :user_id AND slot_id = :slot_id AND status = 'booked'
                LIMIT 1
            ");
            $dupStmt->execute([':user_id' => $userId, ':slot_id' => $slotId]);
            if ($dupStmt->fetch()) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'You have already booked this slot.'];
            }

            $countStmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM bookings
                WHERE slot_id = :slot_id AND status = 'booked'
            ");
            $countStmt->execute([':slot_id' => $slotId]);
            $bookedCount = (int)$countStmt->fetchColumn();
            $maxCapacity = (int)$slot['max_capacity'];

            if ($bookedCount >= $maxCapacity) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'This slot is already full.'];
            }

            $insertStmt = $this->db->prepare("
                INSERT INTO bookings (user_id, slot_id, status)
                VALUES (:user_id, :slot_id, 'booked')
            ");
            $insertStmt->execute([':user_id' => $userId, ':slot_id' => $slotId]);

            $this->db->commit();

            return [
                'ok' => true,
                'message' => 'Slot booked successfully.',
                'booked_count' => $bookedCount + 1,
                'max_capacity' => $maxCapacity,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Book Slot Error: ' . $e->getMessage());
            return ['ok' => false, 'message' => 'Could not complete booking. Please try again.'];
        }
    }

    public function cancelBooking(int $userId, int $slotId): array
    {
        if ($userId <= 0 || $slotId <= 0) {
            return ['ok' => false, 'message' => 'Invalid cancel request.'];
        }

        try {
            $this->db->beginTransaction();

            $slotStmt = $this->db->prepare("
                SELECT max_capacity
                FROM time_slots
                WHERE id = :slot_id
                FOR UPDATE
            ");
            $slotStmt->execute([':slot_id' => $slotId]);
            $slot = $slotStmt->fetch();

            if (!$slot) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'Slot not found.'];
            }

            $deleteStmt = $this->db->prepare("
                DELETE FROM bookings
                WHERE user_id = :user_id AND slot_id = :slot_id AND status = 'booked'
            ");
            $deleteStmt->execute([':user_id' => $userId, ':slot_id' => $slotId]);

            if ($deleteStmt->rowCount() === 0) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'No active booking found for this slot.'];
            }

            $countStmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM bookings
                WHERE slot_id = :slot_id AND status = 'booked'
            ");
            $countStmt->execute([':slot_id' => $slotId]);
            $bookedCount = (int)$countStmt->fetchColumn();
            $maxCapacity = (int)$slot['max_capacity'];

            $this->db->commit();

            return [
                'ok' => true,
                'message' => 'Booking cancelled.',
                'booked_count' => $bookedCount,
                'max_capacity' => $maxCapacity,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Cancel Booking Error: ' . $e->getMessage());
            return ['ok' => false, 'message' => 'Could not cancel booking. Please try again.'];
        }
    }

    public function getUpcomingReminders(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                ts.slot_date,
                ts.start_time,
                ts.end_time,
                u.name AS trainer_name
            FROM bookings b
            INNER JOIN time_slots ts ON b.slot_id = ts.id
            LEFT JOIN trainers t ON ts.trainer_id = t.id
            LEFT JOIN users u ON t.user_id = u.id
            WHERE b.user_id = :user_id AND b.status = 'booked'
            ORDER BY ts.slot_date ASC, ts.start_time ASC
        ");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function getAdminStats(): array
    {
        $totalUsers = (int)$this->db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $activeBookings = (int)$this->db->query("SELECT COUNT(*) FROM bookings WHERE status = 'booked'")->fetchColumn();
        $totalSlots = (int)$this->db->query("SELECT COUNT(*) FROM time_slots")->fetchColumn();

        $popularStmt = $this->db->query("
            SELECT ts.id, ts.slot_date, ts.start_time, COUNT(b.id) AS total_bookings
            FROM time_slots ts
            LEFT JOIN bookings b ON ts.id = b.slot_id AND b.status = 'booked'
            GROUP BY ts.id
            ORDER BY total_bookings DESC
            LIMIT 1
        ");
        $popularSlot = $popularStmt->fetch() ?: null;

        return [
            'total_users' => $totalUsers,
            'active_bookings' => $activeBookings,
            'total_slots' => $totalSlots,
            'popular_slot' => $popularSlot,
        ];
    }

    public function getTrainersList(): array
    {
        return $this->db->query("
            SELECT t.id, u.name
            FROM trainers t
            INNER JOIN users u ON t.user_id = u.id
            ORDER BY u.name ASC
        ")->fetchAll();
    }

    public function createSlot(string $slotDate, string $startTime, string $endTime, int $maxCapacity, ?int $trainerId): array
    {
        if ($slotDate === '' || $startTime === '' || $endTime === '' || $maxCapacity < 1) {
            return ['ok' => false, 'message' => 'Please fill all slot fields with valid values.'];
        }

        if ($endTime <= $startTime) {
            return ['ok' => false, 'message' => 'End time must be later than start time.'];
        }

        $stmt = $this->db->prepare("
            INSERT INTO time_slots (slot_date, start_time, end_time, max_capacity, trainer_id)
            VALUES (:slot_date, :start_time, :end_time, :max_capacity, :trainer_id)
        ");
        $stmt->execute([
            ':slot_date' => $slotDate,
            ':start_time' => $startTime,
            ':end_time' => $endTime,
            ':max_capacity' => $maxCapacity,
            ':trainer_id' => $trainerId,
        ]);

        return ['ok' => true, 'message' => 'New slot created successfully.'];
    }

    public function deleteSlot(int $slotId): array
    {
        if ($slotId <= 0) {
            return ['ok' => false, 'message' => 'Invalid slot ID.'];
        }

        $stmt = $this->db->prepare("DELETE FROM time_slots WHERE id = :id");
        $stmt->execute([':id' => $slotId]);

        return ['ok' => true, 'message' => 'Slot deleted.'];
    }
}