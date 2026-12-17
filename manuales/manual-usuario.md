# Manual de usuario — Sistema de Administración Integral

**Concreto Lanzado de Fresnillo MARCA** · Borrador · Última revisión: 14/12/2026

> Este manual se actualiza junto con el sistema: cada cambio que modifica una pantalla o un procedimiento
> debe reflejarse aquí en el mismo cambio. Las secciones marcadas **[Por completar]** necesitan revisión del área.

**Cambio de SISAD al sistema nuevo (1 de enero de 2027):** cada área tiene su guía en `manuales/migracion-2027/`; empieza por `00-plan-general.md`.

---

## 1. Entrar al sistema

1. Abre **https://clfmarca.com/registroVehicular/login** desde la computadora o el celular.
2. Escribe tu **usuario** y **contraseña**.
3. La primera vez el sistema te pide **cambiar la contraseña** (también si Sistemas te asignó una temporal).

**Una sola sesión por usuario.** Si entras desde otro equipo, la sesión anterior se cierra.

**¿Olvidaste tu contraseña?** Pide a Sistemas una contraseña temporal; al entrar tendrás que cambiarla.

## 2. Cómo está organizado

- **Menú lateral:** agrupa las opciones por área (Mantenimiento, Almacén, Compras…). Solo ves las áreas a las que tienes permiso.
- **Buscar en el menú:** el cuadro de arriba del menú (atajo `Ctrl K`) encuentra cualquier opción escribiendo parte de su nombre.
- **Ubicación:** arriba de cada pantalla se ve dónde estás, por ejemplo *Seguridad › Pendientes*.
- **En el celular** el menú se abre con el botón ☰. Las tablas anchas se deslizan hacia un lado.

### Permisos

| Tipo de usuario | Qué puede hacer |
|---|---|
| **Administrador de área** | Todo en el módulo de su departamento. Asigna acciones a su equipo en **Inicio › Mi equipo**. |
| **Auxiliar** | Solo las acciones que le asignaron (por ejemplo, en Almacén: registrar salidas pero no entradas). |
| **Gerencia** | Consulta todos los módulos sin modificar, más el **Panel de Gerencia**. |
| **Sistemas** | Todo, más **Configuración**. |
| **Vigilancia** | Solo registra salidas y entradas de vehículos. |

**Clínica es confidencial:** ni Sistemas ni Gerencia la ven por su departamento.

Si te falta una opción que necesitas, pide el permiso al administrador de tu área.

## 3. Inicio

- **Al entrar** el sistema abre el **Panel** del módulo de tu departamento (por ejemplo *Recursos Humanos › Panel*). Si tu departamento no tiene módulo, abre el panel de Registro vehicular. El logotipo del menú te regresa ahí.
- **Panel de cada módulo:** la primera opción de cada área del menú (Registro vehicular, Mantenimiento, Recursos Humanos, Seguridad, Laboratorio, Producción, Desarrollo, Clínica, Almacén y Compras). Arriba tiene **accesos directos** a lo que más se usa en el área (por ejemplo *Nueva alta*, *Nuevo vale de salida*, *Nueva orden de trabajo*); solo aparecen los que tu permiso permite. Después muestra los indicadores del mes en curso y los pendientes al día de hoy (cada recuadro abre la pantalla con el detalle) y abajo **gráficas** de los últimos 6 meses y del mes. Los pendientes que requieren atención se marcan con una franja naranja. El panel de Registro vehicular es el antiguo *Panel principal*, con las gráficas de movimientos de vehículos.
- **Panel de Gerencia:** indicadores del mes de cada área y comparativo de 6 meses.
- **Requisiciones:** pide material o servicios a Compras. Cada requisición pasa por *autorización → revisión → en proceso → comprada → entregada* y puedes seguir su estado.
  - **Buscar pieza en el catálogo:** al hacer la requisición, escribe en el buscador el nombre, número de parte, clave, marca o modelo del equipo (puedes combinar palabras, por ejemplo *fleetguard 416F*). Cada resultado muestra foto, números equivalentes, existencia en almacén y la última compra (precio, proveedor y fecha). **Usar en la requisición** llena el material y la unidad en un registro vacío.
  - **Buscar en internet:** los botones Google, Imágenes, Mercado Libre y Amazon abren una búsqueda con lo que escribiste o con la marca y número de parte del resultado, para identificar piezas que todavía no están en el catálogo.
- **Directorio:** contactos de la empresa.
- **Chat:** mensajes entre usuarios del sistema, pensado para quien no tiene Teams (auxiliares, vigilancia, almacén). Solo aparece si Sistemas lo encendió y tu cuenta lo tiene habilitado.
  - *Ventana flotante:* en cualquier pantalla hay un globo verde en la esquina inferior derecha con el número de mensajes sin leer. Al tocarlo se abre una ventanita con tus conversaciones; eliges una y contestas ahí mismo sin salir de lo que estabas haciendo. La flecha regresa a la lista, *+ Nueva conversación…* abre la plática con otra persona y el ícono de la esquina abre el chat en pantalla completa. Si la dejas abierta, sigue abierta al cambiar de pantalla. En el celular ocupa toda la pantalla.
  - *Pantalla completa* (menú *Inicio › Chat*): además permite crear grupos y ver mensajes anteriores.
  - *Nueva conversación:* eliges a una persona y se abre la plática con ella (si ya existía, se abre la misma).
  - *Nuevo grupo:* le pones nombre y eliges a los integrantes (Ctrl + clic para varios). Cualquier integrante puede agregar a más personas o *Salir del grupo*.
  - Enter envía y Mayús + Enter hace salto de línea. El clip adjunta una foto o un PDF (hasta 10 MB).
  - Los mensajes nuevos llegan solos mientras la pantalla está abierta (cada pocos segundos). No se pueden borrar: quedan como registro.
- **Mi equipo** (solo administradores): asigna las acciones de cada auxiliar.

## 4. Registro vehicular

**Movimientos (Vigilancia):**
1. **Registrar salida:** elige la unidad y el conductor, anota el motivo y el kilometraje, y marca solo lo que esté mal en la revisión. La foto es opcional y sirve como evidencia de daños.
2. **Registrar entrada:** busca el movimiento abierto, anota el kilometraje de regreso y la revisión.

**Con tablet, al momento:** la fecha y hora ya vienen con la hora actual. El botón **Tomar foto** abre la cámara trasera de la tablet; después de tomarla se ve una vista previa y el botón cambia a **Cambiar foto**. Lo mismo en la entrada.

**Desde PC, después:** también se puede registrar desde una computadora, anotando la fecha y hora reales (en PC, **Tomar foto** abre el explorador para elegir una foto guardada). Si se captura más de 30 minutos después de la hora real de salida o entrada, el movimiento queda marcado con la etiqueta amarilla **Capturada … después** (por ejemplo *Capturada 3 h después*) en la lista de movimientos y al registrar la entrada. Al pasar el cursor sobre la etiqueta se ve cuándo se capturó.

**Reporte de turno (Vigilancia):** en *Registro vehicular › Reporte de turno* (o el botón **Reporte de turno** en Movimientos). Al abrirlo muestra el turno en curso; se puede elegir otra fecha y el turno (**Día 06:00 a 18:00** o **Noche 18:00 a 06:00**, que termina al día siguiente) y pulsar **Ver**. Con **Solo lo que registré yo** muestra únicamente los movimientos que capturó quien imprime.
- La hoja trae: resumen (salidas, entradas y unidades fuera al cierre), cada movimiento del turno con unidad, conductor, salida (hora, km y combustible), destino y motivo, quién autorizó, entrada, km recorridos, revisión (anomalías al salir y las nuevas al regresar), notas y quién registró la salida (S) y la entrada (E). Las capturas tardías aparecen marcadas.
- Después, la lista de **unidades que se entregan fuera** al cierre del turno, un espacio para observaciones y las firmas en papel: **Entrega** (vigilante del turno), **Recibe** (vigilante del siguiente turno) y **Vo. Bo.** del supervisor.
- **Imprimir** abre la impresión en hoja carta horizontal; también se puede guardar como PDF.

**Salidas, Conductores y Vehículos:** reportes de salidas (exportables a Excel), alta de conductores con su licencia, y ficha de cada vehículo con sus documentos (tenencia, tarjeta de circulación, póliza).

## 5. Mantenimiento

| Opción | Para qué sirve |
|---|---|
| Tablero de unidades | Estado de cada equipo (operando, en taller…). |
| Escanear QR | Abre la ficha del equipo desde la etiqueta QR con el celular. |
| Checklist diario | El operador revisa el equipo al iniciar; las fallas pueden abrir una orden de trabajo. |
| Preventivo | Lecturas de horómetro/odómetro, servicios por gama y órdenes de trabajo preventivas. |
| Órdenes de trabajo | Reparaciones: mecánicos, refacciones usadas (desde Almacén) y cierre. |
| Servicios externos | Trabajos hechos por talleres externos. Compras también entra (menú Compras → Servicios externos) para **complementar** costos, factura y fecha de recepción; registrarlas o editarlas es de Mantenimiento. |
| Componentes mayores, Llantas | Montajes y vida de componentes. |
| Combustible, Rendimiento | Despachos de combustible y lubricantes, y consumo por equipo. |
| Indicadores, Costo por equipo | Disponibilidad, fallas y costo de mantenimiento (refacciones netas de devoluciones). |
| Backlog, Códigos de falla, Mecánicos | Catálogos y trabajos pendientes. |

**[Por completar]** Paso a paso de una orden de trabajo desde que se abre hasta que se cierra.

## 6. Almacén

### Salidas de material
- **Vale con varios materiales:** *Entradas y salidas › Nuevo vale*. Captura por clave o código de barras; el sistema no deja sacar más de lo que hay. Puede ligarse a una orden de trabajo.
- **Salida sencilla:** un solo material, desde *Entradas y salidas*.
- **Entrega de EPP:** menú *Almacén › Entrega de EPP*. Solo se elige al trabajador, la fecha y el material; la lista muestra únicamente las categorías de equipo de seguridad (con **Ver todo el material** se muestra lo demás). Se genera un vale de entrega con el nombre, número de empleado y puesto del trabajador, para que firme de recibido. Lo entregado aparece en su expediente en Recursos Humanos. También se llega desde el expediente con **Entregar EPP desde almacén**.
- **Firma de quien recibe:** en el vale, botón **Firmar de recibido**; quien recibe firma con el dedo en el celular o la tableta. Una vez firmado no se reemplaza.

### Devoluciones
Si sobró material o el vale se capturó por error: abre el vale → **Registrar devolución al almacén** → cantidad y motivo. El material regresa al inventario al mismo costo con que salió y se descuenta del costo de la orden de trabajo. Requiere el permiso de **entradas**.

### Entradas, recepción y traspasos
- **Recepción de pedidos:** recibe lo que Compras pidió, total o parcial.
- **Imprimir entrada:** al guardar una entrada o una recepción aparece el enlace **Imprimir entrada**. Es el formato "Entrada de material a almacén" (el REA de SISAD): folio, proveedor, pedido, requisición, factura, materiales con costo y firmas de quien entrega y de almacén. También se abre desde el folio en **Entradas por periodo**.
- **Traspasos:** envía material a otro almacén; el otro almacén lo recibe para que entre a su inventario.

### Inventario
- **Inventario:** existencias por almacén.
- **Ficha del material:** además de clave, unidad y aplicación, captura **marca/fabricante**, **número de parte del fabricante** y **modelos de equipo compatibles**. Con esos datos los demás encuentran la pieza al requisitar; las **equivalencias** (otros números de parte) también se buscan.
- **Inventario físico:** conteo, importación desde Excel y ajuste de diferencias.
- **Mínimos y máximos:** alertas y requisición de lo que falta.

### Reportes
- **Inventario valorizado:** valor de las existencias a una fecha, con costo PEPS.
- **Sin movimiento:** material con existencia que no ha salido en 6, 12 o 24 meses, del más valioso al menos. Sirve para preparar el inventario anual.
- **Kárdex:** entradas y salidas de un material con su saldo. Busca el material con una o varias palabras (por ejemplo *filtro aceite*), por clave, clave SISAD, código de barras, número de parte, marca o equivalencia; si solo hay un resultado se abre su kárdex directamente.
- **Entradas por periodo, Costo de salidas, Reportes:** exportables a CSV o Excel.
- **Historial de SISAD:** movimientos del sistema anterior (solo consulta).

## 7. Compras

- **Pendientes:** requisiciones por atender.
- **Pedidos:** se elaboran desde requisiciones; el administrador los autoriza y se imprimen para el proveedor.
  - **Modificar:** mientras no tenga entradas de almacén ni pagos, el botón **Modificar** del pedido cambia proveedor, condiciones, cantidades, precios, descuento e IVA, y permite quitar materiales (quedan libres en la requisición). Se conserva el folio y la fecha. Si lo modifica un auxiliar y el pedido ya estaba autorizado, vuelve a quedar **por autorizar**.
- **Proveedores:** catálogo con RFC, contacto, domicilio y **datos bancarios**. Al editar, elige el banco: con **BBVA Bancomer** se captura el número de cuenta (10 dígitos); con cualquier otro banco, la **CLABE interbancaria** (18 dígitos; el sistema revisa que el dígito verificador sea correcto). La tabla muestra el banco con la cuenta o la CLABE según corresponda.
  - **Cargar datos bancarios desde archivo:** sube el archivo de bancos (.json). Sin marcar **Guardar** solo muestra cuántos se cargarían; marcado, los guarda. Solo llena proveedores sin banco. Borra el archivo de tu equipo al terminar.
  - **Evaluación:** la columna **Evaluación** muestra los puntos de la evaluación más reciente; al darle clic se ve el historial. Quien puede editar proveedores registra una nueva: periodo evaluado, **tiempo de entrega** (6, 4 o 2 puntos), **producto/servicio** (6, 4 o 2) y **certificado de calidad** (enviado 6, no enviado 0), más comentarios. El total es la suma, de 18 como máximo.
  - **Cargar evaluaciones exportadas de SISAD:** sube el archivo de evaluaciones (.json). Sin marcar **Guardar** solo simula; se puede cargar más de una vez sin duplicar.
- **Pagos.**
- **Caja chica:** solo efectivo. Arriba se ve el **efectivo en caja** (ingresos menos salidas) y lo que entró y salió en el mes.
  - **Ingreso de efectivo:** fecha, origen (por ejemplo retiro de banco o reposición) y monto.
  - **Salida de efectivo:** fecha, monto, descripción, pedido relacionado (opcional), número de factura (si se deja vacío aparece como **Sin factura**), centro de costos, equipo al que se destinó (opcional) y a quién se le entregó. No deja sacar más de lo que hay en caja.
  - **Fondos anteriores:** consulta del esquema anterior de fondos y entregas por comprobar, incluido el historial de SISAD.

**[Por completar]** Flujo de autorización de pedidos y registro de pagos.

## 8. Recursos Humanos

Personal (expediente, foto, beneficiarios, altas y bajas), asistencia del reloj checador, turnos, kardex, capacitaciones (constancias DC-3), comedor y carga de documentos.

### Kardex de asistencias
En **Personal** de la consulta escribe parte del nombre o el número de empleado (varias palabras en cualquier orden, con o sin acentos) y elige de la lista; el kardex se abre al elegirlo. La lista solo muestra personal **activo**; el de baja se consulta desde su expediente o enlace y aparece marcado *(baja)*.

### Documentos del expediente
En **Personal**, al elegir un colaborador aparece la tarjeta **Documentos del expediente** con la lista de la hoja de ingreso (solicitud, INE, IMSS, acta de nacimiento, cuenta BBVA, RFC, CURP, estudios, domicilio, no antecedentes, licencia, Infonavit/Fonacot, DC-3, carta de liberación, vacunas COVID y otros).
- El círculo verde indica que ya se entregó. Si un documento no le corresponde al colaborador (por ejemplo licencia o Infonavit), pulsa **No aplica**; se marca N/A y cuenta como completo. **Quitar N/A** lo regresa a pendiente.
- El contador del título dice cuántos van de 15 (entregados más N/A; no cuenta "Otros").
- Para subir: elige el documento, selecciona uno o varios archivos (PDF, JPG o PNG; el tamaño máximo aparece junto al campo, hasta 10 MB) y pulsa **Subir**. Un documento puede tener varios archivos (por ejemplo INE frente y reverso).
- Haz clic en el nombre del archivo para verlo. La ✕ lo elimina.
- En **Datos laborales** aparecen la **Fecha de inducción** (se captura en Editar) y el **Último examen médico**, que se toma solo de los exámenes registrados en Clínica.
- **Imprimir expediente** (botón junto a Editar y Cardex) abre la hoja de expediente con el formato de ingreso: datos del trabajador, tallas, la lista de documentos marcada con X o N/A, fechas de inducción y examen médico, foto, datos oficiales y beneficiarios. Las tallas de overol, bota de casquillo y bota de hule se capturan en Editar › Datos personales. No incluye el sueldo.
- Ver los documentos requiere acceso a Recursos Humanos; subir o borrar requiere el permiso **Personal**.

### EPP y equipo asignado
En el expediente, la tarjeta **EPP y equipo asignado** muestra:
- **Entregado por almacén:** material de los vales de salida en los que se eligió al trabajador, con fecha, cantidad (ya sin lo devuelto), vale y hace cuánto se entregó. Lo de las categorías *Equipo de Seguridad* lleva la etiqueta **EPP**.
- **Resguardos de sistemas:** laptops, celulares, lámparas y EPP en resguardo vigente, ligados al trabajador o con su número de empleado. Los cancelados no aparecen.
- El botón **Entregar EPP desde almacén** aparece si tienes el permiso de salidas de Almacén.
- La hoja **Imprimir expediente** incluye esta misma lista.

### Reportes
Menú **Recursos Humanos › Reportes** (cualquiera con acceso a RRHH puede consultarlos):
- **Expedientes:** colaboradores activos con documentos pendientes y cuáles les faltan; filtro por departamento y opción para ver también los completos.
- **Altas y bajas:** movimientos de un periodo con totales, rotación (bajas entre activos de hoy), resumen por departamento y motivo de cada baja.
- **Plantilla:** activos por departamento y puesto, y por centro de costos.
- **Contratos:** contratos vencidos o que vencen en los próximos días (30 por omisión) y cuántos hay de cada tipo. El tipo de contrato y su vencimiento se capturan en Personal › Editar › Datos laborales.
- **Cumpleaños:** cumpleaños y aniversarios de ingreso del mes que elijas.

### Checador
El checador se abre en **https://clfmarca.com/checador**, pero solo funciona en los dispositivos (tabletas, celulares o PC) que Recursos Humanos activó.

**Activar un dispositivo** (requiere el permiso de registrar personal):
1. **Recursos Humanos › Checador** → escribe el nombre del dispositivo (por ejemplo, "Tableta unidad San Julián") → **Dar de alta**.
2. Aparece un **QR y un enlace** que solo se muestran una vez y vencen en 24 horas.
3. En el dispositivo, escanea el QR o abre el enlace y pulsa **Activar este dispositivo**. Queda abierta la pantalla del checador.
4. Si se pierde o roban el dispositivo: **Revocar**. Para reactivarlo o cambiarlo por otro: **Nuevo enlace** (el anterior deja de funcionar al usarse el nuevo).

**Cámara:** al checar se toma una foto con la cámara del dispositivo. La primera vez el navegador pide permiso para usar la cámara: pulsa **Permitir**.
- **Tableta o celular:** usa la cámara frontal.
- **PC con webcam:** si hay más de una cámara aparece **Cambiar cámara** debajo de la imagen; elige la webcam y el dispositivo la recuerda.
- Si la cámara no funciona, la pantalla lo avisa en amarillo y las checadas se registran **sin foto**.

**Checar:** el empleado se pone frente a la cámara, teclea o escanea su número y pulsa **Checar**. Ve su nombre, su foto y la hora.
- Solo pueden checar los empleados **de alta** en el sistema; los demás ven "NO VERIFICADO".
- **Sin internet:** la checada se guarda en el dispositivo con su hora ("GUARDADA SIN CONEXIÓN") y se envía sola al volver la señal. No cierres ni recargues la pantalla mientras no haya señal, y no borres los datos del navegador.
- Las checadas aparecen en **Asistencia** junto con las del reloj anterior. La columna **Fotos** muestra cada checada del día que tiene foto (📷 y la hora); al pulsarla se abre la foto. En **Checador**, la columna **Con foto** dice cuántas checadas de hoy de cada dispositivo traen foto: si es 0, la cámara de ese dispositivo no está funcionando.

**[Por completar]**

## 9. Seguridad

### Recorridos
1. **Seguridad › Recorridos › Nuevo recorrido.**
2. Por cada anomalía anota: área, lugar, descripción, **responsable de corregir**, **fecha compromiso** y una **foto** (opcional).
3. Si ya se corrigió en el momento, anota la corrección (y su foto): la anomalía queda cerrada.

### Pendientes
**Seguridad › Pendientes** reúne las anomalías sin corregir y las acciones de accidentes sin cumplir. Primero sale lo que vence antes; lo vencido aparece en rojo.
- Para cerrar una anomalía: escribe cómo se corrigió, agrega la foto si la hay y pulsa ✓.
- Para una acción de accidente: **Cumplida**.
- Filtros: búsqueda por responsable, área o descripción, y "Solo vencidos".

**Aviso por correo:** cada lunes se envía un resumen de los pendientes vencidos a los correos configurados por Sistemas. Si no hay vencidos, no se envía.

### Accidentes e incidentes
Informe con fecha, turno, área, equipo, persona involucrada, lesión, causas y acciones preventivas o correctivas con responsable y fecha.

## 10. Laboratorio, Producción, Desarrollo

- **Laboratorio:** muestras y pruebas de resistencia; el sistema avisa qué rupturas tocan hoy.
- **Producción:** producción diaria, presupuesto y colados con su cobranza.
- **Desarrollo:** avance de obra, voladuras y estimaciones de topografía.

**[Por completar]**

## 11. Clínica (confidencial)

Historiales clínicos, exámenes periódicos, empresas externas, médico designado y reportes. Los datos médicos se guardan cifrados.

**[Por completar]**

## 12. Configuración (Sistemas)

**Usuarios y permisos.** En la lista de usuarios marca la casilla de cada persona (o la de arriba para toda la página; *Por página* deja ver 50 o 100) y aparece una barra con lo que puedes hacer con todos los seleccionados:
- *Aplicar los mismos permisos…* abre una ventana con los accesos y acciones por módulo. Lo que marques **reemplaza** sus permisos; si activas *Conservar los permisos que ya tienen*, solo se **agregan**.
- *Activar* o *Desactivar* las cuentas (tu propia cuenta nunca se modifica).
- *Eliminar*: solo se borran las cuentas que no han capturado nada. Las que tienen registros (movimientos, requisiciones, pedidos, mensajes…) se conservan para no perder quién hizo cada cosa; el aviso dice cuáles son y cuántos registros tienen, y lo indicado es desactivarlas.

Además: **chat interno** (encender o apagar para todos y elegir quién lo usa; solo superadministrador; arranca apagado), centros de costos, tabla de vacaciones, cargas masivas, resguardo de equipos de cómputo (con firma digital por correo), Tailscale, Starlink, consumibles, bitácora del sistema y eliminación de registros.

### Resguardo de equipos
1. Registra el resguardo con el correo del responsable. Elige al **Trabajador (de Personal)** para llenar nombre, puesto, departamento y número de empleado; así el resguardo aparece en su expediente.
2. El sistema le envía un enlace para firmar desde el celular.
3. Al firmar, queda guardado el formato firmado y Sistemas recibe un aviso por correo.

---

## Preguntas frecuentes

**No veo un módulo.** Te falta el permiso; pídelo al administrador de tu área o a Sistemas.

**Me sacó del sistema.** Alguien entró con tu usuario desde otro equipo, o la sesión expiró.

**Al guardar marcó un error y perdí las fotos.** El navegador no conserva las fotos elegidas cuando hay un error; vuelve a elegirlas.

**Soporte:** Sistemas · sistemas@clfmarca.com
