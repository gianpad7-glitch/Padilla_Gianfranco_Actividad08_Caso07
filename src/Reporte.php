<?php
namespace Taller;

abstract class Reporte
{
    public function __construct(private Repositorio $r) {}

    final public function preparar(int $sede, string $desde, string $hasta): array
    {
        $filas = $this->r->filas('CALL resumen_abonos(?,?,?)',[$sede,$desde,$hasta]);
        return ['filas'=>$filas,'totales'=>[
            count($filas),array_sum(array_column($filas,'unidades')),array_sum(array_column($filas,'monto_centavos'))
        ]];
    }

    abstract public function renderizar(array $datos): void;
}
