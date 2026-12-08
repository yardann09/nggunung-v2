<?php
declare(strict_types=1);
$defaults = [
    'host' => '127.0.0.1',
    'port' => 3306,
    'database' => 'nggunung_v2_clean',
    'username' => 'root',
    'password' => '',
];
$local = __DIR__ . '/database.local.php';
return is_file($local) ? array_replace($defaults, require $local) : $defaults;
