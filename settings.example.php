<?php
// Save as bainer-private/settings.php outside ALL web roots. Use single quotes.
return [
    'email' => '', // Administrator contact
    'dsn' => 'mysql:host=localhost;dbname=CHANGE_ME;charset=utf8mb4',
    'username' => '',
    'password' => '',
    // Leave unused providers blank. At least one complete provider is required.
    'google' => ['clientId' => '', 'clientSecret' => ''],
    'microsoft' => ['clientId' => '', 'clientSecret' => ''],
    // Apple also requires bainer-private/apple.p8
    'apple' => ['clientId' => '', 'teamId' => '', 'keyFileId' => ''],
];
