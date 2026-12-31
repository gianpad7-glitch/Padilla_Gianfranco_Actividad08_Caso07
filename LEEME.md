# Actividad 08 · Caso 07 · Reclamo por unidades faltantes

Gianfranco Padilla. Simulación académica local con PHP 8.1+, Composer, PDO MySQL y MySQL 8 o MariaDB con InnoDB.

## Instalación en Laragon

1. Extrae la carpeta en `D:\laragon\www`. Inicia MySQL. En **Terminal** de Laragon (CMD), ejecuta:

   ```cmd
   cd /d "D:\laragon\www\Padilla_Gianfranco_Actividad08_Caso07"
   composer install
   mysql --default-character-set=utf8mb4 -h 127.0.0.1 -u root
   ```

   Si MySQL exige contraseña, añade `-p`. Si necesitas cambiar los datos de conexión, copia `config/ejemplo.php` a `config/local.php` y actualiza la copia local. Está excluida de Git.

2. En `mysql>` o `MariaDB>`, carga el esquema y la base de prueba:

   ```sql
   SOURCE sql/01_esquema.sql;
   SOURCE sql/02_restaurar.sql;
   SOURCE sql/03_verificar.sql;
   ```

3. En otra terminal CMD, desde la raíz del proyecto:

   ```cmd
   php -S 127.0.0.1:8087 -t public
   ```

   Abre [el portal local](http://127.0.0.1:8087/). El reporte usa la fecha de MySQL en que confirmas los abonos.

| Sede | Operación | Supervisión | Auditoría |
|---|---|---|---|
| Centro | `operador_centro` | `supervisor_centro`, `supervisor_centro_b` | `auditoria_centro` |
| Sur | `operador_sur` | `supervisor_sur` | `auditoria_sur` |

Contraseña de las cuentas ficticias: `TallerDemo06!`.

## Reinicio

`SOURCE sql/02_restaurar.sql;` reconstruye los datos de la base **reclamos_gianfranco_pruebas**. Úsalo antes de cada escenario independiente. `SOURCE sql/03_verificar.sql;` solo consulta. La venta V9, solicitud #101, arranca con 8 vendidas, 4 recibidas, 1 compensada y saldo 3.

Desde CMD, `php pruebas/relaciones.php` demuestra identidad de los detalles y el rechazo de una línea sin unidades positivas. El resumen de HTML y CSV usa el procedimiento `resumen_abonos` del esquema.
