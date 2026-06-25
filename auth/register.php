<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/cloudflare.php';

$session = new SecureSession();

// Если уже авторизован, перенаправить
if ($session->isLoggedIn()) {
    header('Location: /messenger/');
    exit;
}

$csrf_token = SecurityHelper::generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация - Мессенджер</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <h1>Регистрация</h1>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="error-message">
                    <?= SecurityHelper::clean($_SESSION['error']) ?>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>
            
            <form action="/auth/register_process.php" method="POST" id="registerForm">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                
                <div class="form-group">
                    <label for="username">Имя пользователя</label>
                    <input type="text" id="username" name="username" required 
                           minlength="3" maxlength="50" pattern="[a-zA-Z0-9_]+"
                           title="Только буквы, цифры и подчеркивание">
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Пароль</label>
                    <input type="password" id="password" name="password" required
                           minlength="8">
                    <small>Минимум 8 символов, должен содержать заглавные и строчные буквы, цифры и спецсимволы</small>
                </div>
                
                <div class="form-group">
                    <label for="password_confirm">Подтвердите пароль</label>
                    <input type="password" id="password_confirm" name="password_confirm" required>
                </div>
                
                <!-- Cloudflare Turnstile Captcha -->
                <div class="cf-turnstile" data-sitekey="<?= TURNSTILE_SITE_KEY ?>"></div>
                
                <button type="submit" class="btn btn-primary">Зарегистрироваться</button>
            </form>
            
            <div class="auth-links">
                <p>Уже есть аккаунт? <a href="/auth/login.php">Войти</a></p>
            </div>
        </div>
    </div>
    
    <script src="/assets/js/main.js"></script>
</body>
</html>