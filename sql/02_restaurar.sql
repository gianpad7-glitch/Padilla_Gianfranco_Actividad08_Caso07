USE reclamos_gianfranco_pruebas;
DROP TRIGGER IF EXISTS prueba_fallo_venta;
START TRANSACTION;
DELETE FROM historial;
DELETE FROM confirmacion;
DELETE FROM abono;
DELETE FROM detalle;
DELETE FROM revision;
DELETE FROM solicitud;
DELETE FROM reclamo;
DELETE FROM venta;
DELETE FROM cuenta;
DELETE FROM sede;
INSERT INTO sede VALUES (1,'Centro'),(2,'Sur');
SET @hash='$2y$12$GQXzZTEbjftSbP88qiR1helgwIdXEUr5QLeKubyfw93PMXf56NDnu';
INSERT INTO cuenta VALUES
 (1,'operador_centro',@hash,1,'operador'),(2,'supervisor_centro',@hash,1,'supervisor'),
 (3,'supervisor_centro_b',@hash,1,'supervisor'),(4,'auditoria_centro',@hash,1,'auditoria'),
 (5,'operador_sur',@hash,2,'operador'),(6,'supervisor_sur',@hash,2,'supervisor'),(7,'auditoria_sur',@hash,2,'auditoria');
INSERT INTO venta VALUES (9,'V9',1,8,4,1,1500),(19,'V19',2,6,3,0,1000);
INSERT INTO reclamo VALUES (9,9,'Abierto'),(19,19,'Abierto');
INSERT INTO solicitud VALUES (101,9,1,1,'En revisión'),(201,19,5,1,'En revisión');
INSERT INTO revision VALUES (101,1,'Unidades pagadas que no llegaron.'),(201,1,'Solicitud de control de Sur.');
INSERT INTO detalle VALUES (101,1,1,1),(101,1,2,2),(201,1,1,1);
INSERT INTO historial (solicitud_id,cuenta_id,fecha,accion,nota) VALUES
 (101,1,'2026-12-30 09:55:00','Enviada a revisión','Versión 1'),
 (201,5,'2026-12-30 09:55:00','Enviada a revisión','Versión 1');
COMMIT;
