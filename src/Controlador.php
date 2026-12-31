<?php
namespace Taller;

final class Controlador
{
    private ServicioReclamo $servicio;
    private string $csrf;

    public function __construct(private Repositorio $r)
    {
        $this->servicio = new ServicioReclamo($r);
    }

    public function atender(): void
    {
        session_start();
        $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
        $this->csrf = $_SESSION['csrf'];
        $post = $_SERVER['REQUEST_METHOD']==='POST';
        $accion = $post ? ($_POST['accion'] ?? '') : ($_GET['accion'] ?? 'inicio');
        $cuenta = isset($_SESSION['cuenta']) ? $this->r->fila('SELECT c.id,c.usuario,c.rol,c.sede_id,s.nombre sede
            FROM cuenta c JOIN sede s ON s.id=c.sede_id WHERE c.id=?',[$_SESSION['cuenta']]) : null;
        try {
            if ($post && (!is_string($_POST['csrf'] ?? null) || !hash_equals($this->csrf,$_POST['csrf']))) {
                throw new ErrorOperacion('Formulario vencido. Vuelve al inicio.',403);
            }
            if ($post && $accion==='entrar') {
                $fila = $this->r->fila('SELECT id,hash FROM cuenta WHERE usuario=?',[$this->texto('usuario',40)]);
                if (!$fila || !password_verify($this->texto('password',100),$fila['hash'])) {
                    throw new ErrorOperacion('Credenciales incorrectas.',403);
                }
                session_regenerate_id(true);
                $_SESSION = ['cuenta'=>$fila['id']];
                $this->ir();
            }
            if ($post && $accion==='salir') {
                $_SESSION = [];
                session_destroy();
                $this->ir();
            }
            session_write_close();
            if (!$cuenta) {
                if ($post || $accion!=='inicio') {
                    throw new ErrorOperacion('Inicia sesión.',403);
                }
                $this->vista('inicio',['cuenta'=>null]);
                return;
            }
            if ($post) {
                $this->modificar($cuenta,$accion);
            }
            $this->consultar($cuenta,$accion);
        } catch (ErrorOperacion $e) {
            http_response_code($e->getCode());
            $this->vista('error',['cuenta'=>$cuenta,'codigo'=>$e->getCode(),'mensaje'=>$e->getMessage(),'reintento'=>[]]);
        } catch (\Throwable $e) {
            error_log((string)$e);
            http_response_code(500);
            $reintento = $post && $accion==='confirmar' ? array_intersect_key($_POST,array_flip(['id','version','clave','nota'])) : [];
            $this->vista('error',['cuenta'=>$cuenta,'codigo'=>500,'mensaje'=>'La operación se revirtió. Verifica MySQL antes de reintentar.','reintento'=>$reintento]);
        }
    }

    private function modificar(array $cuenta, mixed $accion): never
    {
        $id = $this->entero($_POST['id'] ?? '0',0);
        $version = $this->entero($_POST['version'] ?? '0',0);
        switch ($accion) {
            case 'confirmar':
                $abono = $this->servicio->confirmar($cuenta,$id,$version,$this->texto('clave',32),$this->texto('nota',150));
                $this->ir('?accion=detalle&id='.$id.'&abono='.$abono);
            case 'devolver':
                $this->servicio->devolver($cuenta,$id,$version,$this->texto('motivo',150));
                $this->ir('?accion=detalle&id='.$id);
            case 'enviar':
                $lineas = $_POST['unidades'] ?? [];
                if (!is_array($lineas) || count($lineas)>4) {
                    throw new ErrorOperacion('Detalle inválido.',400);
                }
                $unidades = [];
                foreach ($lineas as $n) {
                    if ($n!=='') {
                        $unidades[] = $this->entero($n,1,409);
                    }
                }
                $id = $this->servicio->enviar($cuenta,$id,$this->entero($_POST['reclamo'] ?? '0',0),$version,$unidades,$this->texto('origen',200));
                $this->ir('?accion=detalle&id='.$id);
            default:
                throw new ErrorOperacion('Operación desconocida.',400);
        }
    }

    private function consultar(array $cuenta, mixed $accion): void
    {
        if ($accion==='detalle') {
            $id = $this->entero($_GET['id'] ?? '',1);
            [$s,$reclamo,$venta] = $this->servicio->contexto($cuenta,$id);
            $revisiones = $this->r->filas('SELECT * FROM revision WHERE solicitud_id=? ORDER BY version DESC',[$id]);
            $detalle = $this->r->filas('SELECT * FROM detalle WHERE solicitud_id=? ORDER BY version,linea',[$id]);
            $historial = $this->r->filas('SELECT h.fecha,c.usuario,h.accion,h.nota FROM historial h JOIN cuenta c ON c.id=h.cuenta_id WHERE solicitud_id=? ORDER BY h.id',[$id]);
            $abono = $this->r->fila('SELECT a.*,f.clave FROM abono a JOIN confirmacion f ON f.abono_id=a.id WHERE a.solicitud_id=?',[$id]);
            $this->vista('detalle',compact('cuenta','s','reclamo','venta','revisiones','detalle','historial','abono'));
            return;
        }
        if ($accion==='nuevo' || $accion==='corregir') {
            $this->formulario($cuenta,$accion==='corregir');
            return;
        }
        if ($accion==='reporte') {
            $this->reporte($cuenta);
            return;
        }
        if ($accion!=='inicio') {
            throw new ErrorOperacion('Consulta desconocida.',404);
        }
        $solicitudes = $this->r->filas('SELECT s.id,s.version,s.estado,v.folio FROM solicitud s JOIN reclamo r ON r.id=s.reclamo_id
            JOIN venta v ON v.id=r.venta_id WHERE v.sede_id=? ORDER BY s.id',[$cuenta['sede_id']]);
        $reclamos = $this->r->filas("SELECT r.id,v.folio FROM reclamo r JOIN venta v ON v.id=r.venta_id
            WHERE v.sede_id=? AND r.estado='Abierto' ORDER BY r.id",[$cuenta['sede_id']]);
        $this->vista('inicio',compact('cuenta','solicitudes','reclamos'));
    }

    private function formulario(array $cuenta, bool $corregir): void
    {
        if ($cuenta['rol']!=='operador') {
            throw new ErrorOperacion('Se requiere un operador.',403);
        }
        $s = $revision = null;
        $lineas = [];
        if ($corregir) {
            [$s,$reclamo,$venta] = $this->servicio->contexto($cuenta,$this->entero($_GET['id'] ?? '',1));
            if ((int)$s['autor_id']!==(int)$cuenta['id']) {
                throw new ErrorOperacion('Solo el autor puede corregir.',403);
            }
            if ($s['estado']!=='Devuelta') {
                throw new ErrorOperacion('La solicitud no está devuelta.',409);
            }
            $revision = $this->r->fila('SELECT * FROM revision WHERE solicitud_id=? AND version=?',[$s['id'],$s['version']]);
            $lineas = $this->r->filas('SELECT unidades FROM detalle WHERE solicitud_id=? AND version=? ORDER BY linea',[$s['id'],$s['version']]);
        } else {
            [$reclamo,$venta] = $this->servicio->origen($cuenta,$this->entero($_GET['reclamo'] ?? '',1));
        }
        $this->vista('formulario',compact('cuenta','s','reclamo','venta','revision','lineas'));
    }

    private function reporte(array $cuenta): void
    {
        $sede = $this->entero($_GET['sede'] ?? $cuenta['sede_id'],1);
        if ($cuenta['rol']!=='auditoria' || $sede!==(int)$cuenta['sede_id']) {
            throw new ErrorOperacion('El resumen no está autorizado para esta sede.',403);
        }
        $hoy = $this->r->fila('SELECT CURRENT_DATE AS hoy')['hoy'];
        $desde = $this->fecha($_GET['desde'] ?? $hoy);
        $hasta = $this->fecha($_GET['hasta'] ?? $hoy);
        if ($desde>$hasta) {
            throw new ErrorOperacion('El rango de fechas está invertido.',400);
        }
        $reporte = ($_GET['formato'] ?? '')==='csv' ? new ReporteCSV($this->r) : new ReporteHTML($this->r);
        $csrf = $this->csrf;
        $reporte->renderizar($reporte->preparar($sede,$desde,$hasta)+compact('cuenta','desde','hasta','sede','csrf'));
    }

    private function entero(mixed $dato, int $min, int $error=400): int
    {
        $n = filter_var($dato,FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>100000000]]);
        if ($n===false) {
            throw new ErrorOperacion('Ingresa un número entero válido.',$error);
        }
        return $n;
    }

    private function texto(string $campo, int $limite): string
    {
        $v = $_POST[$campo] ?? '';
        if (!is_string($v) || strlen($v)>$limite || !preg_match('//u',$v)) {
            throw new ErrorOperacion('Texto inválido o demasiado largo.',400);
        }
        return trim($v);
    }

    private function fecha(mixed $v): string
    {
        if (!is_string($v) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v) || $v<'1000-01-01' || $v>='9999-12-31'
            || !checkdate((int)substr($v,5,2),(int)substr($v,8,2),(int)substr($v,0,4))) {
            throw new ErrorOperacion('Fecha inválida.',400);
        }
        return $v;
    }

    private function ir(string $ruta=''): never
    {
        header('Location: index.php'.$ruta,true,303);
        exit;
    }

    private function vista(string $pagina, array $datos): void
    {
        $csrf = $this->csrf;
        $h = static fn(mixed $v): string => is_scalar($v) ? htmlspecialchars((string)$v,ENT_QUOTES | ENT_SUBSTITUTE,'UTF-8') : '';
        $dinero = static fn(mixed $x): string => number_format((int)$x/100,2,'.','');
        extract($datos,EXTR_SKIP);
        require __DIR__.'/../vistas/base.php';
    }
}
