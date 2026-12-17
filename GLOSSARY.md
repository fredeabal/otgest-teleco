# Glosario de Dominio — OtGest

Vocabulario canónico del dominio de negocio de OtGest.

## Orden de Trabajo (OT)
Registro de una intervención técnica asignada a un Técnico para un cliente y una operadora (instalación, avería, modificación, traslado, portabilidad, baja o auditoría). Tiene un número identificador, fecha, estado, importe e indicador de imputación.

## Evidencia
Archivo fotográfico adjunto a una Orden de Trabajo que documenta la intervención realizada. Pertenece en exclusiva a una única Orden de Trabajo y no puede sobrevivir a su eliminación.

## Técnico
Usuario del sistema que ejecuta y registra Órdenes de Trabajo, tareas personales y plantillas de texto. Por defecto solo accede a sus propias Órdenes de Trabajo, salvo que su rol disponga del permiso de visibilidad global (`orders.view_all`).

## Imputación
Estado booleano de una Orden de Trabajo que indica si ya ha sido registrada/cerrada administrativamente en el sistema de la operadora (`ot_imputada`). Las órdenes sin imputar generan alertas pendientes para el Técnico.

## Facturación Mensual
Resumen económico de las Órdenes de Trabajo imputables en un mes y año concretos, con cálculo de base imponible, IVA y total facturado, exportable a PDF o envío por correo.
