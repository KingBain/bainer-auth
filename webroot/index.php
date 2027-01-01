<?php
declare(strict_types=1);

require __DIR__ . '/app/guard.php';
$gatewayPath = $_SERVER['PATH_INFO'] ?? '';
if ($gatewayPath === '') {
    require __DIR__ . '/app/public/_include.php';
    require __DIR__ . "/app/welcome.php";
    exit;
}
require __DIR__ . '/app/public/module.php';
