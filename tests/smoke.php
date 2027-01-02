<?php
declare(strict_types=1);

// Use only with a disposable, fully assembled staging directory.
$app = realpath($argv[1]);
$dir = dirname($app) . '/private';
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
use SimpleSAML\Module\accessui\Branding;
use SimpleSAML\Module\multiauth\Auth\Source\MultiAuth;

$clients = ['registered' => 'velo514', 'unsupported' => 'unlisted'];
$state = [MultiAuth::AUTHID => 'riders', 'Destination' => ['entityid' => 'registered']];
$_GET['client_id'] = 'registered';
foreach ([
    [$state, 'velo514'],
    [[], 'default'],
    [['Destination' => ['entityid' => 'other']] + $state, 'default'],
    [['Destination' => ['entityid' => 'unsupported']] + $state, 'default'],
    [[MultiAuth::AUTHID => 'admin'] + $state, 'default'],
] as [$input, $expected]) {
    if (Branding::resolve($input, $clients, ['velo514'=>true], 'default', 'riders') !== $expected) throw new RuntimeException('Incorrect branding.');
}
unset($_GET['client_id']);
foreach (['fr', 'en'] as $language) {
    $file = "$app/modules/accessui/locales/$language/LC_MESSAGES/accessui.po";
    $catalogue = (new Gettext\Loader\PoLoader())->loadFile($file);
    foreach (['accessui.switch_language', 'Continue with %provider%'] as $key) {
        if (!$catalogue->find(null, $key)?->getTranslation()) throw new RuntimeException("Missing $language $key");
    }
}

use SimpleSAML\Module\accessui\Themes;

$db = SimpleSAML\Database::getInstance();
$db->read('SELECT id, name FROM ' . $db->applyPrefix('oidc_client'));
$catalog = Themes::load();
$input = $catalog['themes']['default'] + ['copy'=>'club', 'makeDefault'=>'on', 'assign'=>['registered'=>'club']];
$input['useaccent'] = 'on';
$input['accent'] = '#226644';
Themes::save($catalog, 'default', $input, []);
$saved = Themes::load();
if ($saved['default'] !== 'club' || Branding::resolve($state, $saved['clients'], $saved['themes'], 'default', 'riders') !== 'club'
    || !is_file("$dir/branding/" . basename($saved['themes']['club']['css']))) {
    throw new RuntimeException('Theme persistence failed.');
}
$input['accent'] = 'red; display:none';
try {
    Themes::save($catalog, 'default', $input, []);
    throw new RuntimeException('Invalid colour accepted.');
} catch (InvalidArgumentException) {
    // Expected.
}
// Render the shared layout using the saved default, without a rider state.
$context = [
    'currentLanguage'=>'fr', 'isRTL'=>false, 'pagetitle'=>'Administration',
    'templateId'=>'admin-test', 'hideLanguageBar'=>false, 'queryParams'=>[],
];
(new Branding())->display($context);
$layout = new SimpleSAML\XHTML\Template(SimpleSAML\Configuration::getInstance(), 'base.twig');
$html = $layout->getTwig()->render('base.twig', $context);
foreach (['gateway-panel', '/assets/site.css', 'gateway-brand', $saved['themes']['club']['css']] as $marker) {
    if (!str_contains($html, $marker)) throw new RuntimeException("Missing shared theme marker: $marker");
}
foreach (['admin:config.twig', 'oidc:base.twig', 'error.twig'] as $view) {
    (new SimpleSAML\XHTML\Template(SimpleSAML\Configuration::getInstance(), $view))->compile();
}
$editor = new SimpleSAML\XHTML\Template(SimpleSAML\Configuration::getInstance(), 'branding.twig');
$editor->data['editorForm'] = new Twig\Markup('<form id="settings"></form>', 'UTF-8');
$menu = new SimpleSAML\Module\admin\Controller\Menu();
$menu->addOption('logout', '/logout-test', 'Log out');
$menu->insert($editor);
$editorHtml = $editor->getTwig()->render('branding.twig', $editor->data + $context);
foreach (['gateway-brand', 'frontpage-menu', '/admin/test', '/logout-test', '/module.php/accessui/branding" aria-current="page"', 'id="settings"'] as $marker) {
    if (!str_contains($editorHtml, $marker)) throw new RuntimeException("Missing editor navigation: $marker");
}
echo "Offline smoke checks passed.\n";
