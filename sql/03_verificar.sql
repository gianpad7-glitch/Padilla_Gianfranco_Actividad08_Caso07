USE reclamos_gianfranco_pruebas;
SELECT v.id,v.folio,v.sede_id,v.vendidas,v.recibidas,v.compensadas,
 v.vendidas-v.recibidas-v.compensadas AS saldo,v.precio_centavos,r.estado AS reclamo
FROM venta v JOIN reclamo r ON r.venta_id=v.id ORDER BY v.id;
SELECT * FROM solicitud ORDER BY id;
SELECT d.solicitud_id,d.version,d.linea,d.unidades,r.motivo FROM detalle d
JOIN revision r ON r.solicitud_id=d.solicitud_id AND r.version=d.version
ORDER BY d.solicitud_id,d.version,d.linea;
SELECT id,solicitud_id,version,unidades,monto_centavos,compensadas_antes,compensadas_despues,saldo,cierre FROM abono ORDER BY id;
SELECT cuenta_id,solicitud_id,abono_id FROM confirmacion ORDER BY abono_id;
SELECT h.solicitud_id,c.usuario,h.fecha,h.accion,h.nota FROM historial h JOIN cuenta c ON c.id=h.cuenta_id ORDER BY h.id;
