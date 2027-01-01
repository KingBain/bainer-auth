<?php
declare(strict_types=1);

require __DIR__ . '/app/guard.php';
$gatewayPath = $_SERVER['PATH_INFO'] ?? '';
if (preg_match("~^/media/([a-f0-9]{64}[.](png|css))$~D", $gatewayPath, $match)) {
    $file = __DIR__ . "/private/branding/" . $match[1];
    if (!is_file($file)) { http_response_code(404); exit; }
    header("X-Content-Type-Options: nosniff");
    header("Content-Type: " . ($match[2] === "png" ? "image/png" : "text/css"));
    readfile($file);
    exit;
}
if ($gatewayPath === '' || $gatewayPath === '/branding') {
    require __DIR__ . '/app/public/_include.php';
    require __DIR__ . ($gatewayPath === '' ? '/app/welcome.php' : '/app/editor.php');
    exit;
}
require __DIR__ . '/app/public/module.php';
