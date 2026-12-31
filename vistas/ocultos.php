<?php foreach ($campos as $nombre=>$valor): ?>
<input type="hidden" name="<?= $h($nombre) ?>" value="<?= $h($valor) ?>">
<?php endforeach; ?>
