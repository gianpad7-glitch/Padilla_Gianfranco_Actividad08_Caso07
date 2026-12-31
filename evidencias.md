# Evidencias · Reclamos por faltantes

Gianfranco Padilla · Actividad 08 · Caso 07 · 30/12/2026

Commit probado: 3f0a773.

[Repositorio del proyecto](https://github.com/gianpad7-glitch/Padilla_Gianfranco_Actividad08_Caso07)

El enlace se preparó con el usuario de GitHub conocido y el nombre del proyecto. El remoto del Caso 07 está pendiente de confirmación.

## R1 · Asociación Venta–Reclamo

Cada Reclamo pertenece a una Venta. Una Venta admite cero o varios reclamos. Reclamo conserva ventaId y ServicioReclamo::origen() lo utiliza para localizar la venta.

La clave foránea reclamo.venta_id referencia venta.id. Sin este vínculo se podrían guardar reclamos que apunten a ventas inexistentes y perder la referencia para calcular el saldo.

La ejecución de relaciones.php muestra «Reclamo 9 → venta 9». En la evidencia inicial de P01, la venta 9 figura como V9.

![Multiplicidades de Venta y Reclamo.](pruebas/evidencias/R1_uml.png)

Multiplicidades de Venta y Reclamo.

![Reclamo.php, línea 6. El constructor guarda ventaId.](pruebas/evidencias/R1_codigo.webp)

Reclamo.php, línea 6. El constructor guarda ventaId.

![ServicioReclamo.php, líneas 23–30. origen() localiza la venta mediante ventaId.](pruebas/evidencias/R3_servicio_constructor.webp)

ServicioReclamo.php, líneas 23–30. origen() localiza la venta mediante ventaId.

![01_esquema.sql, líneas 17–19. Clave foránea de Reclamo.](pruebas/evidencias/R1_sql.webp)

01_esquema.sql, líneas 17–19. Clave foránea de Reclamo.

![Salida de relaciones.php. El reclamo 9 apunta a la venta 9.](pruebas/evidencias/R2_prueba_relaciones.webp)

Salida de relaciones.php. El reclamo 9 apunta a la venta 9.

## R2 · Composición Solicitud–Revisión–Detalle

Una Solicitud conserva una o más revisiones. Cada revisión enviada admite de una a cuatro líneas. Revision::agregar() construye los detalles con la solicitud y versión de su revisión, y rechaza unidades menores que uno.

Detalle conserva solicitudId y version como readonly. La clave foránea compuesta exige una revisión existente. El trigger detalle_dueno_fijo impide que una actualización cambie ese propietario.

Sin esa composición, una línea podría quedar huérfana o pasar a otra revisión y alterar el historial. La prueba PHP conservó dos líneas válidas tras rechazar una entrada de cero unidades. La devolución y el reenvío conservaron ambas revisiones de la #101.

![Composición y multiplicidades del diagrama de clases.](pruebas/evidencias/R2_uml.png)

Composición y multiplicidades del diagrama de clases.

![Revision.php, líneas 7 y 11–16. Colección privada y creación del detalle.](pruebas/evidencias/R2_codigo_revision.webp)

Revision.php, líneas 7 y 11–16. Colección privada y creación del detalle.

![Detalle.php, líneas 6–10. Identidad de solo lectura.](pruebas/evidencias/R2_codigo_detalle.webp)

Detalle.php, líneas 6–10. Identidad de solo lectura.

![Detalle del esquema. FK compuesta hacia revision.](pruebas/evidencias/R2_sql_fk.webp)

Detalle del esquema. FK compuesta hacia revision.

![01_esquema.sql, líneas 61–66. Protección del propietario del detalle.](pruebas/evidencias/R2_sql_trigger.webp)

01_esquema.sql, líneas 61–66. Protección del propietario del detalle.

![Dos líneas conservadas y rechazo 409 para una cantidad que no es positiva.](pruebas/evidencias/R2_prueba_relaciones.webp)

Dos líneas conservadas y rechazo 409 para una cantidad que no es positiva.

![Las revisiones 1 y 2 mantienen sus propias líneas para la solicitud #101.](pruebas/evidencias/RF_04_mysql.webp)

Las revisiones 1 y 2 mantienen sus propias líneas para la solicitud #101.

## R3 · Dependencia y realización

ServicioReclamo recibe la interfaz Repositorio por el constructor y llama a transaccion() en confirmar(). RepositorioPDO implementa el contrato y ejecuta las consultas de persistencia.

Se podría inyectar un repositorio de prueba que devuelva filas preparadas y registre la lectura de solicitud, venta y detalles. Al confirmar se verificarían el INSERT del abono y las actualizaciones de venta, reclamo y solicitud.

Acoplar el servicio directamente a PDO exigiría una conexión para aislar la lógica del caso. La transacción también evita que un fallo posterior a la primera escritura deje un abono parcial. P01 mostró la confirmación y P05 demostró su reversión ante un fallo inducido.

![Dependencia del servicio y realización de la interfaz.](pruebas/evidencias/R3_uml.png)

Dependencia del servicio y realización de la interfaz.

![ServicioReclamo.php, línea 6. Inyección de Repositorio.](pruebas/evidencias/R3_servicio_constructor.webp)

ServicioReclamo.php, línea 6. Inyección de Repositorio.

![Recorte de confirmar() y llamada a transaccion().](pruebas/evidencias/R3_servicio_transaccion.webp)

Recorte de confirmar() y llamada a transaccion().

![Repositorio.php, líneas 4–10. Contrato de persistencia.](pruebas/evidencias/R3_interfaz.webp)

Repositorio.php, líneas 4–10. Contrato de persistencia.

![RepositorioPDO.php, línea 7. Implementación de Repositorio.](pruebas/evidencias/R3_implementacion.webp)

RepositorioPDO.php, línea 7. Implementación de Repositorio.

![P01. Confirmación por S/ 45.00.](pruebas/evidencias/P01_02_comprobante.webp)

P01. Confirmación por S/ 45.00.

![P05. La escritura fallida se revirtió.](pruebas/evidencias/P05_03_rollback.webp)

P05. La escritura fallida se revirtió.

## R4 · Herencia de reportes

Reporte::preparar() concentra la consulta y los totales. ReporteHTML y ReporteCSV heredan esa preparación e implementan renderizar() para sus respectivos formatos.

El procedimiento resumen_abonos parte de abono y lo une con venta. Como no une cada detalle de la solicitud, las dos líneas de la #101 no multiplican el importe.

Si se duplicara la preparación para cada formato, los filtros y sumas podrían divergir. En P01, HTML y CSV muestran un abono para V9, 3 unidades, S/ 45.00, 4 compensadas, saldo 0 y reclamo cerrado.

![Herencia de ReporteHTML y ReporteCSV.](pruebas/evidencias/R4_uml.png)

Herencia de ReporteHTML y ReporteCSV.

![Reporte.php, líneas 4–16. Preparación común y método abstracto.](pruebas/evidencias/R4_reporte_base.webp)

Reporte.php, líneas 4–16. Preparación común y método abstracto.

![ReporteHTML.php. Redefinición del formato web.](pruebas/evidencias/R4_reporte_html.webp)

ReporteHTML.php. Redefinición del formato web.

![ReporteCSV.php. Redefinición de la exportación.](pruebas/evidencias/R4_reporte_csv.webp)

ReporteCSV.php. Redefinición de la exportación.

![01_esquema.sql, líneas 67–75. El procedimiento parte de abono.](pruebas/evidencias/R2_sql_trigger.webp)

01_esquema.sql, líneas 67–75. El procedimiento parte de abono.

![HTML de P01. Una fila por abono.](pruebas/evidencias/P01_04_resumen.webp)

HTML de P01. Una fila por abono.

![CSV de P01 abierto en Excel. Coinciden los valores de la fila y los totales.](pruebas/evidencias/R4_csv_p01.webp)

CSV de P01 abierto en Excel. Coinciden los valores de la fila y los totales.

## P01 · Confirmación completa

Cuenta: supervisor_centro. Commit probado: 3f0a773.

Entrada: Solicitud #101 versión 1, venta V9, 3 unidades propuestas (1 + 2), saldo 3, S/ 15.00 por unidad.

Pasos: Se verificó el estado inicial con 03_verificar.sql, se confirmó el abono y se consultaron MySQL, HTML y CSV.

Esperado: Un abono de S/ 45.00, 4 compensadas en total, saldo 0, reclamo cerrado y solicitud en versión 2.

Resultado: El comprobante #1 y los reportes coinciden. MySQL muestra 4500 centavos.

![MySQL antes de confirmar.](pruebas/evidencias/P01_01_mysql_antes.webp)

MySQL antes de confirmar.

![Propuesta original y saldo disponible.](pruebas/evidencias/P01_01_antes_portal.webp)

Propuesta original y saldo disponible.

![Abono #1 por 3 unidades.](pruebas/evidencias/P01_02_comprobante.webp)

Abono #1 por 3 unidades.

![Estado después de confirmar.](pruebas/evidencias/P01_03_mysql_despues.webp)

Estado después de confirmar.

![Reporte de Centro.](pruebas/evidencias/P01_04_resumen.webp)

Reporte de Centro.

## P02 · Abono parcial

Cuenta: supervisor_centro. Commit probado: 3f0a773.

Entrada: Datos restaurados y una unidad propuesta mediante P02.sql.

Pasos: Se consultó el estado inicial, se confirmó la #101 y se repitió la verificación SQL.

Esperado: Abono de S/ 15.00 y saldo 2.

Resultado: Comprobante #2, 2 compensadas acumuladas, saldo 2, reclamo abierto y solicitud confirmada en versión 2.

![MySQL antes. Propuesta de una unidad.](pruebas/evidencias/P02_01_mysql_antes.webp)

MySQL antes. Propuesta de una unidad.

![Comprobante del abono parcial.](pruebas/evidencias/P02_02_comprobante.webp)

Comprobante del abono parcial.

![MySQL después. Quedan dos unidades por compensar.](pruebas/evidencias/P02_03_mysql_despues.webp)

MySQL después. Quedan dos unidades por compensar.

## P03 · Cantidad sobre el saldo

Cuenta: supervisor_centro. Commit probado: 3f0a773.

Entrada: Cuatro unidades propuestas (1 + 3) tras P03.sql, con saldo disponible de 3.

Pasos: Se comparó 03_verificar.sql antes y después de confirmar.

Esperado: HTTP 409 y cero abonos nuevos.

Resultado: HTTP 409 por cantidad fuera de rango. #101 conservó versión 1, V9 conservó saldo 3 y las consultas de abonos y confirmaciones quedaron vacías.

![MySQL antes. Cuatro unidades propuestas.](pruebas/evidencias/P03_01_mysql_antes.webp)

MySQL antes. Cuatro unidades propuestas.

![Rechazo por exceder el saldo.](pruebas/evidencias/P03_02_409.webp)

Rechazo por exceder el saldo.

![MySQL después del rechazo.](pruebas/evidencias/P03_03_mysql_despues.webp)

MySQL después del rechazo.

## P04 · Permisos y alcance por sede

Cuenta: supervisor_sur, operador_centro, supervisor_centro y auditoria_sur. Commit probado: 3f0a773.

Entrada: Solicitud #101 de Centro en versión 1, con 3 unidades propuestas.

Pasos: Se probó lectura y confirmación desde Sur. Se probó al autor con el rol temporal de supervisor y luego se restauró su rol. Para probar los reportes se sembró un abono autorizado de Centro, se exportó el CSV de Sur y se solicitó el CSV de Centro desde Sur.

Esperado: 403 en los accesos indebidos, cero abonos para Sur y ningún cambio por los intentos de confirmación rechazados.

Resultado: Se observaron los 403 y el CSV de Sur registró cero. El abono autorizado #3 perteneció a Centro. La confirmación entre sedes se repitió tras restaurar la base y su consulta posterior conservó saldo 3.

![Estado restaurado para P04.](pruebas/evidencias/P04_01_mysql_antes.webp)

Estado restaurado para P04.

![La consulta del expediente de Centro se bloquea desde Sur.](pruebas/evidencias/P04_02_get_403.webp)

La consulta del expediente de Centro se bloquea desde Sur.

![El autor no puede decidir su propia solicitud.](pruebas/evidencias/P04_04_autor_403.webp)

El autor no puede decidir su propia solicitud.

![Estado tras rechazar al autor.](pruebas/evidencias/P04_05_mysql_despues.webp)

Estado tras rechazar al autor.

![Abono de control de Centro.](pruebas/evidencias/P04_abono_centro.webp)

Abono de control de Centro.

![Reporte de Sur sin abonos.](pruebas/evidencias/P04_06_resumen_sur.webp)

Reporte de Sur sin abonos.

![Exportación de Centro denegada.](pruebas/evidencias/P04_07_csv_centro_403.webp)

Exportación de Centro denegada.

![La confirmación entre sedes se bloquea.](pruebas/evidencias/P04_03_post_403.webp)

La confirmación entre sedes se bloquea.

![MySQL después del POST de Sur.](pruebas/evidencias/P04_03_mysql_post_403.webp)

MySQL después del POST de Sur.

## P05 · Fallo parcial y reversión

Cuenta: supervisor_centro. Commit probado: 3f0a773.

Entrada: Solicitud #101 restaurada y fallo inducido con P05_activar.sql.

Pasos: Se intentó confirmar, se consultó MySQL, se desactivó el fallo con P05_quitar.sql y se reintentó desde la página del 500 con la misma clave y datos.

Esperado: HTTP 500 y reversión completa. Al reintentar se genera un único abono por S/ 45.00.

Resultado: Tras el 500 no hubo abono ni clave persistidos. El reintento generó el abono #5, saldo 0 y reclamo cerrado.

![Estado inicial de P05.](pruebas/evidencias/P05_01_mysql_antes.webp)

Estado inicial de P05.

![Fallo controlado al confirmar.](pruebas/evidencias/P05_02_500.webp)

Fallo controlado al confirmar.

![MySQL tras revertir la transacción.](pruebas/evidencias/P05_03_rollback.webp)

MySQL tras revertir la transacción.

![Reintento exitoso con la misma clave y datos.](pruebas/evidencias/P05_04_reintento.webp)

Reintento exitoso con la misma clave y datos.

![Un abono y una clave asociados.](pruebas/evidencias/P05_05_mysql_final.webp)

Un abono y una clave asociados.

## P06 · Reenvío con la misma clave

Cuenta: supervisor_centro. Commit probado: 3f0a773.

Entrada: Confirmación de la #101, comprobante inicial #6.

Pasos: Se verificó en MySQL inmediatamente antes del reenvío. Se reenviaron los mismos datos y después se cambió solo la nota usando la misma clave.

Esperado: El reenvío idéntico recupera el #6. La reutilización con otros datos devuelve 409 y no agrega registros.

Resultado: Se recuperó el #6 y se obtuvo 409 al cambiar la nota. MySQL conservó un abono y una clave.

![Confirmación inicial de P06.](pruebas/evidencias/P06_comprobante_inicial.webp)

Confirmación inicial de P06.

![Estado antes de reenviar.](pruebas/evidencias/P06_01_mysql_antes.webp)

Estado antes de reenviar.

![El mismo comprobante #6.](pruebas/evidencias/P06_02_mismo_abono.webp)

El mismo comprobante #6.

![Rechazo al reutilizar la clave con otra nota.](pruebas/evidencias/P06_02_409.webp)

Rechazo al reutilizar la clave con otra nota.

![Un único abono y su clave después de los reenvíos.](pruebas/evidencias/P06_03_mysql_despues.webp)

Un único abono y su clave después de los reenvíos.

## P07 · Confirmación concurrente

Cuenta: supervisor_centro, supervisor_centro_b y auditoria_centro. Commit probado: 3f0a773.

Entrada: Solicitud #101 en versión 1 en los puertos 8087 y 8088, con dos sesiones y claves distintas.

Pasos: Se restauró la base, se preparó un bloqueo de la solicitud en MySQL mediante SELECT ... FOR UPDATE, se enviaron ambas confirmaciones y se liberó el bloqueo con COMMIT. Luego se consultaron historial, HTML y CSV.

Esperado: Una confirmación, un 409 y un solo abono por S/ 45.00.

Resultado: 8087 confirmó el #7. 8088 devolvió 409. MySQL registró un abono y un movimiento «Abono confirmado». HTML y CSV coinciden con P01 en solicitud, venta, unidades, importe, saldo y cierre. La consulta SQL previa y las dos ventanas previas de esta ejecución no están adjuntas.

![Resultado simultáneo en ambos puertos.](pruebas/evidencias/P07_02_resultados.webp)

Resultado simultáneo en ambos puertos.

![Un único abono, una clave y un movimiento de confirmación.](pruebas/evidencias/P07_03_mysql_despues.webp)

Un único abono, una clave y un movimiento de confirmación.

![Resumen de Centro. Un abono, tres unidades y S/ 45.00.](pruebas/evidencias/P07_04_resumen.webp)

Resumen de Centro. Un abono, tres unidades y S/ 45.00.

## Devolución y reenvío

El supervisor de Centro intentó devolver #101 con el motivo vacío y recibió HTTP 400. Al indicar el motivo, la solicitud quedó Devuelta en versión 1.

El operador de Centro precisó que quedaron tres unidades pagadas sin recibir, mantuvo las cantidades 1 y 2 y reenvió. La versión 2 pasó a En revisión. MySQL conservó ambas versiones, el historial y el saldo 3 de V9, sin abonos.

![HTTP 400 al omitir el motivo.](pruebas/evidencias/RF_01_motivo_requerido.webp)

HTTP 400 al omitir el motivo.

![Solicitud devuelta y motivo registrado.](pruebas/evidencias/RF_02_devuelta.webp)

Solicitud devuelta y motivo registrado.

![Versión 2 en revisión e historial de reenvío.](pruebas/evidencias/RF_03_reenviada.webp)

Versión 2 en revisión e historial de reenvío.

![Dos revisiones y saldo de V9 conservado.](pruebas/evidencias/RF_04_mysql.webp)

Dos revisiones y saldo de V9 conservado.

## Decisión de diseño y sustentación

Confirmar dentro de una transacción permite leer el saldo vigente bajo bloqueo y registrar el abono con su actualización de estado. P05 mostró que un fallo deshace la escritura inicial y P07 mostró que el segundo intento detecta la versión decidida tras liberarse el bloqueo.

Alternativa descartada: decidir con el saldo visto al abrir el formulario y guardar cada escritura por separado. Una solicitud concurrente podría utilizar datos obsoletos y una falla intermedia podría dejar estados inconsistentes.

Predicción para sustentación, pendiente de ejecutar: si V9 tiene 8 vendidas, 5 recibidas y 1 compensada, su saldo baja de 3 a 2. Al confirmar la propuesta original de 3 unidades, ServicioReclamo::saldo() calcula 2 y validarCantidad() debe producir HTTP 409. En MySQL se espera que no aparezca un abono y que la solicitud siga en revisión.

Uso de IA: ayudó a organizar la ejecución y la evidencia. Una sugerencia fue mantener abierta la pantalla del 500 y reintentar con la misma clave después de retirar el fallo. Se comprobó primero en MySQL que abono y clave estaban ausentes y luego que ambos se registraron una sola vez. En la documentación se conservaron los IDs reales de las ejecuciones y se identificó la evidencia previa de P07 que no se recibió.

## CSV de las pruebas

- [P01_resumen.csv](pruebas/evidencias/P01_resumen.csv)
- [P04_resumen_sur.csv](pruebas/evidencias/P04_resumen_sur.csv)
- [P07_resumen.csv](pruebas/evidencias/P07_resumen.csv)
