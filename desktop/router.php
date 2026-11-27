<?php

if (($_SERVER['HTTP_HOST'] ?? '') !== '127.0.0.1:8765') {
    http_response_code(400);
    exit;
}

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$public = dirname(__DIR__).'/public';

if (is_string($path) && preg_match('~\A/(?:build/assets/[a-zA-Z0-9_.-]+\.(?:css|js)|favicon\.ico)\z~', $path)
    && is_file($public.$path)) {
    return false;
}

require $public.'/index.php';
