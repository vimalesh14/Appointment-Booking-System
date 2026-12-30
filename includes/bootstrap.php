<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Kolkata');

ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function database(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $config = require __DIR__ . '/config.example.php';
    if (is_file(__DIR__ . '/config.local.php')) {
        $config = array_replace($config, require __DIR__ . '/config.local.php');
    }

    foreach (['host', 'port', 'database', 'username', 'password'] as $key) {
        $value = getenv('DB_' . strtoupper($key));
        if ($value !== false) {
            $config[$key] = $value;
        }
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $config['host'], $config['port'], $config['database']);
    $pdo = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function validCsrf(): bool
{
    return isset($_SESSION['csrf'], $_POST['csrf_token'])
        && is_string($_POST['csrf_token'])
        && hash_equals($_SESSION['csrf'], $_POST['csrf_token']);
}

function field(string $key): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
}

function flash(string $message): void
{
    $_SESSION['flash'] = $message;
}

function takeFlash(): string
{
    $message = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);
    return $message;
}

function redirect(string $location): void
{
    header('Location: ' . $location, true, 303);
    exit;
}

function logDatabaseError(Throwable $error): void
{
    error_log('Database operation failed: ' . get_class($error) . ' (' . $error->getCode() . ')');
}

function readableTime(string $time): string
{
    return date('g:i A', strtotime($time));
}

function availableDate(string $date): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) {
        return false;
    }
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if (!$parsed || $parsed->format('Y-m-d') !== $date) {
        return false;
    }

    $today = new DateTimeImmutable('today');
    return $parsed >= $today && $parsed <= $today->modify('+60 days') && $parsed->format('N') !== '7';
}

function doctors(PDO $pdo): array
{
    return $pdo->query('SELECT id, name, specialty, qualification, start_time, end_time FROM doctors WHERE active = 1 ORDER BY id')->fetchAll();
}

function availableSlots(PDO $pdo, int $doctorId, string $date): array
{
    if (!availableDate($date)) {
        return [];
    }

    $statement = $pdo->prepare('SELECT start_time, end_time FROM doctors WHERE id = ? AND active = 1');
    $statement->execute([$doctorId]);
    $doctor = $statement->fetch();

    if (!$doctor) {
        return [];
    }

    $statement = $pdo->prepare('SELECT appointment_time FROM appointments WHERE doctor_id = ? AND appointment_date = ?');
    $statement->execute([$doctorId, $date]);
    $booked = $statement->fetchAll(PDO::FETCH_COLUMN);

    $start = new DateTimeImmutable($date . ' ' . $doctor['start_time']);
    $end = new DateTimeImmutable($date . ' ' . $doctor['end_time']);
    $now = new DateTimeImmutable();
    $slots = [];

    while ($start->modify('+30 minutes') <= $end) {
        $time = $start->format('H:i:s');
        if ($start > $now && !in_array($time, $booked, true)) {
            $slots[] = ['value' => $time, 'label' => $start->format('g:i A')];
        }
        $start = $start->modify('+30 minutes');
    }

    return $slots;
}
