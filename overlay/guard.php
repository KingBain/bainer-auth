<?php
declare(strict_types=1);

// Catch missing hidden files before running setup. Confirm enforcement with the HTTP probes.
$root = dirname(__DIR__);
foreach (['/.htaccess', '/bainer-auth/.htaccess', '/bainer-private/.htaccess'] as $path) {
    if (!is_readable($root . $path)) {
        http_response_code(503);
        exit('Missing access controls. Check hidden files.');
    }
}
unset($root, $path);
