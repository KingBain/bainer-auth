<?php
declare(strict_types=1);

use SimpleSAML\Module\accessui\Themes;
use SimpleSAML\Session;
use SimpleSAML\Database;
use SimpleSAML\Utils\Auth;

header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; img-src 'self' blob:; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
$auth = new Auth();
$auth->requireAdmin();
if (!$auth->isAdmin()) { http_response_code(403); exit; }

$session = Session::getSessionFromRequest();
$token = $session->getData('branding', 'token', false);
if (!$token) {
    $token = bin2hex(random_bytes(32));
    $session->setData('branding', 'token', $token);
}
$catalog = Themes::load();
$key = $_GET['theme'] ?? $catalog['default'];
if (!is_string($key) || !isset($catalog['themes'][$key])) { http_response_code(404); exit; }
$db = Database::getInstance();
$table = $db->applyPrefix('oidc_client');
$clients = $db->read("SELECT id, name FROM $table ORDER BY name")->fetchAll(PDO::FETCH_KEY_PAIR);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($token, $_POST['csrf'])) {
        http_response_code(403); exit;
    }
    $input = $_POST;
    $input['assign'] = array_intersect_key($input['assign'] ?? [], $clients);
    try {
        $key = Themes::save($catalog, $key, $input, $_FILES);
        header('Location: /admin/branding?saved=1&theme=' . rawurlencode($key), true, 303);
        exit;
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    }
}
$site = $catalog['themes'][$catalog['default']];
$t = $catalog['themes'][$key];
function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Branding &amp; Themes</title>
<link rel="stylesheet" href="/assets/access-v1.css">
<link rel="stylesheet" href="/assets/portal.css">
<?php if ($catalog['default']==='velo514'): ?><link rel="stylesheet" href="/assets/velo514.css"><?php endif ?>
<?php if ($site['css']): ?><link rel="stylesheet" href="<?=h($site['css'])?>"><?php endif ?>
<?php if ($site['favicon']): ?><link rel="icon" href="<?=h($site['favicon'])?>"><?php endif ?>
<script defer src="/assets/editor.js"></script>
<body class="editor <?=h($site['mode'])?>"><main>
<strong><?php if ($site['logo']): ?><img width="42" height="36" alt="" src="<?=h($site['logo'])?>"><?php endif ?><?=h($site['name'])?></strong>
<header><a href="/admin/">← Administration</a><a href="/" target="_blank" rel="noopener">View welcome page ↗</a></header>
<h1>Branding &amp; Themes</h1>
<nav><?php foreach ($catalog['themes'] as $id=>$item): ?>
<a href="?theme=<?=rawurlencode($id)?>" aria-current="<?=$key === $id ? 'page':'false'?>"><?=h($id)?><?=$catalog['default']===$id?' · Default':''?></a>
<?php endforeach ?></nav>
<?php if (isset($error)): ?><p role="alert"><?=h($error)?></p>
<?php elseif (isset($_GET['saved'])): ?><p role="status">Saved. Changes are live.</p><?php endif ?>
<div class="layout">
<form method="post" enctype="multipart/form-data" id="settings">
<input type="hidden" name="csrf" value="<?=h($token)?>">
<label>Display name<input required maxlength="300" name="name" value="<?=h($t['name'])?>"></label>
<?php foreach (['fr'=>'Français','en'=>'English'] as $lang=>$label): ?>
<fieldset lang="<?=$lang?>"><legend><?=$label?></legend>
<label><?=$lang==='fr'?'Titre':'Heading'?><input required maxlength="300" name="<?=$lang?>Title" value="<?=h($t[$lang.'Title'])?>"></label>
<label>Message<textarea required maxlength="300" name="<?=$lang?>Text"><?=h($t[$lang.'Text'])?></textarea></label></fieldset>
<?php endforeach ?>
<label>Appearance<select name="mode"><?php foreach (['auto','light','dark'] as $mode): ?>
<option <?=$t['mode']===$mode?'selected':''?>><?=$mode?></option><?php endforeach ?></select></label>
<?php foreach (['accent'=>'Accent','colour'=>'Background colour'] as $field=>$label): ?>
<label><input type="checkbox" name="use<?=$field?>" <?=$t[$field]?'checked':''?>> <?=$label?>
<input type="color" name="<?=$field?>" value="<?=h($t[$field] ?: '#13796c')?>"></label>
<?php endforeach ?>
<fieldset><legend>Artwork</legend><p>PNG or JPEG · 2 MiB · up to 2400 × 2400</p>
<?php foreach (['logo','background','favicon'] as $field): ?>
<label><?=ucfirst($field)?><input type="file" name="<?=$field?>" data-url="<?=h($t[$field])?>" accept="image/png,image/jpeg"></label>
<?php if ($t[$field]): ?><label><input type="checkbox" name="clear<?=$field?>"> Remove current <?=$field?></label><?php endif ?>
<?php endforeach ?></fieldset>
<label>Save as a new theme (optional)<input name="copy" placeholder="e.g. cycling-club" pattern="[a-z][a-z0-9\-]{0,39}"></label>
<label><input type="checkbox" name="makeDefault"> Use for welcome page and unassigned apps</label>
<fieldset><legend>Registered applications</legend>
<?php foreach ($clients as $id=>$name): ?>
<label><?=h((string)$name)?> · <?=h((string)$id)?><select name="assign[<?=h((string)$id)?>]">
<option value="">Use default</option>
<?php foreach ($catalog['themes'] as $slug=>$theme): ?>
<option <?=($catalog['clients'][$id]??'')===$slug?'selected':''?>><?=h($slug)?></option>
<?php endforeach ?></select></label>
<?php endforeach ?></fieldset>
<button class="save">Save changes</button>
</form>
<aside><header>Live preview<select aria-label="Preview language" id="language"><option>fr</option><option>en</option></select></header>
<div class="preview" data-theme="<?=h($key)?>"><article><header><strong><img width="40" height="28" alt=""><span></span></strong></header>
<h1></h1><p></p><div class="providers"><button disabled></button><button disabled></button></div></article></div></aside>
</div></main></body></html>
