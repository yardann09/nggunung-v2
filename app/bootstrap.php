<?php
declare(strict_types=1);
define('APP_ROOT', dirname(__DIR__));
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) { return; }
    $path = APP_ROOT . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($path)) { require $path; }
});
$config = require APP_ROOT . '/config/app.php';
date_default_timezone_set($config['timezone']);
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    session_name('NGGUNUNGV2SESSID');
    $https = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
    $cookiePath = rtrim(str_replace('\\','/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
    $cookiePath = $cookiePath === '' || $cookiePath === '.' ? '/' : $cookiePath . '/';
    session_set_cookie_params([
        'lifetime'=>0,'path'=>$cookiePath,'secure'=>$https,'httponly'=>true,'samesite'=>'Lax'
    ]);
    session_start();
}
require APP_ROOT . '/app/helpers.php';
