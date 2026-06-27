<?php
/**
 * ملف الإعدادات الرئيسي لمنصة Meezy
 * Main Configuration File for Meezy Platform
 */

// إعدادات قاعدة البيانات (Database Configuration)
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'meezy_db');
define('DB_CHARSET', 'utf8mb4');

// إعدادات الموقع (Site Configuration)
define('SITE_URL', 'http://localhost/meezy');
define('SITE_NAME_AR', 'ميزي');
define('SITE_NAME_EN', 'Meezy');

// مسارات المجلدات (Directory Paths)
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('ASSETS_PATH', __DIR__ . '/../assets/');

// إعدادات الجلسة (Session Configuration)
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // تغيير إلى 1 عند استخدام HTTPS

// بدء الجلسة (Start Session)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// الاتصال بقاعدة البيانات (Database Connection)
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die("خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage());
}

// اللغة الافتراضية (Default Language)
if (!isset($_SESSION['lang'])) {
    $_SESSION['lang'] = 'ar';
}

// دالة تغيير اللغة (Language Switch Function)
function switchLanguage($lang) {
    if (in_array($lang, ['ar', 'en'])) {
        $_SESSION['lang'] = $lang;
    }
}

// دالة الحصول على اللغة الحالية (Get Current Language)
function getCurrentLang() {
    return isset($_SESSION['lang']) ? $_SESSION['lang'] : 'ar';
}

// دالة التحقق من تسجيل الدخول (Check Login)
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// دالة الحصول على معلومات المستخدم الحالي (Get Current User)
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    return [
        'user_id' => $_SESSION['user_id'],
        'full_name' => $_SESSION['full_name'],
        'email' => $_SESSION['email'],
        'user_type' => $_SESSION['user_type'],
        'profile_image' => $_SESSION['profile_image'] ?? 'default-avatar.png'
    ];
}

// دالة التحقق من نوع المستخدم (Check User Type)
function isAdmin() {
    return isLoggedIn() && $_SESSION['user_type'] === 'admin';
}

function isExpert() {
    return isLoggedIn() && $_SESSION['user_type'] === 'expert';
}

function isClient() {
    return isLoggedIn() && $_SESSION['user_type'] === 'client';
}

// دالة إعادة التوجيه (Redirect Function)
function redirect($url) {
    header("Location: " . $url);
    exit();
}

// دالة تنظيف المدخلات (Sanitize Input)
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// دالة عرض الرسائل (Flash Messages)
function setFlashMessage($type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

// دالة تنسيق التاريخ (Format Date)
function formatDate($date, $lang = 'ar') {
    $timestamp = strtotime($date);
    if ($lang === 'ar') {
        return date('Y/m/d', $timestamp);
    } else {
        return date('d/m/Y', $timestamp);
    }
}

// دالة تنسيق السعر (Format Price)
function formatPrice($price, $lang = 'ar') {
    $formatted = number_format($price, 2);
    if ($lang === 'ar') {
        return $formatted . ' ريال';
    } else {
        return 'SAR ' . $formatted;
    }
}

// إعدادات المنطقة الزمنية (Timezone)
date_default_timezone_set('Asia/Riyadh');

// معالجة تغيير اللغة من URL (Handle Language Switch from URL)
if (isset($_GET['lang']) && in_array($_GET['lang'], ['ar', 'en'])) {
    switchLanguage($_GET['lang']);
    // إزالة معامل lang من URL وإعادة التوجيه
    $redirect_url = strtok($_SERVER["REQUEST_URI"], '?');
    if (!empty($_SERVER['QUERY_STRING'])) {
        parse_str($_SERVER['QUERY_STRING'], $params);
        unset($params['lang']);
        if (!empty($params)) {
            $redirect_url .= '?' . http_build_query($params);
        }
    }
    header("Location: " . $redirect_url);
    exit();
}












// دالة توليد رمز عشوائي (Generate Random Token)
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

// دالة التحقق من CSRF Token
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = generateToken();
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// دالة تقصير النص (Truncate Text)
function truncate($text, $length = 100, $suffix = '...') {
    if (mb_strlen($text) > $length) {
        return mb_substr($text, 0, $length) . $suffix;
    }
    return $text;
}

// دالة حساب الوقت منذ (Time Ago)
function timeAgo($datetime, $lang = 'ar') {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($lang === 'ar') {
        if ($diff < 60) return 'الآن';
        if ($diff < 3600) return floor($diff / 60) . ' دقيقة';
        if ($diff < 86400) return floor($diff / 3600) . ' ساعة';
        if ($diff < 604800) return floor($diff / 86400) . ' يوم';
        if ($diff < 2592000) return floor($diff / 604800) . ' أسبوع';
        if ($diff < 31536000) return floor($diff / 2592000) . ' شهر';
        return floor($diff / 31536000) . ' سنة';
    } else {
        if ($diff < 60) return 'now';
        if ($diff < 3600) return floor($diff / 60) . ' min';
        if ($diff < 86400) return floor($diff / 3600) . ' hour';
        if ($diff < 604800) return floor($diff / 86400) . ' day';
        if ($diff < 2592000) return floor($diff / 604800) . ' week';
        if ($diff < 31536000) return floor($diff / 2592000) . ' month';
        return floor($diff / 31536000) . ' year';
    }
}

// دالة إرسال بريد إلكتروني (Send Email - يحتاج إعداد SMTP)
function sendEmail($to, $subject, $message, $from_name = null) {
    $from_name = $from_name ?: (getCurrentLang() === 'ar' ? SITE_NAME_AR : SITE_NAME_EN);
    $headers = "From: $from_name <noreply@meezy.sa>\r\n";
    $headers .= "Reply-To: info@meezy.sa\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    return mail($to, $subject, $message, $headers);
}

// دالة التحقق من صحة البريد الإلكتروني
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// دالة التحقق من رقم الجوال السعودي
function isValidSaudiPhone($phone) {
    // إزالة المسافات والرموز
    $phone = preg_replace('/[^0-9]/', '', $phone);
    
    // التحقق من أن الرقم يبدأ بـ 05 ويتكون من 10 أرقام
    // أو يبدأ بـ +9665 ويتكون من 13 رقم
    if (preg_match('/^05[0-9]{8}$/', $phone)) {
        return true;
    }
    if (preg_match('/^9665[0-9]{8}$/', $phone)) {
        return true;
    }
    return false;
}

// دالة جلب الإعدادات من قاعدة البيانات
function getSetting($key, $default = null) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        return $result ? $result['setting_value'] : $default;
    } catch (PDOException $e) {
        return $default;
    }
}

// دالة حفظ الإعدادات
function updateSetting($key, $value) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            INSERT INTO settings (setting_key, setting_value) 
            VALUES (?, ?) 
            ON DUPLICATE KEY UPDATE setting_value = ?
        ");
        return $stmt->execute([$key, $value, $value]);
    } catch (PDOException $e) {
        return false;
    }
}






?>
