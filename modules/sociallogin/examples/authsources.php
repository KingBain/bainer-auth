<?php
// Merge after the existing $config array in config/authsources.php.
$config['google'] = [
    'sociallogin:Social',
    'template' => 'GoogleOIDC',
    'clientId' => getenv('GOOGLE_CLIENT_ID'),
    'clientSecret' => getenv('GOOGLE_CLIENT_SECRET'),
    'scopes' => ['openid'],
    'pkceMethod' => 'S256',
    'timeout' => 12,
];
