<?php
/**
 * Mmogo Marketplace – Authentication & Authorisation helpers
 */

require_once __DIR__ . '/db.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ── Session helpers ─────────────────────────────────── */

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        $_SESSION['flash_error'] = 'Please log in to continue.';
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function currentUserId(): ?int {
    return $_SESSION['user_id'] ?? null;
}

function currentUser(): ?array {
    if (!isLoggedIn()) return null;
    static $user = null;
    if ($user === null) {
        $stmt = getDB()->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([currentUserId()]);
        $user = $stmt->fetch() ?: null;
    }
    return $user;
}

/* ── Registration ────────────────────────────────────── */

function registerUser(string $username, string $email, string $password, string $fullName): array {
    $errors = [];
    $db = getDB();

    // Validate
    $username = trim($username);
    $email    = trim($email);
    $fullName = trim($fullName);

    if (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = 'Username must be 3–50 characters.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if (empty($fullName)) {
        $errors[] = 'Full name is required.';
    }

    // Check uniqueness
    if (empty($errors)) {
        $stmt = $db->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $errors[] = 'Username or email already registered.';
        }
    }

    if (!empty($errors)) {
        return ['success' => false, 'errors' => $errors];
    }

    // Insert
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare(
        'INSERT INTO users (username, email, password_hash, full_name) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$username, $email, $hash, $fullName]);
    $userId = (int)$db->lastInsertId();

    // Assign default "user" role
    $stmt = $db->prepare(
        'INSERT INTO user_roles (user_id, role_id) SELECT ?, id FROM roles WHERE name = ?'
    );
    $stmt->execute([$userId, 'user']);

    return ['success' => true, 'user_id' => $userId];
}

/* ── Login ───────────────────────────────────────────── */

function loginUser(string $login, string $password): array {
    $db   = getDB();
    $stmt = $db->prepare('SELECT * FROM users WHERE (username = ? OR email = ?) AND status = ?');
    $stmt->execute([$login, $login, 'active']);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'errors' => ['Invalid credentials or account suspended.']];
    }

    session_regenerate_id(true);
    $_SESSION['user_id']  = (int)$user['id'];
    $_SESSION['username'] = $user['username'];

    return ['success' => true, 'user' => $user];
}

/* ── Logout ──────────────────────────────────────────── */

function logoutUser(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']
        );
    }
    session_destroy();
}

/* ── RBAC helpers ────────────────────────────────────── */

function getUserRoles(int $userId): array {
    $stmt = getDB()->prepare(
        'SELECT r.name FROM roles r
         INNER JOIN user_roles ur ON ur.role_id = r.id
         WHERE ur.user_id = ?'
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function hasRole(string $roleName, ?int $userId = null): bool {
    $userId = $userId ?? currentUserId();
    if (!$userId) return false;
    return in_array($roleName, getUserRoles($userId), true);
}

function getUserPermissions(int $userId): array {
    $stmt = getDB()->prepare(
        'SELECT DISTINCT p.name FROM permissions p
         INNER JOIN role_permissions rp ON rp.permission_id = p.id
         INNER JOIN user_roles ur       ON ur.role_id = rp.role_id
         WHERE ur.user_id = ?'
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function hasPermission(string $permName, ?int $userId = null): bool {
    $userId = $userId ?? currentUserId();
    if (!$userId) return false;
    return in_array($permName, getUserPermissions($userId), true);
}

function requirePermission(string $permName): void {
    if (!hasPermission($permName)) {
        http_response_code(403);
        die('Access denied – insufficient permissions.');
    }
}

function requireAdmin(): void {
    requireLogin();
    if (!hasPermission('view_admin_dashboard')) {
        http_response_code(403);
        die('Access denied – admin area.');
    }
}
