<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__);
require_once($projectRoot . '/vendor/autoload.php');

// set the SAML2 container
$container = new \SimpleSAML\Compat\SspContainer();
\SAML2\Compat\ContainerSingleton::setContainer($container);

// Select the expected public route independently of the URL generator under test.
define('GATEWAY_TEST_MODULE_PREFIX', getenv('GATEWAY_TEST') === '1' ? '' : 'module.php/');
