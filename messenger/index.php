<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';

$session = new SecureSession();

if (!$session->isLoggedIn()) {
    header('Location: /auth/login.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("SELECT username, email FROM users WHERE id = ?");
$stmt->execute([$session->getUserId()]);
$user = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мессенджер</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <div class="messenger-container">
        <header class="messenger-header">
            <div class="logo">
                <h1>Мессенджер</h1>
            </div>
            <div class="user-info">
                <span>Привет, <?= SecurityHelper::clean($user['username']) ?>!</span>
                <a href="/auth/logout.php" class="btn btn-logout">Выход</a>
            </div>
        </header>
        
        <main class="messenger-main">
            <aside class="sidebar">
                <h2>Чаты</h2>
                <p class="placeholder">Здесь будут ваши чаты...</p>
            </aside>
            
            <section class="chat-area">
                <div class="welcome-message">
                    <h2>Добро пожаловать в мессенджер!</h2>
                    <p>Функционал чата будет добавлен позже.</p>
                </div>
            </section>
        </main>
    </div>
    
    <script src="/assets/js/main.js"></script>
</body>
</html>