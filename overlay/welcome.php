<?php
declare(strict_types=1);

use SimpleSAML\Module\accessui\Themes;

header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
$catalog = Themes::load();
$key = $catalog['default'];
$t = $catalog['themes'][$key];
$fr = ($_GET['language'] ?? 'fr') !== 'en';
$lang = $fr ? 'fr' : 'en';
function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="<?=$lang?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?=h($t['name'])?></title>
<link rel="stylesheet" href="/module.php/accessui/assets/access-v1.css">
<link rel="stylesheet" href="/module.php/accessui/assets/portal.css">
<?php if ($key==='velo514'): ?><link rel="stylesheet" href="/assets/velo514.css"><?php endif ?>
<?php if ($t['css']): ?><link rel="stylesheet" href="<?=h($t['css'])?>"><?php endif ?>
<?php if ($t['favicon']): ?><link rel="icon" href="<?=h($t['favicon'])?>"><?php endif ?>
</head>
<body class="welcome <?=h($t['mode'])?>">
<main>
<header><strong>
<?php if ($t['logo']): ?><img width="42" height="36" src="<?=h($t['logo'])?>" alt=""><?php endif ?>
<?=h($t['name'])?></strong>
<a href="?language=<?=$fr?'en':'fr'?>"><?=$fr?'English':'Français'?></a></header>
<div class="hero">
<svg viewBox="0 0 120 120" width="108" aria-hidden="true" fill="none" stroke="currentColor">
<circle cx="60" cy="60" r="58" opacity=".15"/><circle cx="60" cy="60" r="46" opacity=".25"/>
<path d="M60 26 87 36v20q0 24-27 38Q33 80 33 56V36Z" stroke-width="4" stroke-linejoin="round"/>
<path d="m48 59 8 8 17-18" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/></svg>
<h1><?=h($t[$lang.'Title'])?></h1>
<p><?=$fr?'Pour vous connecter, ouvrez votre application et sélectionnez « Se connecter ». Vous reviendrez ici pour choisir votre compte.':'Open your app and select “Sign in”. You’ll come back here to choose your account.'?></p>
</div>
<footer><span><?=$fr?'Service de connexion':'Sign-in service'?></span>
<a href="/module.php/admin/">Administration ↗</a></footer>
</main></body></html>
