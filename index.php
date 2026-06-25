<?php
require_once __DIR__ . '/includes/session.php';

$session = new SecureSession();

if ($session->isLoggedIn()) {
    header('Location: /messenger/');
} else {
    header('Location: /auth/login.php');
}
exit;
