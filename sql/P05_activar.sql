USE reclamos_gianfranco_pruebas;
DROP TRIGGER IF EXISTS prueba_fallo_venta;
CREATE TRIGGER prueba_fallo_venta BEFORE UPDATE ON venta FOR EACH ROW
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Falla de prueba después de insertar el abono';
