# Guía de migración — Sistemas

**Inicio de uso: 1 de enero de 2027** · Borrador · Última revisión: 14/12/2026 · Ver también [plan general](00-plan-general.md)

Sistemas coordina el arranque y hace la **carga final** del 31 de diciembre. Los comandos se describen en `manuales/manual-tecnico.md` §8. Aquí no van contraseñas, IP ni usuarios de servidor.

## Antes del 31 de diciembre

| Cuándo | Qué hacer |
|---|---|
| 14 – 18 dic | Pendientes de seguridad: repositorio de GitHub privado, cambio de la contraseña de base de datos expuesta, rotar `APP_KEY` si aplica (manual técnico §9). |
| 14 – 18 dic | Dar acceso a cada persona: revisar **Configuración › Usuarios** (departamento y rol). Para las cuentas sin activar, `php artisan app:temporary-password` (primero con `--dry-run`); entregar la contraseña temporal en persona, no por correo. |
| 14 – 18 dic | `.env` del servidor: `SAFETY_NOTICE_TO` con los correos que defina Seguridad, `APP_URL=https://clfmarca.com`, luego `php artisan config:clear`. |
| 14 – 23 dic | Con RH, activar el **checador web** en cada dispositivo (tabletas de las unidades y la PC del checador anterior). Verificar que cada uno tenga internet. |
| 21 – 23 dic | Una sesión de práctica por área (ver cada guía). Anotar dudas y opciones que falten. |
| 28 – 30 dic | **Ensayo de la carga final** con exportaciones del día, **solo en simulación** (sin `--aplicar`). Anotar los conteos. |
| 30 dic | Recibir de Compras la fecha hasta la que los pedidos de SISAD están pagados. |

## Carga final — jueves 31 de diciembre, después de las 14:00

1. Confirmar con Almacén, Compras, RH y Clínica que ya no capturan en SISAD.
2. Respaldo de la base de producción: `php artisan app:backup-database`.
3. En la PC de la red interna, exportar (cada una deja un JSON):
   `sisad:exportar-personal`, `sisad:exportar-clinica`, `sisad:exportar-requisiciones`, `sisad:exportar-compras`, `sisad:exportar-almacen`, `sisad:exportar-combustible`, `sisad:exportar-caja-chica`.
4. Subir los JSON al servidor e importar **en este orden**, cada uno primero sin `--aplicar` (revisar conteos) y luego con `--aplicar`:

   | # | Comando | Nota |
   |---|---|---|
   | 1 | `sisad:importar-personal <json>` | Altas y bajas de diciembre. |
   | 2 | `sisad:importar-clinica <json>` | Liga al empleado; por eso va después de personal. |
   | 3 | `sisad:importar-requisiciones <json>` | Actualiza el estado de las ya importadas. |
   | 4 | `sisad:importar-compras <json>` | Después de requisiciones (los pedidos se ligan a ellas). |
   | 5 | `compras:marcar-pagados-sisad --hasta=<fecha de Compras>` | |
   | 6 | `sisad:importar-almacen <json> --corte=2026-12-31` | Carga catálogo, historial y **saldo inicial** en INDIRECTOS-MATRIZ. |
   | 7 | `sisad:importar-combustible <json>` | |
   | 8 | `sisad:importar-caja-chica <json>` | Los fondos quedan como historial cerrado. |

5. **Saldo inicial de almacén:** el saldo se carga **una sola vez**. Si la simulación dice que ya existe, no se vuelve a cargar: en ese caso, el 1 de enero Almacén ajusta las diferencias contra el reporte de SISAD del 31 con **Inventario físico**.
6. Revisar que salgan las advertencias de existencias negativas en SISAD (entran en 0) y pasarlas a Almacén.
7. **Borrar los JSON** del servidor y de la PC interna (traen datos personales y médicos).
8. Dejar SISAD solo para consulta: retirar los permisos de captura a los usuarios de las áreas migradas.

## El 1 de enero y la primera semana

- Estar disponible desde el inicio del primer turno.
- Comparar con Almacén el **Inventario valorizado** contra el reporte de SISAD del 31.
- Revisar con Compras que las requisiciones y pedidos abiertos estén completos.
- Registrar cada falla reportada (folio, pantalla, quién) y resolverla el mismo día.
- Revisar en **Recursos Humanos › Checador** que cada dispositivo tenga checadas el 1 y 2 de enero.
- Cuando ya nadie use el checador anterior (`checadorclf`), quitar la tarea `checador:enviar` del Programador de tareas de la PC interna.
- Lunes 4 de enero: confirmar que el **aviso semanal de Seguridad** se envió (GitHub Actions → "Aviso de seguridad").

## 29 de enero — cierre

- Con Gerencia: si no hay diferencias abiertas, SISAD se archiva (solo consulta).
- Actualizar el manual técnico (§11 Pendientes conocidos) y estas guías.
