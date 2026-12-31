<?php
namespace Taller;

final class ReporteCSV extends Reporte
{
    public function renderizar(array $datos): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="resumen_abonos.csv"');
        $salida = fopen('php://output','w');
        fwrite($salida,"\xEF\xBB\xBF");
        $fila = static fn(array $valores) => fputcsv($salida,$valores,';','"','');
        $fila(['Sede','Desde','Hasta','Abono','Solicitud','Venta','Fecha','Unidades','Importe PEN','Compensadas','Saldo','Reclamo']);
        $filtros = [$datos['cuenta']['sede'],$datos['desde'],$datos['hasta']];
        foreach ($datos['filas'] as $a) {
            $fila([...$filtros,$a['abono'],$a['solicitud'],$a['venta'],$a['fecha'],$a['unidades'],
                number_format((int)$a['monto_centavos']/100,2,'.',''),$a['compensadas'],$a['saldo'],$a['cierre']]);
        }
        [$registros,$unidades,$centavos] = $datos['totales'];
        $fila([...$filtros,'Total',$registros,'','',$unidades,number_format($centavos/100,2,'.',''),'','','']);
        fclose($salida);
    }
}
