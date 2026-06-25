<?php
require_once __DIR__ . '/db.php';

class SecurityHelper {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    // XSS защита
    public static function clean($data) {
        return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    }
    
    // Валидация email
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    // Валидация пароля
    public static function validatePassword($password) {
        if (strlen($password) < PASSWORD_MIN_LENGTH) {
            return false;
        }
        
        // Проверка на сложность: буквы, цифры, спецсимволы
        if (!preg_match('/[A-Z]/', $password) ||
            !preg_match('/[a-z]/', $password) ||
            !preg_match('/[0-9]/', $password) ||
            !preg_match('/[^A-Za-z0-9]/', $password)) {
            return false;
        }
        
        return true;
    }
    
    // Хеширование пароля
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_ARGON2ID);
    }
    
    // Проверка пароля
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    // Проверка блокировки аккаунта
    public function isAccountLocked($user_id) {
        $stmt = $this->db->prepare(
            "SELECT locked_until FROM users WHERE id = ?"
        );
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if ($user && $user['locked_until']) {
            if (strtotime($user['locked_until']) > time()) {
                return true;
            } else {
                // Разблокировка
                $this->unlockAccount($user_id);
            }
        }
        
        return false;
    }
    
    // Блокировка аккаунта
    public function lockAccount($user_id) {
        $lockUntil = date('Y-m-d H:i:s', time() + LOCKOUT_TIME);
        $stmt = $this->db->prepare(
            "UPDATE users SET locked_until = ? WHERE id = ?"
        );
        $stmt->execute([$lockUntil, $user_id]);
    }
    
    // Разблокировка аккаунта
    public function unlockAccount($user_id) {
        $stmt = $this->db->prepare(
            "UPDATE users SET locked_until = NULL, failed_login_attempts = 0 WHERE id = ?"
        );
        $stmt->execute([$user_id]);
    }
    
    // Увеличение счетчика неудачных попыток
    public function incrementFailedAttempts($user_id) {
        $stmt = $this->db->prepare(
            "UPDATE users SET failed_login_attempts = failed_login_attempts + 1 WHERE id = ?"
        );
        $stmt->execute([$user_id]);
        
        // Проверка на блокировку
        $stmt = $this->db->prepare(
            "SELECT failed_login_attempts FROM users WHERE id = ?"
        );
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if ($user['failed_login_attempts'] >= MAX_LOGIN_ATTEMPTS) {
            $this->lockAccount($user_id);
            return true; // Аккаунт заблокирован
        }
        
        return false;
    }
    
    // Сброс счетчика неудачных попыток
    public function resetFailedAttempts($user_id) {
        $stmt = $this->db->prepare(
            "UPDATE users SET failed_login_attempts = 0 WHERE id = ?"
        );
        $stmt->execute([$user_id]);
    }
    
    // Логирование событий безопасности
    public function logSecurityEvent($action, $user_id = null, $details = null) {
        $stmt = $this->db->prepare(
            "INSERT INTO security_logs (user_id, action, ip_address, user_agent, details) 
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $user_id,
            $action,
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            $details
        ]);
    }
    
    // CSRF токен
    public static function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    public static function verifyCSRFToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}