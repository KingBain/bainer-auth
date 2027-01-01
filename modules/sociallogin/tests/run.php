<?php
declare(strict_types=1);

use SimpleSAML\Auth\Source;
use SimpleSAML\Configuration;
use SimpleSAML\Module\sociallogin\Auth\Source\Social;

require dirname(__DIR__, 3) . '/vendor/autoload.php';
Configuration::setPreLoadedConfig(Configuration::loadFromArray([
    'module.enable' => ['authoauth2' => true, 'sociallogin' => true],
], 'test', 'simplesaml'));

// Exercise the real inheritance chain without starting an OAuth redirect.
$source = (new ReflectionClass(Social::class))->newInstanceWithoutConstructor();
$id = new ReflectionProperty(Source::class, 'authId');
$map = new ReflectionMethod(Social::class, 'convertResourceOwnerAttributes');
foreach (['google', 'microsoft', 'apple'] as $provider) {
    $id->setValue($source, $provider);
    $result = $map->invoke($source, ['sub' => '123', 'email' => 'test@example.org'], '');
    if ($result !== ['uid' => [$provider . ':123']]) {
        throw new RuntimeException('Incorrect subject mapping');
    }
}
foreach ([['google', null], ['google', ''], ['google', 123], ['unknown', '123']] as [$provider, $sub]) {
    $id->setValue($source, $provider);
    try {
        $map->invoke($source, ['sub' => $sub], '');
    } catch (RuntimeException) {
        continue;
    }
    throw new RuntimeException('Unexpected identity accepted');
}
echo "Social login checks passed.\n";
