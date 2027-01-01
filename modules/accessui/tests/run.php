<?php

declare(strict_types=1);

use SimpleSAML\Configuration;
use SimpleSAML\Module\accessui\Branding;
use SimpleSAML\Module\accessui\Controller\Editor;
use SimpleSAML\Module\accessui\Themes;
use SimpleSAML\Module\multiauth\Auth\Source\MultiAuth;

require dirname(__DIR__, 3) . '/vendor/autoload.php';
$dir = sys_get_temp_dir() . '/accessui-' . bin2hex(random_bytes(10));
$config = ['baseurlpath' => 'https://example.org/sso/'];
require dirname(__DIR__) . '/examples/config.php';
$config['accessui.storage'] = $dir;
$config['module.enable']['multiauth'] = true;
Configuration::setPreLoadedConfig(Configuration::loadFromArray($config, 'test', 'simplesaml'));

try {
    $data = [];
    (new Branding())->display($data);
    if (
        $data['accessEditor'] !== 'https://example.org/sso/module.php/accessui/branding'
        || $data['skin']['name'] !== 'Example organisation' || $data['accessStyle'] !== ''
    ) {
        throw new RuntimeException('Unexpected defaults or editor URL');
    }
    $catalog = Themes::load();
    $input = $catalog['themes']['default'];
    $input['useaccent'] = 'on';
    $input['accent'] = '#115588';
    $input['copy'] = 'portal';
    $input['assign'] = ['app' => 'portal'];
    Themes::save($catalog, 'default', $input, []);
    $saved = Themes::load();
    $state = [MultiAuth::AUTHID => 'login', 'Destination' => ['entityid' => 'app']];
    foreach (['login' => 'portal', 'other' => 'default'] as $source => $expected) {
        if (Branding::resolve($state, $saved['clients'], $saved['themes'], 'default', $source) !== $expected) {
            throw new RuntimeException('Incorrect client theme');
        }
    }
    $editor = new Editor();
    $url = $saved['themes']['portal']['css'];
    if (
        !str_starts_with($url, '/sso/module.php/accessui/media/')
        || $editor->media(basename($url))->getStatusCode() !== 200
        || $editor->media('themes.json')->getStatusCode() !== 404
    ) {
        throw new RuntimeException('Incorrect media handling');
    }
    $saved['themes']['portal']['css'] = 'https://old.example/accessui/media/' . basename($url);
    file_put_contents($dir . '/themes.json', json_encode($saved, JSON_THROW_ON_ERROR));
    if (Themes::load()['themes']['portal']['css'] !== $url) {
        throw new RuntimeException('Stored media URL retained a previous host');
    }
    $input['accent'] = 'invalid';
    try {
        Themes::save($catalog, 'default', $input, []);
        throw new RuntimeException('Invalid colour accepted');
    } catch (InvalidArgumentException) {
    }
} finally {
    foreach (glob($dir . '/*') as $file) {
        unlink($file);
    }
    if (is_dir($dir)) {
        rmdir($dir);
    }
}
echo "Access UI checks passed.\n";
