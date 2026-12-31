# Secuencia · Confirmar abono

```mermaid
sequenceDiagram
    participant N as Navegador
    participant C as Controlador
    participant S as ServicioReclamo
    participant R as RepositorioPDO
    participant M as MySQL
    N->>C: POST solicitud, versión, clave y nota
    C->>S: Confirmar con cuenta de sesión
    S->>R: Transacción
    R->>M: BEGIN y FOR UPDATE de solicitud, reclamo y venta
    break Sede, rol o autor incompatible
        R->>M: ROLLBACK
        C-->>N: 403
    end
    S->>R: Consultar clave de la cuenta y comparar huella
    break Reenvío idéntico
        R->>M: COMMIT sin escrituras
        C-->>N: 303 al abono original
    end
    S->>S: Validar versión y recalcular saldo de Venta
    break Datos o saldo incompatible
        R->>M: ROLLBACK
        C-->>N: 409
    end
    S->>R: Abono, venta, reclamo, versión, clave e historial
    alt Falla después de insertar el abono
        R->>M: ROLLBACK
        C-->>N: 500
    else Confirmación completa
        R->>M: COMMIT
        C-->>N: 303 al comprobante
    end
```

La fila de Venta es el recurso compartido por solicitudes distintas. Se releen las cantidades y el precio bajo bloqueo. Se guarda el cálculo con la versión de detalle confirmada. En el resumen el procedimiento usa una fila por abono, aunque el expediente tenga varias líneas.
