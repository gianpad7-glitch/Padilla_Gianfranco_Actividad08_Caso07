# Clases y multiplicidades

```mermaid
classDiagram
    Controlador --> ServicioReclamo
    ServicioReclamo ..> Repositorio
    RepositorioPDO ..|> Repositorio
    Reporte ..> Repositorio
    ReporteHTML --|> Reporte
    ReporteCSV --|> Reporte
    Venta "1" -- "0..*" Reclamo : R1
    Reclamo "1" -- "0..*" Solicitud
    Solicitud "1" *-- "1..*" Revision
    Revision "1" *-- "1..4" Detalle : R2
    Solicitud "1" -- "0..1" Abono
    Abono "1" -- "1" Confirmacion
    Cuenta "1" -- "0..*" Solicitud : autor
    class Reclamo {
      +int id
      +int ventaId
      +string estado
    }
    class Revision {
      +int solicitudId
      +int version
      -array detalles
      +agregar(unidades)
    }
    class Detalle {
      +int solicitudId
      +int version
      +int linea
      +int unidades
    }
    class Repositorio {
      <<interface>>
      +fila(sql, datos)
      +filas(sql, datos)
      +transaccion(operacion)
      +ejecutar(sql, datos)
    }
    class Reporte {
      <<abstract>>
      +preparar(sede, desde, hasta)
      +renderizar(datos)
    }
```

Las entidades persistidas conservan los enlaces con FK. La revisión construye los detalles y su identidad queda vinculada a la solicitud y versión. El rango de uno a cuatro se aplica en el formulario y servicio web. Una venta existe aunque se devuelva una solicitud asociada.
