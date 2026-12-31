<?php
namespace Taller;

final class ServicioReclamo
{
    public function __construct(private Repositorio $r) {}

    private function exigir(bool $valido, int $codigo, string $mensaje): void
    {
        if (!$valido) {
            throw new ErrorOperacion($mensaje,$codigo);
        }
    }

    public function contexto(array $cuenta, int $id, bool $bloquear=false): array
    {
        $s = $this->r->fila('SELECT * FROM solicitud WHERE id=?'.($bloquear ? ' FOR UPDATE' : ''),[$id]);
        $this->exigir($s!==null,404,'Solicitud inexistente.');
        [$reclamo,$venta] = $this->origen($cuenta,(int)$s['reclamo_id'],$bloquear);
        return [$s,$reclamo,$venta];
    }

    public function origen(array $cuenta, int $id, bool $bloquear=false): array
    {
        $fila = $this->r->fila('SELECT * FROM reclamo WHERE id=?'.($bloquear ? ' FOR UPDATE' : ''),[$id]);
        $this->exigir($fila!==null,404,'Reclamo inexistente.');
        $reclamo = new Reclamo((int)$fila['id'],(int)$fila['venta_id'],$fila['estado']);
        $venta = $this->r->fila('SELECT * FROM venta WHERE id=?'.($bloquear ? ' FOR UPDATE' : ''),[$reclamo->ventaId]);
        $this->exigir($venta && (int)$venta['sede_id']===(int)$cuenta['sede_id'],403,'El expediente pertenece a otra sede.');
        return [$reclamo,$venta];
    }

    private function decision(array $cuenta, array $s): void
    {
        $this->exigir($cuenta['rol']==='supervisor',403,'Se requiere un supervisor.');
        $this->exigir((int)$s['autor_id']!==(int)$cuenta['id'],403,'El autor no puede decidir su propia solicitud.');
    }

    private function saldo(array $venta): int
    {
        return (int)$venta['vendidas']-(int)$venta['recibidas']-(int)$venta['compensadas'];
    }

    private function validarCantidad(int $total, int $disponible): void
    {
        $this->exigir($total>0 && $total<=$disponible,409,'La cantidad reclamada supera el saldo o no es positiva.');
    }

    private function registrar(int $id, array $cuenta, string $accion, string $nota): void
    {
        $this->r->ejecutar('INSERT INTO historial (solicitud_id,cuenta_id,fecha,accion,nota) VALUES (?,?,NOW(),?,?)',
            [$id,$cuenta['id'],$accion,$nota]);
    }

    public function enviar(array $cuenta, int $id, int $reclamoId, int $version, array $cantidades, string $motivo): int
    {
        $this->exigir($cuenta['rol']==='operador',403,'Se requiere un operador.');
        return $this->r->transaccion(function () use ($cuenta,$id,$reclamoId,$version,$cantidades,$motivo) {
            $s = null;
            if ($id) {
                [$s,$reclamo,$venta] = $this->contexto($cuenta,$id,true);
                $this->exigir((int)$s['autor_id']===(int)$cuenta['id'],403,'Solo el autor puede corregir.');
                $this->exigir($s['estado']==='Devuelta' && (int)$s['version']===$version,409,'La solicitud cambió.');
            } else {
                [$reclamo,$venta] = $this->origen($cuenta,$reclamoId,true);
            }
            $this->exigir($reclamo->estado==='Abierto',409,'El reclamo está cerrado.');
            $this->exigir($motivo!=='',400,'Describe el motivo de la propuesta.');
            $total = array_sum($cantidades);
            $this->validarCantidad($total,$this->saldo($venta));
            if ($s) {
                ++$version;
                $this->r->ejecutar("UPDATE solicitud SET version=?,estado='En revisión' WHERE id=?",[$version,$id]);
            } else {
                $version = 1;
                $this->r->ejecutar("INSERT INTO solicitud (reclamo_id,autor_id,version,estado) VALUES (?,?,1,'En revisión')",
                    [$reclamo->id,$cuenta['id']]);
                $id = $this->r->id();
            }
            $revision = new Revision($id,$version);
            foreach ($cantidades as $unidades) {
                $revision->agregar($unidades);
            }
            $this->r->ejecutar('INSERT INTO revision VALUES (?,?,?)',[$id,$version,$motivo]);
            foreach ($revision->detalles() as $d) {
                $this->r->ejecutar('INSERT INTO detalle VALUES (?,?,?,?)',[$d->solicitudId,$d->version,$d->linea,$d->unidades]);
            }
            $this->registrar($id,$cuenta,$s ? 'Reenviada a revisión' : 'Enviada a revisión','Versión '.$version);
            return $id;
        });
    }

    public function devolver(array $cuenta, int $id, int $version, string $motivo): void
    {
        $this->r->transaccion(function () use ($cuenta,$id,$version,$motivo) {
            [$s] = $this->contexto($cuenta,$id,true);
            $this->decision($cuenta,$s);
            $this->exigir($s['estado']==='En revisión' && (int)$s['version']===$version,409,'La solicitud cambió o ya fue decidida.');
            $this->exigir($motivo!=='',400,'Indica el motivo de devolución.');
            $this->r->ejecutar("UPDATE solicitud SET estado='Devuelta' WHERE id=?",[$id]);
            $this->registrar($id,$cuenta,'Devuelta',$motivo);
        });
    }

    public function confirmar(array $cuenta, int $id, int $version, string $clave, string $nota): int
    {
        $this->exigir((bool)preg_match('/^[a-f0-9]{32}$/D',$clave),400,'Clave de envío inválida.');
        $huella = hash('sha256',serialize([$id,$version,$nota]));
        try {
            return $this->r->transaccion(function () use ($cuenta,$id,$version,$clave,$nota,$huella) {
                // Se bloquea también Venta, el acumulado compartido por expedientes diferentes.
                [$s,$reclamo,$venta] = $this->contexto($cuenta,$id,true);
                $this->decision($cuenta,$s);
                $anterior = $this->r->fila('SELECT * FROM confirmacion WHERE cuenta_id=? AND clave=?',[$cuenta['id'],$clave]);
                if ($anterior) {
                    $this->exigir((int)$anterior['solicitud_id']===$id && hash_equals($anterior['huella'],$huella),409,'La clave se reutilizó con otros datos.');
                    return (int)$anterior['abono_id'];
                }
                $this->exigir($s['estado']==='En revisión' && (int)$s['version']===$version,409,'La solicitud cambió de versión o ya fue decidida.');
                $this->exigir($reclamo->estado==='Abierto',409,'El reclamo está cerrado.');
                $detalle = $this->r->filas('SELECT unidades FROM detalle WHERE solicitud_id=? AND version=? ORDER BY linea',[$id,$version]);
                $total = array_sum(array_column($detalle,'unidades'));
                $pendiente = $this->saldo($venta);
                $this->validarCantidad($total,$pendiente);
                $resto = $pendiente-$total;
                $compensadas = (int)$venta['compensadas']+$total;
                $monto = $total*(int)$venta['precio_centavos'];
                $estado = $resto===0 ? 'Cerrado' : 'Abierto';

                $this->r->ejecutar('INSERT INTO abono (solicitud_id,version,cuenta_id,venta_id,sede_id,unidades,precio_centavos,monto_centavos,
                    vendidas,recibidas,compensadas_antes,compensadas_despues,saldo,cierre,fecha,nota)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),?)',
                    [$id,$version,$cuenta['id'],$venta['id'],$venta['sede_id'],$total,$venta['precio_centavos'],$monto,
                     $venta['vendidas'],$venta['recibidas'],$venta['compensadas'],$compensadas,$resto,$estado,$nota]);
                $abono = $this->r->id();
                $this->r->ejecutar('UPDATE venta SET compensadas=? WHERE id=?',[$compensadas,$venta['id']]);
                $this->r->ejecutar('UPDATE reclamo SET estado=? WHERE id=?',[$estado,$reclamo->id]);
                $this->r->ejecutar("UPDATE solicitud SET estado='Confirmada',version=version+1 WHERE id=?",[$id]);
                $this->r->ejecutar('INSERT INTO confirmacion VALUES (?,?,?,?,?)',[$cuenta['id'],$clave,$id,$huella,$abono]);
                $this->registrar($id,$cuenta,'Abono confirmado','Comprobante #'.$abono);
                return $abono;
            });
        } catch (\PDOException $e) {
            if (in_array((int)($e->errorInfo[1] ?? 0),[1062,1205,1213],true)) {
                throw new ErrorOperacion('Conflicto de confirmación. Consulta el estado vigente.',409,$e);
            }
            throw $e;
        }
    }
}
