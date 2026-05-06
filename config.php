<?php

require_once 'auth.php';

define('ROOT_PATH', __DIR__);

// URL base dinâmica (local, ngrok, produção)
define(
    'BASE_URL',
    (isset($_SERVER['HTTPS']) ? 'https' : 'http') .
        '://' . $_SERVER['HTTP_HOST'] .
        '/mgpx/'
);
