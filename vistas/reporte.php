<h1>Resumen de abonos · <?= $h($cuenta['sede']) ?></h1>
<form class="panel" method="get" action="index.php">
<input type="hidden" name="accion" value="reporte"><input type="hidden" name="sede" value="<?= $h($sede) ?>">
<label>Desde <input name="desde" type="date" value="<?= $h($desde) ?>" required></label>
<label>Hasta <input name="hasta" type="date" value="<?= $h($hasta) ?>" required></label>
<button>Consultar</button> <button name="formato" value="csv">Exportar CSV</button></form>
<div class="panel"><table><thead><tr><th>Abono</th><th>Solicitud</th><th>Venta</th><th>Fecha</th><th>Unidades</th><th>Importe</th><th>Compensadas</th><th>Saldo</th><th>Reclamo</th></tr></thead><tbody>
<?php foreach ($filas as $f): ?><tr>
<?php foreach ($f as $campo=>$dato): ?><td><?= $campo==='monto_centavos' ? 'S/ '.$dinero($dato) : $h($dato) ?></td><?php endforeach; ?>
</tr><?php endforeach; ?></tbody>
<tfoot><tr><th colspan="4">Total · <?= $h($totales[0]) ?> abonos</th><th><?= $h($totales[1]) ?></th><th>S/ <?= $dinero($totales[2]) ?></th><th colspan="3"></th></tr></tfoot>
</table><?php if (!$filas): ?><p>Sin abonos en el período seleccionado.</p><?php endif; ?></div>
