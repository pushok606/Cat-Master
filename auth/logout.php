<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';

$session = new SecureSession();

if ($session->isLoggedIn()) {
    $security = new SecurityHelper();
    $security->logSecurityEvent('logout', $session->getUserId());
}

$session->destroy();

header('Location: /auth/login.php');
exit;