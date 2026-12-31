<?php
namespace Taller;

final class Revision
{
    /** @var list<Detalle> */
    private array $detalles = [];

    public function __construct(public readonly int $solicitudId, public readonly int $version) {}

    public function agregar(int $unidades): void
    {
        if ($unidades < 1) {
            throw new ErrorOperacion('Cada línea debe tener unidades positivas.',409);
        }
        $this->detalles[] = new Detalle($this->solicitudId,$this->version,count($this->detalles)+1,$unidades);
    }

    public function detalles(): array
    {
        return $this->detalles;
    }
}
