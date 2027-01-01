<?php

declare(strict_types=1);

require __DIR__ . '/private.php';
if (!isset($private, $settings, $enabled) || !is_string($private) || !is_array($settings) || !is_array($enabled)) {
    throw new RuntimeException('Private gateway configuration is incomplete.');
}

if (!is_file($private . '/ready')) {
    require __DIR__ . '/initialize.php';
}
foreach (['admin.hash', 'salt', 'oidc_module.key', 'oidc_module.crt'] as $file) {
    if (!is_readable("$private/$file") || !filesize("$private/$file")) {
        throw new RuntimeException('Restore private credentials.');
    }
}
require __DIR__ . '/config.php.dist';
if (!isset($config) || !is_array($config)) {
    throw new RuntimeException('SimpleSAMLphp defaults were not loaded.');
}

$config = array_replace($config, [
    'baseurlpath' => 'https://auth.bainer.ca/',
    'technicalcontact_email' => $settings['email'],
    'secretsalt' => trim(file_get_contents($private . '/salt')),
    'auth.adminpassword' => trim(file_get_contents($private . '/admin.hash')),
    'certdir' => $private . '/',
    'cachedir' => dirname(__DIR__) . '/var/cache',
    'loggingdir' => dirname(__DIR__) . '/var/log',
    'logging.handler' => 'file',
    'showerrors' => false,
    'debug' => [],
    'database.dsn' => $settings['dsn'],
    'database.username' => $settings['username'],
    'database.password' => $settings['password'],
    'session.cookie.secure' => true,
    'session.cookie.samesite' => isset($enabled['apple']) ? 'None' : 'Lax',
    'session.phpsession.httponly' => true,
    'session.phpsession.cookiename' => 'BainerAuth',
    'session.phpsession.savepath' => dirname(__DIR__) . '/var/sessions',
    'trusted.url.domains' => [
        'auth.bainer.ca', 'accounts.google.com', 'login.microsoftonline.com', 'appleid.apple.com',
    ],
    'enable.saml20-idp' => false,
    'theme.controller' => \SimpleSAML\Module\accessui\Branding::class,
    'accessui.storage' => $private . '/branding',
    'accessui.source' => 'riders',
    'accessui.oidc' => true,
    'accessui.previewCss' => '/assets/preview.css',
    'accessui.styles' => ['velo514' => '/assets/velo514.css'],
    'accessui.themes' => [
        'default' => ['name' => 'auth.bainer.ca'],
        'velo514' => [
            'name' => 'Vélo 514', 'logo' => '/assets/velo514-mark.svg', 'favicon' => '/assets/velo514-mark.svg',
            'enTitle' => 'Welcome to Vélo 514', 'frTitle' => 'Bienvenue sur Vélo 514',
            'enText' => 'Sign in to save your rides and compete with other cyclists.',
            'frText' => 'Connectez-vous pour enregistrer vos sorties et affronter d’autres cyclistes.',
        ],
    ],
    'accessui.clients' => $settings['branding'] ?? [
        '_68b651998f3f4b093f51b7cc582f1b2156cac0d266' => 'velo514',
    ],
    'theme.use' => 'accessui:modern',
    'language.available' => ['fr', 'en'],
    'language.default' => 'fr',
    'module.enable' => array_fill_keys(
        ['admin', 'core', 'saml', 'oidc', 'authoauth2', 'multiauth', 'sociallogin', 'accessui'],
        true,
    ),
]);
$config['module.enable']['cron'] = PHP_SAPI === 'cli';

// Restrict local password submissions without limiting federation POST destinations.
if (rtrim($_SERVER['PATH_INFO'] ?? '', '/') === '/core/loginuserpass') {
    $config['headers.security'] ??= \SimpleSAML\Configuration::DEFAULT_SECURITY_HEADERS;
    $config['headers.security']['Content-Security-Policy'] .= "; form-action 'self'";
}
