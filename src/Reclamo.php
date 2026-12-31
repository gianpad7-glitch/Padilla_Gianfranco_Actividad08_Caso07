<?php
namespace Taller;

final class Reclamo
{
    public function __construct(public readonly int $id, public readonly int $ventaId, public readonly string $estado) {}
}
