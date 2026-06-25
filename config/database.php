<?php
// Конфигурация базы данных
define('DB_HOST', 'localhost');
define('DB_NAME', 'messenger_db');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_strong_password_here');
define('DB_CHARSET', 'utf8mb4');

// Настройки безопасности
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900); // 15 минут в секундах
define('SESSION_LIFETIME', 3600); // 1 час
define('PASSWORD_MIN_LENGTH', 8);