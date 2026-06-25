<?php
require_once __DIR__ . '/db.php';

class SecureSession {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        
        // Настройки безопасности сессии
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_secure', 1); // Только для HTTPS
        ini_set('session.cookie_samesite', 'Strict');
        
        session_name('MESSENGER_SESSION');
        session_start();
        
        $this->validateSession();
    }
    
    private function validateSession() {
        if (isset($_SESSION['user_id'])) {
            // Проверка IP и User Agent
            if (!isset($_SESSION['ip']) || $_SESSION['ip'] !== $_SERVER['REMOTE_ADDR']) {
                $this->destroy();
                return;
            }
            
            if (!isset($_SESSION['user_agent']) || $_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']) {
                $this->destroy();
                return;
            }
            
            // Проверка времени последней активности
            if (isset($_SESSION['last_activity']) && 
                (time() - $_SESSION['last_activity'] > SESSION_LIFETIME)) {
                $this->destroy();
                return;
            }
            
            $_SESSION['last_activity'] = time();
            $this->updateSessionActivity();
        }
    }
    
    public function create($user_id) {
        session_regenerate_id(true);
        
        $_SESSION['user_id'] = $user_id;
        $_SESSION['ip'] = $_SERVER['REMOTE_ADDR'];
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
        $_SESSION['last_activity'] = time();
        
        // Сохранение в БД
        $stmt = $this->db->prepare(
            "INSERT INTO sessions (id, user_id, ip_address, user_agent) 
             VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([
            session_id(),
            $user_id,
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT']
        ]);
    }
    
    private function updateSessionActivity() {
        $stmt = $this->db->prepare(
            "UPDATE sessions SET last_activity = CURRENT_TIMESTAMP WHERE id = ?"
        );
        $stmt->execute([session_id()]);
    }
    
    public function destroy() {
        if (isset($_SESSION['user_id'])) {
            $stmt = $this->db->prepare("DELETE FROM sessions WHERE id = ?");
            $stmt->execute([session_id()]);
        }
        
        $_SESSION = array();
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public function getUserId() {
        return $_SESSION['user_id'] ?? null;
    }
}