<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../config/cloudflare.php';

$session = new SecureSession();
$security = new SecurityHelper();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /auth/register.php');
    exit;
}

// CSRF защита
if (!SecurityHelper::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $_SESSION['error'] = 'Ошибка безопасности. Попробуйте снова.';
    header('Location: /auth/register.php');
    exit;
}

// Проверка Cloudflare Turnstile
if (!verify_turnstile($_POST['cf-turnstile-response'] ?? '')) {
    $_SESSION['error'] = 'Ошибка проверки капчи. Попробуйте снова.';
    $security->logSecurityEvent('register_failed_captcha', null, 'Captcha verification failed');
    header('Location: /auth/register.php');
    exit;
}

// Получение и очистка данных
$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$password_confirm = $_POST['password_confirm'] ?? '';

// Валидация
$errors = [];

if (empty($username) || !preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
    $errors[] = 'Неверное имя пользователя';
}

if (!SecurityHelper::validateEmail($email)) {
    $errors[] = 'Неверный email';
}

if (!SecurityHelper::validatePassword($password)) {
    $errors[] = 'Пароль должен содержать минимум 8 символов, заглавные и строчные буквы, цифры и спецсимволы';
}

if ($password !== $password_confirm) {
    $errors[] = 'Пароли не совпадают';
}

if (!empty($errors)) {
    $_SESSION['error'] = implode('. ', $errors);
    header('Location: /auth/register.php');
    exit;
}

try {
    $db = Database::getInstance()->getConnection();
    
    // Проверка существования пользователя
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    
    if ($stmt->fetch()) {
        $_SESSION['error'] = 'Пользователь с таким именем или email уже существует';
        $security->logSecurityEvent('register_duplicate', null, "Username: $username, Email: $email");
        header('Location: /auth/register.php');
        exit;
    }
    
    // Создание пользователя
    $password_hash = SecurityHelper::hashPassword($password);
    
    $stmt = $db->prepare(
        "INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)"
    );
    $stmt->execute([$username, $email, $password_hash]);
    
    $user_id = $db->lastInsertId();
    
    // Логирование
    $security->logSecurityEvent('user_registered', $user_id, "Username: $username");
    
    // Автоматический вход
    $session->create($user_id);
    
    // Обновление времени последнего входа
    $stmt = $db->prepare("UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt->execute([$user_id]);
    
    header('Location: /messenger/');
    exit;
    
} catch (Exception $e) {
    error_log("Registration error: " . $e->getMessage());
    $_SESSION['error'] = 'Ошибка при регистрации. Попробуйте позже.';
    header('Location: /auth/register.php');
    exit;
}