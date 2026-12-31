# Casos de uso · Reclamos por faltantes

```mermaid
flowchart LR
    O[Operador] --> C[Consultar solicitud]
    O --> E[Enviar propuesta]
    O --> X[Corregir y reenviar]
    S[Supervisor] --> C
    S --> A[Confirmar abono]
    S --> D[Devolver con motivo]
    U[Auditoría] --> C
    U --> R[Consultar resumen]
    U --> V[Exportar CSV]
    V -. amplía .-> R
```

El operador actúa sobre su sede y corrige sus propias solicitudes. El supervisor decide solicitudes de su sede de otro autor. Auditoría consulta y descarga resultados de su sede.
