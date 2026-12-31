<?php
namespace Taller;

use PDO;
use PDOStatement;

final class RepositorioPDO implements Repositorio
{
    public function __construct(private PDO $db) {}

    private function consulta(string $sql, array $datos): PDOStatement
    {
        $sentencia = $this->db->prepare($sql);
        $sentencia->execute($datos);
        return $sentencia;
    }

    public function fila(string $sql, array $datos = []): ?array
    {
        $q = $this->consulta($sql,$datos);
        $fila = $q->fetch();
        $q->closeCursor();
        return $fila ?: null;
    }

    public function filas(string $sql, array $datos = []): array
    {
        $q = $this->consulta($sql,$datos);
        $filas = $q->fetchAll();
        $q->closeCursor();
        return $filas;
    }

    public function ejecutar(string $sql, array $datos = []): void
    {
        $this->consulta($sql,$datos)->closeCursor();
    }

    public function id(): int
    {
        return (int)$this->db->lastInsertId();
    }

    public function transaccion(callable $operacion): mixed
    {
        $this->db->beginTransaction();
        try {
            $valor = $operacion();
            $this->db->commit();
            return $valor;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
