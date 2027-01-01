<?php
// Merge into config/config.php after the main $config array.
$config['module.enable']['accessui'] = true;
$config['module.enable']['admin'] = true;
$config['theme.use'] = 'accessui:modern';
$config['theme.controller'] = \SimpleSAML\Module\accessui\Branding::class;
$config['accessui.storage'] = 'data/accessui';
$config['accessui.themes'] = ['default' => ['name' => 'Example organisation']];

// Optional client-specific sign-in page. Match your MultiAuth source and destination ID.
// $config['module.enable']['multiauth'] = true;
// $config['accessui.source'] = 'my-login';
// $config['accessui.themes']['portal'] = ['name' => 'Member portal'];
// $config['accessui.applications'] = ['client-id' => 'Member portal'];
// $config['accessui.clients'] = ['client-id' => 'portal'];
// $config['accessui.oidc'] = true; // Load migrated OIDC clients from the SSP database.
