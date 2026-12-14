# Guía de migración — Compras

**Inicio de uso: 1 de enero de 2027** · Borrador · Última revisión: 14/12/2026 · Ver también [plan general](00-plan-general.md)

## Antes del 31 de diciembre

| Cuándo | Qué hacer |
|---|---|
| 14 – 18 dic | Entrar al sistema y cambiar contraseña. Revisar permisos de quien elabora pedidos y de quien los autoriza. |
| 14 – 23 dic | Revisar **Compras › Proveedores** (vienen de SISAD): RFC, nombre, contacto. Corregir los que estén mal. |
| 14 – 23 dic | Revisar que los pedidos de SISAD de los últimos 2 años aparezcan en **Compras › Pedidos** con el folio de SISAD. |
| 21 – 23 dic | Práctica con Sistemas: pendientes → generar pedido → autorizar → imprimir; registrar un pago. |
| 28 – 30 dic | **Depurar SISAD:** cancelar las requisiciones que ya no se van a comprar y cerrar los pedidos que ya se recibieron o pagaron. Lo que quede abierto pasa al sistema nuevo como pendiente. |
| 30 dic | Entregar a Sistemas la **fecha hasta la que los pedidos de SISAD ya están pagados**, para marcarlos pagados en el sistema nuevo. |
| **31 dic, 14:00** | **Último pedido en SISAD.** |

## El 1 de enero

1. Abrir **Compras › Pendientes**: deben estar las requisiciones abiertas de SISAD y las nuevas. Comparar contra la lista de SISAD del 31.
2. Todo pedido nuevo sale del sistema: desde una requisición autorizada, **Generar pedido**; el administrador lo autoriza y se imprime para el proveedor.
3. Los pedidos de SISAD pendientes de recibir los recibe Almacén en **Recepción de pedidos**; no hay que rehacerlos.
4. **Pagos:** se registran en **Compras › Pagos**, también los de pedidos de SISAD que siguen sin pagar.
5. **Caja chica:** los fondos de SISAD vienen como historial cerrado. El 1 de enero se abre el **fondo nuevo** en **Compras › Caja chica** y desde ahí se registran los gastos.

## Qué ya no se hace

- No elaborar pedidos en SISAD ni pedir a las áreas requisiciones por SISAD.
- No volver a capturar pedidos de SISAD en el sistema nuevo.

## Pendiente aparte

- Facturas CFDI de proveedores: se definen con Contabilidad después del arranque.
