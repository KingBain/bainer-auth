<?php
declare(strict_types=1);

// Used by build.sh only, in its private temporary staging directory.
$app = realpath($argv[1]);
$dir = dirname($app) . '/bainer-private';
if (!is_file($dir . "/blocked.txt") || file_exists($dir . "/settings.php") || file_exists($dir . "/ready")) throw new RuntimeException('Use a fresh build tree.');
$settings = require $dir . '/settings.example.php';
$settings['email'] = 'offline@example.org';
$settings['username'] = $settings['password'] = 'offline';
$settings['dsn'] = "sqlite:$dir/smoke.db";
foreach (['google','microsoft'] as $id) {
    $settings[$id] = ['clientId' => 'test', 'clientSecret' => 'offline'];
}
file_put_contents("$dir/settings.php", '<?php return ' . var_export($settings, true) . ';');
require "$app/vendor/autoload.php";
use SimpleSAML\Auth\Source;
use SimpleSAML\Module\oidc\Services\DatabaseMigration;
$migrations = new DatabaseMigration(SimpleSAML\Database::getInstance());
$migrations->migrate();
if (!$migrations->isMigrated()) throw new RuntimeException('Migration failed.');
foreach (['google', 'microsoft'] as $id) {
    $source = Source::getById($id);
    $url = $source->getProvider($source->getConfig())->getAuthorizationUrl();
    parse_str(parse_url($url, PHP_URL_QUERY), $query);
    if ($query['redirect_uri'] !== 'https://auth.bainer.ca/module.php/authoauth2/linkback'
        || $query['code_challenge_method'] !== 'S256') throw new RuntimeException('Bad authorization request.');
    $map = new ReflectionMethod($source, 'convertResourceOwnerAttributes');
    if ($map->invoke($source, ['sub'=>'123','email'=>'test@example.org'], '') !== ['uid'=>["$id:123"]]) {
        throw new RuntimeException('Incorrect subject mapping.');
    }
}
if (!Source::getById('riders') || !password_verify(trim(file_get_contents("$dir/initial-password.txt")),
    file_get_contents("$dir/admin.hash"))) throw new RuntimeException('Initialization failed.');
foreach (['multiauth:selectsource.twig', 'oidc:logout.twig', 'access.twig'] as $view) {
    $template = new SimpleSAML\XHTML\Template(SimpleSAML\Configuration::getInstance(), $view);
    $template->compile();
}
echo "Offline smoke checks passed.\n";
