<?php
declare(strict_types=1);

// Never accept installation parameters from the browser.
$private = dirname(__DIR__, 2) . '/private';
if (!is_file($private . '/settings.php')) {
    http_response_code(503);
    exit('Authentication service needs private settings.');
}
$settings = require $private . '/settings.php';
$enabled = [];
foreach (['google', 'microsoft', 'apple'] as $id) {
    $provider = $settings[$id] ?? [];
    if (empty($provider['clientId'])) continue;
    $required = $id === 'apple' ? ['teamId', 'keyFileId'] : ['clientSecret'];
    foreach ($required as $field) {
        if (empty($provider[$field])) throw new RuntimeException('Incomplete provider settings.');
    }
    if ($id === 'apple' && !is_readable($private . '/apple.p8')) throw new RuntimeException('Missing Apple key.');
    $enabled[$id] = $provider;
}
if (!$enabled || !filter_var($settings['email'], FILTER_VALIDATE_EMAIL) ||
    !$settings['username'] || !$settings['password'] || str_contains($settings['dsn'], 'CHANGE_ME')) {
    http_response_code(503);
    exit('Complete private database, contact and provider settings.');
}
