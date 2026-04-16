<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('APP_NAME', 'SafeTooth');
define('BASE_URL', '/safetooth');
define('UPLOAD_PROFILE_DIR', __DIR__ . '/../uploads/profiles/');
define('UPLOAD_PATIENT_DIR', __DIR__ . '/../uploads/patients/');

date_default_timezone_set('UTC');

$host = 'localhost';
$db   = 'safetooth_db';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die('Database connection failed. Please import database/schema.sql and verify config/config.php settings.');
}

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            $_SESSION['flash_error'] = 'Invalid request token.';
            header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? BASE_URL . '/index.php'));
            exit;
        }
    }
}

function flash(string $key): ?string
{
    if (!empty($_SESSION[$key])) {
        $msg = $_SESSION[$key];
        unset($_SESSION[$key]);
        return $msg;
    }
    return null;
}

function redirect(string $path): void
{
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        $_SESSION['flash_error'] = 'Please log in first.';
        redirect('index.php');
    }
}

function require_roles(array $roles): void
{
    require_login();
    $role = $_SESSION['user']['role'] ?? '';
    if (!in_array($role, $roles, true)) {
        $_SESSION['flash_error'] = 'You are not authorized to access that page.';
        redirect('dashboard.php');
    }
}

function notify(PDO $pdo, ?int $userId, string $title, string $message, string $type = 'info'): void
{
    $stmt = $pdo->prepare('INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)');
    $stmt->execute([$userId, $title, $message, $type]);
}

function handle_upload(array $file, string $dir, array $allowed = ['jpg','jpeg','png','gif','pdf']): ?string
{
    if (empty($file['name'])) {
        return null;
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) {
        return null;
    }
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $name = uniqid('file_', true) . '.' . $ext;
    $destination = rtrim($dir, '/') . '/' . $name;
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return $name;
    }
    return null;
}

function fetch_stats(PDO $pdo): array
{
    $today = date('Y-m-d');
    $stats = [];
    $stats['total_patients'] = (int)$pdo->query('SELECT COUNT(*) FROM patients')->fetchColumn();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM appointments WHERE appointment_date = ?');
    $stmt->execute([$today]);
    $stats['appointments_today'] = (int)$stmt->fetchColumn();
    $stats['pending_payments'] = (int)$pdo->query("SELECT COUNT(*) FROM invoices WHERE payment_status != 'Paid'")->fetchColumn();
    $stats['monthly_revenue'] = (float)$pdo->query("SELECT COALESCE(SUM(amount_paid),0) FROM payments WHERE DATE_FORMAT(payment_date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')")->fetchColumn();
    return $stats;
}

function get_recent_activities(PDO $pdo, int $limit = 8): array
{
    $sql = "SELECT 'Appointment' AS source, CONCAT('Appointment for ', p.first_name, ' ', p.last_name, ' with Dr. ', u.full_name) AS activity, a.created_at
            FROM appointments a
            LEFT JOIN patients p ON p.id = a.patient_id
            LEFT JOIN users u ON u.id = a.dentist_id
            UNION ALL
            SELECT 'Invoice' AS source, CONCAT('Invoice #', i.id, ' created for ', p.first_name, ' ', p.last_name), i.created_at
            FROM invoices i
            LEFT JOIN patients p ON p.id = i.patient_id
            UNION ALL
            SELECT 'Patient' AS source, CONCAT('Patient record created: ', first_name, ' ', last_name), created_at
            FROM patients
            ORDER BY created_at DESC
            LIMIT $limit";
    return $pdo->query($sql)->fetchAll();
}
