<?php
// Save as private/settings.php only after both blocked.txt probes return HTTP 403. Use single quotes.
return [
    // Optional replacement map of registered OIDC client IDs, used before the first editor save.
    // 'branding' => ['YOUR_PUBLIC_CLIENT_ID' => 'velo514'],
    'email' => '', // Administrator contact
    'dsn' => 'mysql:host=localhost;dbname=CHANGE_ME;charset=utf8mb4',
    'username' => '',
    'password' => '',
    // Leave unused providers blank. At least one complete provider is required.
    'google' => ['clientId' => '', 'clientSecret' => ''],
    'microsoft' => ['clientId' => '', 'clientSecret' => ''],
    // Apple also requires private/apple.p8
    'apple' => ['clientId' => '', 'teamId' => '', 'keyFileId' => ''],
];
