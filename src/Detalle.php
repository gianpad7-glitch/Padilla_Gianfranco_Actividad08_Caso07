<?php
namespace Taller;

final class Detalle
{
    public function __construct(
        public readonly int $solicitudId,
        public readonly int $version,
        public readonly int $linea,
        public readonly int $unidades
    ) {}
}
