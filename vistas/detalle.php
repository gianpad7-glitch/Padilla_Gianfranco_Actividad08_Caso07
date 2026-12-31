<h1>Solicitud #<?= $h($s['id']) ?> · Venta <?= $h($venta['folio']) ?></h1>
<p><strong><?= $h($s['estado']) ?></strong> · Versión <?= $h($s['version']) ?> · Reclamo <?= $h($reclamo->estado) ?></p>
<div class="panel"><h2>Venta y saldo vigente</h2>
<p>Vendidas <strong><?= $h($venta['vendidas']) ?></strong> · Recibidas <strong><?= $h($venta['recibidas']) ?></strong> · Compensadas <strong><?= $h($venta['compensadas']) ?></strong>
· Saldo <strong><?= $h($venta['vendidas']-$venta['recibidas']-$venta['compensadas']) ?></strong> · Precio neto S/ <?= $dinero($venta['precio_centavos']) ?></p></div>
<?php if ($abono): ?>
<section class="panel abono"><h2>Comprobante #<?= $h($abono['id']) ?> · S/ <?= $dinero($abono['monto_centavos']) ?></h2>
<p><?= $h($abono['unidades']) ?> unidades abonadas · Compensadas de <?= $h($abono['compensadas_antes']) ?> a <?= $h($abono['compensadas_despues']) ?>
· Saldo <?= $h($abono['saldo']) ?> · Reclamo <?= $h($abono['cierre']) ?></p>
<p><?= $h($abono['fecha']) ?> · Precio neto usado S/ <?= $dinero($abono['precio_centavos']) ?></p></section>
<?php endif; ?>
<?php foreach ($revisiones as $rev): ?>
<section class="panel"><h2>Propuesta · Versión <?= $h($rev['version']) ?></h2><p><?= $h($rev['motivo']) ?></p>
<?php $total=0; ?><ul>
<?php foreach ($detalle as $d): if ((int)$d['version']!==(int)$rev['version']) continue; $total+=(int)$d['unidades']; ?>
<li>Línea <?= $h($d['linea']) ?> · <?= $h($d['unidades']) ?> unidades</li><?php endforeach; ?>
</ul><p>Total propuesto <strong><?= $h($total) ?></strong></p></section>
<?php endforeach; ?>
<?php if ($cuenta['rol']==='supervisor' && $s['estado']==='En revisión'): ?>
<section class="panel"><h2>Decisión</h2><form method="post" action="index.php">
<?php $campos=['csrf'=>$csrf,'id'=>$s['id'],'version'=>$s['version'],'clave'=>bin2hex(random_bytes(16))]; require __DIR__.'/ocultos.php'; ?>
<label>Nota de confirmación <input name="nota" maxlength="150"></label><button name="accion" value="confirmar">Confirmar abono</button>
<label>Motivo de devolución <input name="motivo" maxlength="150"></label><button name="accion" value="devolver">Devolver para corrección</button>
</form></section>
<?php elseif ($cuenta['rol']==='operador' && (int)$cuenta['id']===(int)$s['autor_id'] && $s['estado']==='Devuelta'): ?>
<p><a href="?accion=corregir&amp;id=<?= $h($s['id']) ?>">Editar y reenviar</a></p><?php endif; ?>
<?php if ($abono && $cuenta['rol']==='supervisor' && (int)$cuenta['id']===(int)$abono['cuenta_id']): ?>
<details class="panel"><summary>Comprobar reintento de este abono</summary><form method="post" action="index.php">
<?php $campos=['csrf'=>$csrf,'id'=>$s['id'],'version'=>$abono['version'],'clave'=>$abono['clave']]; require __DIR__.'/ocultos.php'; ?>
<label>Nota original <input name="nota" maxlength="150" value="<?= $h($abono['nota']) ?>"></label>
<button name="accion" value="confirmar">Reenviar con la misma clave</button></form></details>
<?php endif; ?>
<section class="panel"><h2>Historial</h2><ul>
<?php foreach ($historial as $m): ?><li><?= $h($m['fecha']) ?> · <?= $h($m['usuario']) ?> · <?= $h($m['accion']) ?> · <?= $h($m['nota']) ?></li><?php endforeach; ?>
</ul></section>
