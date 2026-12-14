# Guía de migración — Almacén

**Inicio de uso: 1 de enero de 2027** · Borrador · Última revisión: 14/12/2026 · Ver también [plan general](00-plan-general.md)

Almacén es el área con más cuidado: **la existencia con la que arranca el sistema nuevo es la de SISAD al 31 de diciembre, después del inventario anual.** Si SISAD cierra mal, el sistema nuevo arranca mal.

## Antes del 31 de diciembre

| Cuándo | Qué hacer |
|---|---|
| 14 – 18 dic | Todo el personal de almacén entra al sistema y cambia su contraseña. El jefe asigna permisos: quién registra **salidas**, quién **entradas** (las devoluciones también piden el permiso de entradas). |
| 14 – 23 dic | Revisar en el sistema nuevo **Almacén › Historial de SISAD** y el catálogo de materiales: claves, nombres, unidades y ubicaciones. Reportar a Sistemas lo que esté mal. |
| 14 – 23 dic | Usar el reporte **Sin movimiento** para preparar el inventario anual (material que no ha salido en 6, 12 o 24 meses). |
| 21 – 23 dic | Práctica con Sistemas: nuevo vale de salida, salida sencilla, firma de recibido, recepción de pedido, devolución. |
| 28 – 30 dic | **Inventario anual.** Contar y **ajustar las diferencias en SISAD**, como siempre. |
| 30 dic | Capturar en SISAD todas las entradas y salidas pendientes. No dejar vales en papel sin capturar. |
| **31 dic, 14:00** | **Última captura en SISAD.** Entregar a Sistemas el reporte de existencias valorizadas de SISAD a esa hora (para comparar). |

Lo que llegue o salga entre las 14:00 del 31 y el 1 de enero: anotar en papel y capturarlo el 1 de enero en el sistema nuevo.

## El 1 de enero

Sistemas habrá cargado el **saldo inicial**: la existencia de cada material en SISAD al 31 de diciembre, en el almacén **INDIRECTOS-MATRIZ**, con su costo.

1. **Primera hora:** abrir **Reportes › Inventario valorizado** y compararlo con el reporte de SISAD del 31. El total y las piezas deben coincidir.
2. Si un material no coincide: corregirlo con **Inventario › Inventario físico** (conteo y ajuste) y avisar a Sistemas.
3. A partir de ahí, todo en el sistema nuevo:
   - **Salidas:** *Entradas y salidas › Nuevo vale* (varios materiales) o salida sencilla. Si es para un equipo en reparación, ligar el vale a la orden de trabajo.
   - **Firma de recibido** en el vale, desde el celular o la tableta.
   - **Entradas de compra:** *Recepción de pedidos*. Los pedidos de SISAD que quedaron pendientes de recibir aparecen ahí con su folio de SISAD.
   - **Devoluciones:** desde el vale, *Registrar devolución al almacén*.
   - **Traspasos** entre almacenes.
   - **Mínimos y máximos:** revisar alertas y generar la requisición de lo que falta.

## Qué ya no se hace

- No capturar entradas ni salidas en SISAD, ni "para que cuadre".
- No volver a capturar en el sistema nuevo los movimientos de 2026: ya están en *Historial de SISAD* (solo consulta, no afectan la existencia).

## Revisión de la primera semana

- Cada día, comparar 5 materiales de mucho movimiento contra el conteo físico.
- Al viernes 8 de enero, mandar a Sistemas la lista de diferencias, aunque esté vacía.
