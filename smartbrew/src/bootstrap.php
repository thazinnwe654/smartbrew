<?php
declare(strict_types=1);

define('SB_ROOT', dirname(__DIR__));

function sb_config(): array
{
    static $config;
    if ($config !== null) {
        return $config;
    }
    $path = SB_ROOT . '/config/settings.json';
    if (!is_file($path)) {
        sb_fail('Configuration file is missing. Copy config/settings.example.json to config/settings.json.');
    }
    $decoded = json_decode((string) file_get_contents($path), true);
    if (!is_array($decoded)) {
        sb_fail('Configuration file could not be read.');
    }
    $config = $decoded;
    date_default_timezone_set($config['app']['timezone'] ?? 'Asia/Yangon');
    return $config;
}

function sb_log(string $message): void
{
    $dir = SB_ROOT . '/storage/logs';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    file_put_contents($dir . '/app.log', date('c') . ' ' . $message . PHP_EOL, FILE_APPEND);
}

function sb_fail(string $message, int $status = 500): void
{
    http_response_code($status);
    $safe = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>SmartBrew AI</title><link rel="stylesheet" href="/smartbrew/assets/css/app.css"></head><body class="setup-body"><main class="setup-card"><p class="eyebrow">SmartBrew AI</p><h1>The café counter needs a moment.</h1><p>' . $safe . '</p></main></body></html>';
    exit;
}

$config = sb_config();
ini_set('display_errors', '0');
ini_set('log_errors', '1');

session_name('SMARTBREW');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => $config['app']['base_url'] . '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

set_exception_handler(static function (Throwable $e): void {
    sb_log($e::class . ' ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    $hint = 'Please ask the presenter to check the café setup.';
    if (str_contains($e->getMessage(), 'smartbrew_db') || str_contains($e->getMessage(), "doesn't exist") || str_contains($e->getMessage(), 'Base table')) {
        $hint = 'The database is not ready. From the project folder run: C:\\xampp\\php\\php.exe scripts\\init.php';
    }
    sb_fail($hint);
});

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function sb_url(string $path = ''): string
{
    $base = rtrim(sb_config()['app']['base_url'], '/');
    return $base . '/' . ltrim($path, '/');
}

function sb_asset(string $path): string
{
    return sb_url('assets/' . ltrim($path, '/'));
}

function mmk(int $amount): string
{
    return number_format($amount, 0, '.', ',') . ' MMK';
}

function sb_csrf(): string
{
    return (string) $_SESSION['csrf'];
}

function sb_verify_csrf(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(sb_csrf(), $sent)) {
        sb_flash('error', 'The page expired. Please try that again.');
        $back = $_SERVER['HTTP_REFERER'] ?? sb_url('index.php');
        header('Location: ' . $back);
        exit;
    }
}

function sb_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function sb_take_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function sb_pdo_server(): PDO
{
    $db = sb_config()['db'];
    return new PDO(
        sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $db['host'], (int) $db['port']),
        $db['user'],
        $db['pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
}

function sb_db(): PDO
{
    static $pdo;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $db = sb_config()['db'];
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $db['host'], (int) $db['port'], $db['name']),
        $db['user'],
        $db['pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    return $pdo;
}

function sb_customer(PDO $pdo): ?array
{
    $id = (int) ($_SESSION['customer_id'] ?? 0);
    if ($id < 1) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT c.*, p.category, p.temperature, p.sweetness, p.milk
        FROM customers c
        LEFT JOIN customer_preferences p ON p.customer_id = c.id
        WHERE c.id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        unset($_SESSION['customer_id']);
        return null;
    }
    return $row;
}

function sb_require_customer(PDO $pdo): array
{
    $customer = sb_customer($pdo);
    if (!$customer) {
        header('Location: ' . sb_url('identify.php'));
        exit;
    }
    return $customer;
}

function sb_presenter(): bool
{
    return !empty($_SESSION['presenter_ok']);
}

function sb_require_presenter(): void
{
    if (!sb_presenter()) {
        header('Location: ' . sb_url('presenter.php'));
        exit;
    }
}

function sb_points(PDO $pdo, int $customerId): int
{
    $stmt = $pdo->prepare('SELECT balance_after FROM loyalty_transactions WHERE customer_id = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$customerId]);
    $value = $stmt->fetchColumn();
    return $value === false ? 0 : (int) $value;
}

function sb_cart_count(): int
{
    $count = 0;
    foreach ($_SESSION['cart'] ?? [] as $line) {
        $count += (int) ($line['qty'] ?? 0);
    }
    return $count;
}

function sb_greeting_line(): string
{
    $hour = (int) date('G');
    if ($hour < 11) {
        return 'Ready for your morning coffee?';
    }
    if ($hour < 17) {
        return 'Ready for your afternoon coffee?';
    }
    return 'Ready for an evening cup?';
}

require_once __DIR__ . '/pricing.php';
require_once __DIR__ . '/recommend.php';
require_once __DIR__ . '/layout.php';
