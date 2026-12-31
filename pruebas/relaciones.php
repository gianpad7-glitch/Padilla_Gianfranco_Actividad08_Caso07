<?php
declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

use Taller\ErrorOperacion;
use Taller\Reclamo;
use Taller\Revision;

$reclamo = new Reclamo(9,9,'Abierto');
echo "Reclamo {$reclamo->id} → venta {$reclamo->ventaId}\n";

$revision = new Revision(101,1);
$revision->agregar(1);
$revision->agregar(2);
foreach ($revision->detalles() as $detalle) {
    echo "Dueño {$detalle->solicitudId}, versión {$detalle->version}, línea {$detalle->linea}: {$detalle->unidades}\n";
}
try {
    $revision->agregar(0);
    exit(1);
} catch (ErrorOperacion $error) {
    echo "Rechazo {$error->getCode()}: {$error->getMessage()}\n";
}
echo 'Líneas conservadas: '.count($revision->detalles()).PHP_EOL;
