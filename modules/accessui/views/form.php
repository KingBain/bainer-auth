<header><a href="<?=$escape($home)?>" target="_blank" rel="noopener">View welcome page ↗</a></header>
<h1>Branding &amp; Themes</h1>
<nav><?php foreach ($catalog['themes'] as $id=>$item): ?>
<a href="?theme=<?=rawurlencode($id)?>" aria-current="<?=$key === $id ? 'page':'false'?>"><?=$escape($id)?><?=$catalog['default']===$id?' · Default':''?></a>
<?php endforeach ?></nav>
<?php if (isset($error)): ?><p role="alert"><?=$escape($error)?></p>
<?php elseif ($saved): ?><p role="status">Saved. Changes are live.</p><?php endif ?>
<div class="layout">
<form method="post" enctype="multipart/form-data" id="settings">
<input type="hidden" name="csrf" value="<?=$escape($token)?>">
<label>Display name<input required maxlength="300" name="name" value="<?=$escape($t['name'])?>"></label>
<?php foreach (['fr'=>'Français','en'=>'English'] as $lang=>$label): ?>
<fieldset lang="<?=$lang?>"><legend><?=$label?></legend>
<label><?=$lang==='fr'?'Titre':'Heading'?><input required maxlength="300" name="<?=$lang?>Title" value="<?=$escape($t[$lang.'Title'])?>"></label>
<label>Message<textarea required maxlength="300" name="<?=$lang?>Text"><?=$escape($t[$lang.'Text'])?></textarea></label></fieldset>
<?php endforeach ?>
<label>Appearance<select name="mode"><?php foreach (['auto','light','dark'] as $mode): ?>
<option <?=$t['mode']===$mode?'selected':''?>><?=$mode?></option><?php endforeach ?></select></label>
<?php foreach (['accent'=>'Accent','colour'=>'Background colour'] as $field=>$label): ?>
<label><input type="checkbox" name="use<?=$field?>" <?=$t[$field]?'checked':''?>> <?=$label?>
<input type="color" name="<?=$field?>" value="<?=$escape($t[$field] ?: '#13796c')?>"></label>
<?php endforeach ?>
<fieldset><legend>Artwork</legend><p>PNG or JPEG · 2 MiB · up to 2400 × 2400</p>
<?php foreach (['logo','background','favicon'] as $field): ?>
<label><?=ucfirst($field)?><input type="file" name="<?=$field?>" data-url="<?=$escape($t[$field])?>" accept="image/png,image/jpeg"></label>
<?php if ($t[$field]): ?><label><input type="checkbox" name="clear<?=$field?>"> Remove current <?=$field?></label><?php endif ?>
<?php endforeach ?></fieldset>
<label>Save as a new theme (optional)<input name="copy" placeholder="e.g. cycling-club" pattern="[a-z][a-z0-9\-]{0,39}"></label>
<label><input type="checkbox" name="makeDefault"> Use for welcome page and unassigned apps</label>
<?php if ($clients): ?><fieldset><legend>Registered applications</legend>
<?php foreach ($clients as $id=>$name): ?>
<label><?=$escape((string)$name)?> · <?=$escape((string)$id)?><select name="assign[<?=$escape((string)$id)?>]">
<option value="">Use default</option>
<?php foreach ($catalog['themes'] as $slug=>$theme): ?>
<option <?=($catalog['clients'][$id]??'')===$slug?'selected':''?>><?=$escape($slug)?></option>
<?php endforeach ?></select></label>
<?php endforeach ?></fieldset><?php endif ?>
<button class="save">Save changes</button>
</form>
<aside><header>Live preview<select aria-label="Preview language" id="language"><option>fr</option><option>en</option></select></header>
<div class="preview" data-theme="<?=$escape($key)?>"><article><header><strong><img width="40" height="28" alt=""><span></span></strong></header>
<h1></h1><p></p><div class="providers"><button disabled></button><button disabled></button></div></article></div></aside>
</div>
