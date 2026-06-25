<?php
// Cloudflare Turnstile API ключи
// Получите их на: https://dash.cloudflare.com/
define('TURNSTILE_SITE_KEY', 'your_site_key_here');
define('TURNSTILE_SECRET_KEY', 'your_secret_key_here');

function verify_turnstile($token) {
    $data = array(
        'secret' => TURNSTILE_SECRET_KEY,
        'response' => $token,
        'remoteip' => $_SERVER['REMOTE_ADDR']
    );

    $options = array(
        'http' => array(
            'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
            'method'  => 'POST',
            'content' => http_build_query($data)
        )
    );

    $context = stream_context_create($options);
    $result = file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify', false, $context);
    
    if ($result === FALSE) {
        return false;
    }

    $resultJson = json_decode($result);
    return $resultJson->success ?? false;
}