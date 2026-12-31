CREATE DATABASE IF NOT EXISTS reclamos_gianfranco_pruebas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE reclamos_gianfranco_pruebas;
CREATE TABLE IF NOT EXISTS sede (
 id INT PRIMARY KEY, nombre VARCHAR(30) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS cuenta (
 id INT PRIMARY KEY, usuario VARCHAR(40) UNIQUE NOT NULL, hash VARCHAR(255) NOT NULL,
 sede_id INT NOT NULL, rol ENUM('operador','supervisor','auditoria') NOT NULL,
 FOREIGN KEY(sede_id) REFERENCES sede(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS venta (
 id INT PRIMARY KEY, folio VARCHAR(20) NOT NULL UNIQUE, sede_id INT NOT NULL,
 vendidas INT UNSIGNED NOT NULL, recibidas INT UNSIGNED NOT NULL, compensadas INT UNSIGNED NOT NULL,
 precio_centavos INT UNSIGNED NOT NULL,
 CHECK (recibidas + compensadas <= vendidas), FOREIGN KEY(sede_id) REFERENCES sede(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS reclamo (
 id INT PRIMARY KEY, venta_id INT NOT NULL, estado ENUM('Abierto','Cerrado') NOT NULL,
 FOREIGN KEY(venta_id) REFERENCES venta(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS solicitud (
 id INT AUTO_INCREMENT PRIMARY KEY, reclamo_id INT NOT NULL, autor_id INT NOT NULL, version INT UNSIGNED NOT NULL,
 estado ENUM('En revisión','Devuelta','Confirmada') NOT NULL,
 FOREIGN KEY(reclamo_id) REFERENCES reclamo(id), FOREIGN KEY(autor_id) REFERENCES cuenta(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS revision (
 solicitud_id INT NOT NULL, version INT UNSIGNED NOT NULL, motivo VARCHAR(200) NOT NULL,
 PRIMARY KEY(solicitud_id,version), FOREIGN KEY(solicitud_id) REFERENCES solicitud(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS detalle (
 solicitud_id INT NOT NULL, version INT UNSIGNED NOT NULL, linea INT UNSIGNED NOT NULL, unidades INT NOT NULL,
 PRIMARY KEY(solicitud_id,version,linea),
 FOREIGN KEY(solicitud_id,version) REFERENCES revision(solicitud_id,version), CHECK (unidades > 0)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS abono (
 id INT AUTO_INCREMENT PRIMARY KEY, solicitud_id INT NOT NULL UNIQUE, version INT UNSIGNED NOT NULL,
 cuenta_id INT NOT NULL, venta_id INT NOT NULL, sede_id INT NOT NULL,
 unidades INT UNSIGNED NOT NULL, precio_centavos INT UNSIGNED NOT NULL, monto_centavos BIGINT UNSIGNED NOT NULL,
 vendidas INT UNSIGNED NOT NULL, recibidas INT UNSIGNED NOT NULL, compensadas_antes INT UNSIGNED NOT NULL,
 compensadas_despues INT UNSIGNED NOT NULL, saldo INT UNSIGNED NOT NULL,
 cierre VARCHAR(12) NOT NULL, fecha DATETIME NOT NULL, nota VARCHAR(150) NOT NULL,
 FOREIGN KEY(solicitud_id,version) REFERENCES revision(solicitud_id,version),
 FOREIGN KEY(cuenta_id) REFERENCES cuenta(id), FOREIGN KEY(venta_id) REFERENCES venta(id), FOREIGN KEY(sede_id) REFERENCES sede(id),
 INDEX sede_fecha(sede_id,fecha)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS confirmacion (
 cuenta_id INT NOT NULL, clave CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 solicitud_id INT NOT NULL, huella CHAR(64) NOT NULL, abono_id INT NOT NULL UNIQUE,
 PRIMARY KEY(cuenta_id,clave), FOREIGN KEY(cuenta_id) REFERENCES cuenta(id),
 FOREIGN KEY(solicitud_id) REFERENCES solicitud(id), FOREIGN KEY(abono_id) REFERENCES abono(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS historial (
 id INT AUTO_INCREMENT PRIMARY KEY, solicitud_id INT NOT NULL, cuenta_id INT NOT NULL, fecha DATETIME NOT NULL,
 accion VARCHAR(45) NOT NULL, nota VARCHAR(200) NOT NULL,
 FOREIGN KEY(solicitud_id) REFERENCES solicitud(id), FOREIGN KEY(cuenta_id) REFERENCES cuenta(id)
) ENGINE=InnoDB;

DROP TRIGGER IF EXISTS detalle_dueno_fijo;
DROP PROCEDURE IF EXISTS resumen_abonos;
DELIMITER //
CREATE TRIGGER detalle_dueno_fijo BEFORE UPDATE ON detalle FOR EACH ROW
BEGIN
 IF NEW.solicitud_id<>OLD.solicitud_id OR NEW.version<>OLD.version THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='No se puede cambiar el propietario del detalle';
 END IF;
END//
CREATE PROCEDURE resumen_abonos(IN p_sede INT, IN p_desde DATE, IN p_hasta DATE)
SQL SECURITY INVOKER
BEGIN
 SELECT a.id AS abono, a.solicitud_id AS solicitud, v.folio AS venta, DATE(a.fecha) AS fecha,
        a.unidades, a.monto_centavos, a.compensadas_despues AS compensadas, a.saldo, a.cierre
 FROM abono a JOIN venta v ON v.id=a.venta_id
 WHERE a.sede_id=p_sede AND a.fecha>=p_desde AND a.fecha<DATE_ADD(p_hasta, INTERVAL 1 DAY)
 ORDER BY a.fecha,a.id;
END//
DELIMITER ;
