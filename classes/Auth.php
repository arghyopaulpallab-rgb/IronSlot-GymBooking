<?php
class Auth {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function signup(string $name, string $email, string $password): array {
        $name = trim($name);
        $email = strtolower(trim($email));

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            return ['ok' => false, 'message' => 'Please provide a valid name, email, and password (min 6 chars).'];
        }

        $stmt = $this->db->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            return ['ok' => false, 'message' => 'This email is already registered.'];
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $insert = $this->db->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
        $insert->execute([$name, $email, $hash, 'member']);

        return ['ok' => true, 'message' => 'Account created successfully. Please log in.'];
    }

    public function login(string $email, string $password): array {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            return ['ok' => false, 'message' => 'Please enter a valid email and password.'];
        }

        $stmt = $this->db->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return ['ok' => false, 'message' => 'Invalid email or password.'];
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];

        return ['ok' => true, 'message' => 'Welcome back, ' . $user['name'] . '!'];
    }

    public function logout(): void {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    public function check(): bool {
        return isset($_SESSION['user']);
    }

    public function user(): ?array {
        return $_SESSION['user'] ?? null;
    }

    public function requireLogin(): void {
        if (!$this->check()) {
            header('Location: login.php');
            exit;
        }
    }

    public function requireRole(array $roles): void {
        $this->requireLogin();
        $currentRole = $_SESSION['user']['role'] ?? '';
        if (!in_array($currentRole, $roles, true)) {
            http_response_code(403);
            die('Access denied: You do not have permission for this action.');
        }
    }

    public function updateProfile(int $userId, string $name, ?string $newPassword = null): array {
        $name = trim($name);
        if ($name === '') {
            return ['ok' => false, 'message' => 'Name cannot be empty.'];
        }

        if ($newPassword !== null && $newPassword !== '') {
            if (strlen($newPassword) < 6) {
                return ['ok' => false, 'message' => 'New password must be at least 6 characters.'];
            }
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare('UPDATE users SET name = ?, password_hash = ? WHERE id = ?');
            $stmt->execute([$name, $hash, $userId]);
        } else {
            $stmt = $this->db->prepare('UPDATE users SET name = ? WHERE id = ?');
            $stmt->execute([$name, $userId]);
        }

        $_SESSION['user']['name'] = $name;
        return ['ok' => true, 'message' => 'Profile updated successfully.'];
    }
}