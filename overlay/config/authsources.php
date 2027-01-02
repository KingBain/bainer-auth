<?php
declare(strict_types=1);

require __DIR__ . '/private.php';
$config = ['admin' => ['core:AdminPassword']];
$choices = [];
foreach ($enabled as $id => $provider) {
    $name = ucfirst($id);
    $options = $id === 'apple'
        ? ['providerClass' => League\OAuth2\Client\Provider\Apple::class, 'keyFilePath' => $private . '/apple.p8']
        : ['template' => $name . 'OIDC', 'pkceMethod' => 'S256', 'scopes' => ['openid']];
    // Keep the provider registration stable across SSP routing changes.
    $config[$id] = [
        'sociallogin:Social',
        'label' => $id,
        'timeout' => 12,
        'redirectUri' => 'https://auth.bainer.ca/authoauth2/linkback',
    ] + $options + $provider;
    $choices[$id] = ['text' => ['en' => "Continue with $name", 'fr' => "Continuer avec $name"]];
}
$config['riders'] = ['multiauth:MultiAuth', 'sources' => $choices];
