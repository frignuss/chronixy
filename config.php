<?php
/**
 * Chronixy - Günlük Uygulaması
 * Configuration File
 * Dreamlock'dan dönüştürülmüştür
 */

// Hata raporlamayı aç (development için)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Environment detection
$environment = 'development'; // production veya development
define('ENVIRONMENT', $environment);

// .env dosyasını yükle (eğer varsa)
if (file_exists(__DIR__ . '/.env')) {
    $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        
        list($name, $value) = explode('=', $line, 2);
        $_ENV[trim($name)] = trim($value);
    }
}

// Veritabanı bağlantısı - Environment'a göre ayarlanıyor
if (ENVIRONMENT === 'production') {
    // Production veritabanı ayarları (Hostinger)
    define('DB_HOST', getenv('DB_HOST') ?: '');
    define('DB_NAME', getenv('DB_NAME') ?: ''); // Chronixy için güncellendi
    define('DB_USER', getenv('DB_USER') ?: ''); // Mevcut kullanıcı
    define('DB_PASS', getenv('DB_PASS') ?: ''); // Mevcut şifre
} else {
    // Development veritabanı ayarları (XAMPP)
    define('DB_HOST', getenv('DB_HOST') ?: '');
    define('DB_NAME', getenv('DB_NAME') ?: ''); // Chronixy için güncellendi
    define('DB_USER', getenv('DB_USER') ?: '');
    define('DB_PASS', getenv('DB_PASS') ?: '');
}

// AI API Key and Model
$__openrouter_api_key = $_ENV['OPENROUTER_API_KEY'] ?? getenv('OPENROUTER_API_KEY') ?: 'sk-or-v1-REPLACE_ME';
define('OPENROUTER_API_KEY', getenv('OPENROUTER_API_KEY') ?: '');
define('OPENROUTER_MODEL', getenv('OPENROUTER_MODEL') ?: ''); // Günlük analizi için uygun model

// Uygulama ayarları
define('APP_NAME', 'Chronixy');
define('APP_VERSION', '1.0.0');
define('APP_URL', getenv('APP_URL') ?: '');

// Güvenlik ayarları
define('CSRF_TOKEN_EXPIRE', 3600); // 1 saat
define('REMEMBER_ME_EXPIRE', 30 * 24 * 3600); // 30 gün
define('PASSWORD_RESET_EXPIRE', 3600); // 1 saat
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 dakika

// Dosya yükleme ayarları
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('UPLOAD_DIR', __DIR__ . '/uploads/');

// AI ve Analiz ayarları
define('AI_ANALYSIS_ENABLED', true);
define('PHOTO_TO_TEXT_ENABLED', true);
define('DAILY_ENTRY_LIMIT', 10);
define('AI_RESPONSE_MAX_TOKENS', 300);

// Email ayarları (SMTP)
define('SMTP_HOST', getenv('SMTP_HOST') ?: '');
define('SMTP_PORT', getenv('SMTP_PORT') ?: '');
define('SMTP_USERNAME', getenv('SMTP_USERNAME') ?: '');
define('SMTP_PASSWORD', getenv('SMTP_PASSWORD') ?: '');
define('SMTP_FROM_EMAIL', $_ENV['SMTP_FROM_EMAIL'] ?? 'noreply@chronixy.com');
define('SMTP_FROM_NAME', $_ENV['SMTP_FROM_NAME'] ?? 'Chronixy');

// Google OAuth ayarları
define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: '');
define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '');
define('GOOGLE_REDIRECT_URI', getenv('GOOGLE_REDIRECT_URI') ?: '');

// Session ayarları
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', ENVIRONMENT === 'production' ? 1 : 0);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Strict');

// Timezone
date_default_timezone_set('Europe/Istanbul');

// Autoloader
spl_autoload_register(function ($class) {
    $class = str_replace('\\', '/', $class);
    $file = __DIR__ . '/includes/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Utility Functions
function sanitize_input($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function json_response($data, $status_code = 200) {
    http_response_code($status_code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function log_activity($user_id, $action, $details = null) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $user_id,
            $action,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
    } catch (Exception $e) {
        error_log("Activity log error: " . $e->getMessage());
    }
}

// Veritabanı bağlantısı
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    error_log("Database connection error: " . $e->getMessage());
    if (ENVIRONMENT === 'development') {
        die("Database connection failed: " . $e->getMessage());
    } else {
        die("Database connection failed. Please try again later.");
    }
}

// Session başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Dil yönetimi
require_once __DIR__ . '/includes/LanguageManager.php';

// Dil değiştirme işlemi
if (isset($_GET['lang'])) {
    $langManager = new LanguageManager($pdo);
    $langManager->setLanguage($_GET['lang']);
    // Mevcut sayfaya geri yönlendir (lang parametresi olmadan)
    $currentUrl = strtok($_SERVER["REQUEST_URI"], '?');
    header('Location: ' . $currentUrl);
    exit;
}

// Global dil yöneticisi
$languageManager = new LanguageManager($pdo);

// Güvenlik headers
if (ENVIRONMENT === 'production') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Content-Security-Policy: default-src \'self\'; script-src \'self\' \'unsafe-inline\' https://www.google-analytics.com https://www.googletagmanager.com; style-src \'self\' \'unsafe-inline\' https://fonts.googleapis.com; font-src \'self\' https://fonts.gstatic.com; img-src \'self\' data: https:; connect-src \'self\' https://openrouter.ai;');
}

// Maintenance mode kontrolü
if (file_exists(__DIR__ . '/maintenance.flag') && ENVIRONMENT === 'production') {
    http_response_code(503);
    include __DIR__ . '/maintenance.html';
    exit;
}
?>

