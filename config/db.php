<?php
// ============================================================
//  BarMS Pro — Database Configuration
//  config/db.php
// ============================================================

// Performance optimizations loaded

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'barms_db');

// ── Start session only if not already started ─────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400,
        'path'     => '/',
        'domain'   => '',
        'secure'   => isset($_SERVER['HTTPS']),   // Task 5: only send over HTTPS
        'httponly' => true,                        // Task 4: block JS from reading cookie
        'samesite' => 'Strict'                     // Task 6: block cross-site requests
    ]);
    session_start();
}

// ── CSRF token — generate once per session (Task 10) ──────────
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

// ── Suppress notices ──────────────────────────────────────────
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

// ── Database connection ───────────────────────────────────────
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,

                ]
            );
        } catch (PDOException $e) {
            header('Content-Type: application/json');
            http_response_code(500);
            die(json_encode(['ok' => false, 'error' => 'DB connection failed: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

// ── JSON output ───────────────────────────────────────────────
function jsonOut($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    header('X-Content-Type-Options: nosniff');
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    echo $json;
    exit;
}

// ── Auth check ────────────────────────────────────────────────
function requireAuth() {
    if (empty($_SESSION['user_id'])) {
        jsonOut(['ok' => false, 'error' => 'Not authenticated'], 401);
    }
    return $_SESSION;
}

function requireRole($roles) {
    $sess = requireAuth();
    if (!in_array($sess['role'], (array)$roles)) {
        jsonOut(['ok' => false, 'error' => 'Access denied'], 403);
    }
    return $sess;
}

// ── CSRF validation helper (Task 11) ─────────────────────────
// Call this at the top of every state-changing POST action
function requireCsrf() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

    // Ensure CSRF token exists in session
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    // No token sent at all — reject
    if (!$token) {
        jsonOut(['ok' => false, 'error' => 'Invalid CSRF token'], 403);
    }

    // Token mismatch — reject
    if (!hash_equals($_SESSION['csrf'], $token)) {
        jsonOut(['ok' => false, 'error' => 'Invalid CSRF token'], 403);
    }
}

// ── JWT token auth (Tasks 15-16) ─────────────────────────────
// Used by the service worker when session cookies are unavailable
function requireToken() {
    $db = getDB();

    // Auto-cleanup expired tokens (Task 16)
    try {
        $db->exec("DELETE FROM api_tokens WHERE expires_at < NOW()");
    } catch (Exception $e) {}

    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/^Bearer\s+(.+)$/i', $header, $m)) {
        jsonOut(['ok' => false, 'error' => 'Token required'], 401);
    }

    $tokenHash = hash('sha256', $m[1]);
    $stmt = $db->prepare(
        'SELECT u.* FROM api_tokens t
         JOIN users u ON u.id = t.user_id
         WHERE t.token = ? AND t.expires_at > NOW() AND u.active = 1
         LIMIT 1'
    );
    $stmt->execute([$tokenHash]);
    $user = $stmt->fetch();

    if (!$user) {
        jsonOut(['ok' => false, 'error' => 'Invalid or expired token'], 401);
    }

    return $user;
}

// ── CORS headers (Task 9 — whitelist only) ────────────────────
$allowedOrigins = [
    'https://barms.rw',
    'http://localhost',
    'http://127.0.0.1',
];
// Allow all *.barms.rw subdomains dynamically
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowed = in_array($origin, $allowedOrigins)
        || preg_match('/^https:\/\/[a-z0-9\-]+\.barms\.rw$/', $origin);

if ($origin && $allowed) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
} elseif (!$origin) {
    // Same-origin request (no Origin header) — allow normally
    header('Access-Control-Allow-Origin: ' . ($_SERVER['HTTP_HOST'] ?? ''));
}
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(0); }
