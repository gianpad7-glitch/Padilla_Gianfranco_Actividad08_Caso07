<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reclamos por faltantes</title><link rel="stylesheet" href="estilo.css"></head>
<body><header><nav><a href="index.php">Reclamos por faltantes</a>
<?php if ($cuenta): ?><span><?= $h($cuenta['usuario']) ?> · <?= $h($cuenta['sede']) ?></span>
<form method="post" action="index.php"><input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
<button name="accion" value="salir">Salir</button></form><?php endif; ?>
</nav></header><main><?php require __DIR__.'/'.$pagina.'.php'; ?></main></body></html>
