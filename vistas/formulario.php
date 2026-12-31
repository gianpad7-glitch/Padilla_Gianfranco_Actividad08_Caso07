<h1><?= $s ? 'Corregir solicitud #'.$h($s['id']) : 'Nueva solicitud' ?> · <?= $h($venta['folio']) ?></h1>
<p>Saldo vigente: <?= $h($venta['vendidas']-$venta['recibidas']-$venta['compensadas']) ?> unidades</p>
<form class="panel ingreso" method="post" action="index.php">
<?php $campos=['csrf'=>$csrf,'id'=>$s['id'] ?? 0,'version'=>$s['version'] ?? 0,'reclamo'=>$reclamo->id]; require __DIR__.'/ocultos.php'; ?>
<label>Motivo de la propuesta <textarea name="origen" maxlength="200" required><?= $h($revision['motivo'] ?? '') ?></textarea></label>
<?php for ($i=0;$i<4;++$i): ?>
<label>Unidades · Línea <?= $i+1 ?><input type="number" name="unidades[]" min="1" max="100000000" step="1" value="<?= $h($lineas[$i]['unidades'] ?? '') ?>"></label>
<?php endfor; ?>
<button name="accion" value="enviar">Enviar a revisión</button></form>
