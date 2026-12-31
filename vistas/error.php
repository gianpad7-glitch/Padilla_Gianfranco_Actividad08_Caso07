<h1>Resultado de la operación</h1>
<p class="error"><strong><?= $h($codigo) ?></strong> · <?= $h($mensaje) ?></p>
<?php if ($reintento): ?><form method="post" action="index.php">
<?php $campos=['csrf'=>$csrf]+$reintento; require __DIR__.'/ocultos.php'; ?>
<button name="accion" value="confirmar">Reintentar con la misma clave y datos</button></form><?php endif; ?>
<p><a href="index.php">Volver al inicio</a></p>
