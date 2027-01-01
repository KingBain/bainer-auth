<?php
declare(strict_types=1);
use SimpleSAML\Module\oidc\ModuleConfig as O;

require dirname(__DIR__) . '/modules/oidc/config/module_oidc.php.dist';
$config[O::OPTION_ISSUER] = 'https://auth.bainer.ca';
$config[O::OPTION_AUTH_SOURCE] = 'riders';
$config[O::OPTION_AUTH_USER_IDENTIFIER_ATTRIBUTE] = 'uid';
$config[O::OPTION_DISALLOW_IMPLICIT_FOR_CONFIDENTIAL_CLIENTS] = true;
$config[O::OPTION_TOKEN_AUTHORIZATION_CODE_TTL] = 'PT2M';
$config[O::OPTION_TOKEN_ACCESS_TOKEN_TTL] = 'PT15M';
$config[O::OPTION_PROTOCOL_CACHE_ADAPTER] = Symfony\Component\Cache\Adapter\FilesystemAdapter::class;
$config[O::OPTION_PROTOCOL_CACHE_ADAPTER_ARGUMENTS] = ['protocol', 0, dirname(__DIR__) . '/var/oidc'];
$config[O::OPTION_ADMIN_UI_PERMISSIONS] = [];
