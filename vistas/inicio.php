<h1>Solicitudes de compensación</h1>
<?php if (!$cuenta): ?>
<form class="panel ingreso" method="post" action="index.php">
<input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
<label>Usuario <input name="usuario" autocomplete="username" required></label>
<label>Contraseña <input name="password" type="password" autocomplete="current-password" required></label>
<button name="accion" value="entrar">Ingresar</button>
</form>
<?php else: ?>
<?php if ($cuenta['rol']==='auditoria'): ?><p><a href="?accion=reporte">Resumen y CSV</a></p><?php endif; ?>
<div class="panel"><table><thead><tr><th>Solicitud</th><th>Venta</th><th>Estado</th><th>Versión</th></tr></thead><tbody>
<?php foreach ($solicitudes as $s): ?>
<tr><td><a href="?accion=detalle&amp;id=<?= $h($s['id']) ?>">#<?= $h($s['id']) ?></a></td><td><?= $h($s['folio']) ?></td>
<td><?= $h($s['estado']) ?></td><td><?= $h($s['version']) ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php if ($cuenta['rol']==='operador'): ?>
<section class="panel"><h2>Reclamos abiertos</h2><ul>
<?php foreach ($reclamos as $r): ?><li><a href="?accion=nuevo&amp;reclamo=<?= $h($r['id']) ?>">Nueva solicitud para <?= $h($r['folio']) ?></a></li><?php endforeach; ?>
</ul></section><?php endif; endif; ?>
