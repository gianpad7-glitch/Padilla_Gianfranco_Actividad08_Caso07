<?php
namespace Taller;

final class ReporteHTML extends Reporte
{
    public function renderizar(array $datos): void
    {
        $h = static fn(mixed $x): string => htmlspecialchars((string)$x,ENT_QUOTES | ENT_SUBSTITUTE,'UTF-8');
        $dinero = static fn(mixed $x): string => number_format((int)$x/100,2,'.','');
        extract($datos,EXTR_SKIP);
        $pagina = 'reporte';
        require __DIR__.'/../vistas/base.php';
    }
}
