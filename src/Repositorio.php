<?php
namespace Taller;

interface Repositorio
{
    public function fila(string $sql, array $datos = []): ?array;
    public function filas(string $sql, array $datos = []): array;
    public function ejecutar(string $sql, array $datos = []): void;
    public function id(): int;
    public function transaccion(callable $operacion): mixed;
}
