# Manual de usuario — Sistema de Administración Integral

**Concreto Lanzado de Fresnillo MARCA** · Borrador · Última revisión: 31/12/2026

> Este manual se actualiza junto con el sistema: cada cambio que modifica una pantalla o un procedimiento
> debe reflejarse aquí en el mismo cambio. Las secciones marcadas **[Por completar]** necesitan revisión del área.

**Cambio de SISAD al sistema nuevo (1 de enero de 2027):** cada área tiene su guía en `manuales/migracion-2027/`; empieza por `00-plan-general.md`.

**Contenido:** 1 Entrar · 2 Cómo está organizado y permisos · 3 Inicio, requisiciones y soporte · 4 Registro vehicular · 5 Mantenimiento · 6 Almacén · 7 Compras · 8 Recursos Humanos · 9 Seguridad · 10 Laboratorio, Producción y Desarrollo · 11 Clínica · 12 Sistemas y Configuración · 13 Compromisos y minutas · Glosario · Preguntas frecuentes

---

## 1. Entrar al sistema

1. Abre **https://clfmarca.com/login** desde la computadora o el celular. Guárdala en favoritos; si tienes la anterior (`/registroVehicular/login`), te lleva sola a la nueva.
2. Escribe tu **usuario** y **contraseña**.
3. La primera vez el sistema te pide **cambiar la contraseña** (también si Sistemas te asignó una temporal).

**¿No tienes cuenta?** Se crea con una invitación que llega a tu correo:
1. Abre el correo *Invitación para registrarte en el Sistema de Administración Integral* y pulsa **Registrarme**. El enlace es personal, sirve una vez y vence a los 15 días.
2. Captura tu nombre, usuario, centro de costos, departamento y contraseña (mínimo 8 caracteres, con letras y números) y pulsa **Enviar solicitud**.
3. Espera el correo de respuesta. Hasta que Sistemas acepte tu solicitud no puedes entrar.

**Una sola sesión por usuario.** Si entras desde otro equipo, la sesión anterior se cierra.

**Recordarme en este equipo.** Si marcas la casilla, no tendrás que volver a entrar en ese equipo durante 30 días. Deja de servir si sales con *Cerrar sesión*, entras desde otro equipo o cambias tu contraseña. No la uses en equipos compartidos.

**Demasiados intentos.** Con 5 contraseñas equivocadas en un minuto (o 20 en una hora) hay que esperar el tiempo que indica la pantalla; tu cuenta no se bloquea.

**¿Olvidaste tu contraseña?** Pide a Sistemas una contraseña temporal; al entrar tendrás que cambiarla.

**Cambiar tu contraseña cuando quieras:** toca tu nombre, arriba a la derecha, y elige **Cambiar contraseña**. Pide la actual y la nueva dos veces. La nueva lleva al menos 8 caracteres, con letras y números, y debe ser distinta de la actual.

**Salir:** en ese mismo menú, **Cerrar sesión**. Hazlo siempre en equipos compartidos.

## 2. Cómo está organizado

- **Menú lateral:** agrupa las opciones por área (Mantenimiento, Almacén, Compras…). Solo ves las áreas a las que tienes permiso.
- **Buscar en el menú:** el cuadro de arriba del menú (atajo `Ctrl K`) encuentra cualquier opción escribiendo parte de su nombre.
- **Ubicación:** arriba de cada pantalla se ve dónde estás, por ejemplo *Seguridad › Pendientes*.
- **En el celular** el menú se abre con el botón ☰. Las tablas anchas se deslizan hacia un lado.
- **Ayuda de la pantalla:** el botón **?** de la esquina inferior derecha (arriba del globo del chat) abre una guía breve de la pantalla en la que estás: para qué sirve y cómo se usa. Se cierra con la ✕, con Esc o tocando fuera.
- **Asistente de ayuda:** si Sistemas lo encendió, la misma ventana del botón **?** trae un cuadro para escribir tu duda (por ejemplo, «¿cómo cierro una orden de trabajo?») y una inteligencia artificial contesta con base en este manual.
  - Solo orienta: no ve ni cambia datos del sistema. Puede equivocarse; si algo no coincide con tu pantalla, pregunta a Sistemas.
  - Escribe la duda completa en cada pregunta: no recuerda la anterior. Hay un límite de 20 preguntas al día por persona.
  - No escribas datos personales ni médicos: la pregunta sale a un servicio externo gratuito (Gemini, de Google), que puede usarla para mejorar sus productos, y Sistemas también puede verla. Tampoco escribas datos confidenciales de la empresa.

### Permisos

| Tipo de usuario | Qué puede hacer |
|---|---|
| **Administrador de área** | Todo en el módulo de su departamento. Asigna acciones a su equipo en **Inicio › Mi equipo**. |
| **Auxiliar** | Solo las acciones que le asignaron (por ejemplo, en Almacén: registrar salidas pero no entradas). |
| **Gerencia** | Consulta todos los módulos sin modificar, más el **Panel de Gerencia**. |
| **Sistemas** | Todo, más el menú **Sistemas** (panel, servicios, detectores, resguardo de equipos, consumibles, Tailscale y Starlink). |
| **Superadministrador** | Todo, más **Configuración** (usuarios, invitaciones, notificaciones, chat, asistente, centros de costos, tabla de vacaciones, cargas masivas, bitácora y eliminar registros). |
| **Vigilancia** | Registra salidas y entradas de vehículos; también tiene Soporte y Tutoriales. |

**Clínica es confidencial:** ni Sistemas ni Gerencia la ven por su departamento. **Nóminas** tampoco se ve por departamento, ni en Recursos Humanos: el permiso se da persona por persona. En **Compromisos**, Sistemas solo ve los de su área, porque hay datos de salud de trabajadores.

Si te falta una opción que necesitas, pide el permiso al administrador de tu área.

#### Permisos que se pueden dar en cada módulo

Un auxiliar solo hace lo que tiene marcado. *Consultar* permite ver las pantallas sin cambiar nada.

| Módulo | Permisos |
|---|---|
| Almacén | Consultar · entradas · salidas y entregas · editar materiales y refacciones · cambiar ubicaciones · marcar materiales de requisiciones · inventario físico, mínimos y máximos |
| Compras | Consultar · cambiar estatus de requisiciones · cotizaciones y pedidos (los autoriza el administrador) · proveedores · pagos · caja chica |
| Recursos Humanos | Consultar · registrar y editar personal · registrar e importar kárdex · ver y editar el sueldo diario |
| Reclutamiento | Consultar su unidad · capturar · perfiles de puesto y unidades · tabuladores de sueldo |
| Pre-nómina | Consultar su unidad · capturar y enviar · devolver a la unidad · designar quién captura y la fecha límite |
| Nóminas | Consultar · calcular · cerrar, reabrir y marcar como pagadas · configurar |
| Conductores | Consultar · registrar y editar |
| Vehículos y salidas | Consultar vehículos · registrar, editar e importar · consultar y exportar salidas |
| Mantenimiento | Consultar · estado de unidades · backlog · órdenes de trabajo · mecánicos · servicios externos · preventivo (lecturas, servicios y gamas) · combustible · checklist diario · componentes mayores |
| Seguridad industrial | Consultar · recorridos · accidentes e incidentes · elaborar permisos de trabajo · autorizar permisos de trabajo |
| Laboratorio | Consultar · registrar muestras y rupturas |
| Producción | Consultar · producción diaria y presupuesto · colados y cobranza |
| Desarrollo | Consultar · registrar avance |
| Clínica | Consultar · registrar exámenes y consultas · medicamentos |
| Compromisos y minutas | Consultar todas las áreas · registrar avances · cargar y descargar el concentrado |
| Proyectos | Consultar · crear y actualizar |
| Panel de Gerencia | Consultar los indicadores |

Requisiciones, Soporte de Sistemas y Directorio no necesitan permiso: los usa cualquier persona con cuenta, salvo Vigilancia, que solo tiene Soporte.

## 3. Inicio

- **Al entrar** el sistema abre el **Panel** del módulo de tu departamento (por ejemplo *Recursos Humanos › Panel*). Si tu departamento no tiene módulo, abre el panel de Registro vehicular. El logotipo del menú te regresa ahí.
- **Panel de cada módulo:** la primera opción de cada área del menú (Registro vehicular, Mantenimiento, Recursos Humanos, Seguridad, Laboratorio, Producción, Desarrollo, Clínica, Almacén y Compras). Arriba tiene **accesos directos** a lo que más se usa en el área (por ejemplo *Nueva alta*, *Nuevo vale de salida*, *Nueva orden de trabajo*); solo aparecen los que tu permiso permite. Después muestra los indicadores del periodo y los pendientes al día de hoy (cada recuadro abre la pantalla con el detalle) y abajo **gráficas**.
  - **Periodo:** por omisión el mes en curso. Puedes elegir *Esta semana*, *Semana pasada* (resumen semanal, de lunes a domingo), *Este mes*, *Mes pasado* u *Otras fechas* (hasta un año). Con un periodo de hasta dos semanas las gráficas comparan las últimas 8 semanas; con uno más largo, los últimos 6 meses. Los pendientes (abiertas, por vencer, de hoy) siempre son al día de hoy.
  - **PDF del resumen:** pulsa **Generar PDF**, desmarca las fichas y gráficas que no quieras, pulsa **Imprimir o guardar PDF** y en la ventana de impresión elige *Guardar como PDF*. Sale con el nombre del módulo, el periodo, la fecha y quién lo generó. Los pendientes que requieren atención se marcan con una franja naranja. El panel de Registro vehicular es el antiguo *Panel principal*, con las gráficas de movimientos de vehículos. No lleva accesos directos: los módulos se abren desde el menú lateral o con **Ctrl K**.
- **Panel de Gerencia** (Gerencia o quien tenga el permiso): elige el mes y pulsa **Ver**. Reúne lo principal de cada área: producción, colados y su cobranza pendiente, avance de obra, compras y salidas de almacén en pesos, combustible, requisiciones y autorizaciones pendientes, órdenes de trabajo y costo de mantenimiento, anomalías y accidentes, rupturas de laboratorio y personal activo. Compara los últimos 6 meses. Lo pendiente es al día de hoy.
- **Requisiciones:** pide material o servicios a Compras y sigue su estado.
  1. **Nueva requisición:** llena solicitante, prioridad (urgente, media o baja), centro de costos y **justificación técnica**.
  2. Por cada material anota nombre y cantidad y, si aplica, unidad, aplicación, **equipo destino** y justificación. Puedes agregar varios.
  3. Pulsa **Guardar solicitud**. Si eres auxiliar queda *Por autorizar*; la de un administrador de área llega directo a Compras.
  4. **Autorizar:** el administrador del departamento la ve en *Requisiciones* y pulsa **Autorizar** (comentario opcional) o **No autorizar** (el motivo es obligatorio).
  - **Estados:** *Por autorizar* → *Enviada a compras* → *Cotizando* → *En proceso* → *En tránsito* → *Pedido* → *Entregada*. Compras los cambia según avanza y puede saltarse alguno; al autorizar un pedido, la requisición pasa sola a *En proceso* (si faltan materiales por pedir) o a *Pedido*. También puede terminar *No autorizada* o *Cancelada*. Una requisición entregada o cancelada ya no cambia.
  - La lista muestra las que tú hiciste; los administradores ven además las que esperan su autorización. Se filtra por estado y se busca por folio, solicitante o material.
  - **Buscar pieza en el catálogo:** al hacer la requisición, escribe en el buscador el nombre, número de parte, clave, marca o modelo del equipo (puedes combinar palabras, por ejemplo *fleetguard 416F*). Cada resultado muestra foto, números equivalentes, existencia en almacén y la última compra (precio, proveedor y fecha). **Usar en la requisición** llena el material y la unidad en un registro vacío.
  - **Buscar en internet:** los botones Google, Imágenes, Mercado Libre y Amazon abren una búsqueda con lo que escribiste o con la marca y número de parte del resultado, para identificar piezas que todavía no están en el catálogo.
- **Soporte de Sistemas:** levanta un ticket cuando algo falla o necesitas algo de Sistemas. Lo puede usar cualquier persona con cuenta, incluida Vigilancia.
  1. En **Nuevo ticket** elige qué necesitas y tu unidad, y escribe qué pasa. Los detalles y la foto o PDF (hasta 10 MB) son opcionales, pero ayudan. No escribas contraseñas.
  2. Marca **Es urgente** solo si no puedes trabajar.
  3. Pulsa **Enviar a Sistemas**. El ticket recibe un folio REG y queda en *Mis tickets*, donde solo ves los tuyos.
  - Cuando Sistemas contesta o cambia el estado, aparece un número junto a *Soporte de Sistemas* en el menú y la marca *Novedad* en el ticket. No llega correo.
  - Dentro del ticket puedes agregar comentarios. Si está *Resuelto* y sigue fallando, escribe qué pasa y pulsa **Reabrir ticket**.
- **Directorio:** contactos de la empresa. El icono de copiar, junto a cada correo, lo deja en el portapapeles; la palomita confirma que se copió.
- **Tutoriales:** videos de alrededor de un minuto, con voz y subtítulos, que enseñan los pasos de cada pantalla. Solo aparecen los de tus permisos: si te dan uno nuevo, sus videos aparecen solos.
  - Busca por nombre o baja hasta tu área y pulsa el video. En las pantallas que tienen uno, el botón **?** lo ofrece con *Ver video*.
  - Hay videos de todos los módulos. El de *Registrarte con una invitación* lo ve el superadministrador, en Configuración, para enviárselo a los invitados, que todavía no pueden entrar.
  - Las personas y los importes de los videos son inventados.
  - *Subir o cambiar videos* (solo superadministrador): al final de la misma pantalla, selecciona uno o varios MP4 sin cambiarles el nombre y pulsa **Subir**. Si el video ya existe, se reemplaza. *Faltan … por subir* dice cuáles no se han cargado; mientras tanto nadie los ve.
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
1. **Registrar salida:** elige la unidad y el conductor, anota el motivo y el kilometraje, y marca solo lo que esté mal en la revisión. Las fotos son opcionales (hasta 10) y sirven como evidencia de daños. En **Pase de salida** se agrega la foto de la nota escrita por Almacén y autorizada por Vigilancia (hasta 3); si falta, un SuperAdmin la agrega después. Si la unidad lleva **material sin pase**, marca la casilla *Sale material sin pase de salida* y anota qué material es: al guardar se avisa por correo a los responsables y la salida queda señalada en Movimientos y en el reporte de turno. El pase se abre desde **Ver pase de salida** al registrar la entrada o con la **P** en la lista de movimientos cerrados.
2. **Registrar entrada:** busca el movimiento abierto, anota el kilometraje de regreso y la revisión. Las fotos son opcionales (hasta 7); en la lista de movimientos cerrados se abren con la **E**.
3. **Entrada sin salida previa:** para vehículos que entran sin haber salido de aquí. Arriba se elige el tipo:
   - **Proveedor o visita:** empresa, placas, conductor, a quién visita y motivo; las fotos son opcionales. El vehículo aparece en **Visitas dentro** hasta que se pulsa **Registrar salida** (toma la hora actual; con *Salió a otra hora* se anota la real). Si lleva más de 12 horas dentro se marca en rojo.
   - **Unidad de la empresa:** la unidad, el centro de costos de donde viene (si es otro lugar, se anota en Notas), conductor, kilometraje, combustible y revisión. El kilometraje cuenta para el mantenimiento preventivo. Cuando vuelva a salir, se usa **Registrar salida** como siempre. No cambia el centro de costos asignado a la unidad ni genera orden de trabajo: si llegó con daños, avisa a Mantenimiento (también se envía el correo de *Notificaciones*, si está configurado).
   - Si la unidad tiene una salida abierta, el sistema pide usar **Registrar entrada**. Un registro equivocado lo elimina un SuperAdmin.

**Con tablet, al momento:** la fecha y hora ya vienen con la hora actual. **Agregar foto** abre la cámara trasera de la tablet; cada foto aparece en miniatura, se puede quitar con la **×** y el botón se pulsa otra vez para agregar más. Funciona igual en la salida (hasta 10 fotos), en la entrada y en la entrada sin salida previa (hasta 7).

**Con la cámara de la PC:** en computadora, junto a **Agregar foto** aparece **Usar cámara de la PC**. Abre una ventana con la imagen en vivo; pulsa **Tomar foto** las veces que haga falta y **Listo** al terminar. Si hay varias cámaras conectadas, elige cuál en **Cámara**; la computadora recuerda la elegida. La primera vez el navegador pide permiso: pulsa **Permitir**. Las fotos se guardan hasta que se guarda el registro.

**Fotos y pase después de la salida (SuperAdmin):** en **Editar** movimiento, la sección *Fotografías y pase de salida* muestra las fotos de la salida y *Fotografías de entrada* las del regreso; se abren al pulsarlas. Marca **Quitar** en las que sobren o usa **Agregar foto**, y pulsa **Guardar Cambios**. Las fotos quitadas se borran definitivamente. Las fotos y el pase no aparecen en el reporte de turno.

**Reporte del movimiento (SuperAdmin):** en **Editar** movimiento, el botón **Reporte del movimiento** abre en otra pestaña una hoja carta vertical con los datos de la salida, las notas de Vigilancia, las fotografías, el pase de salida y la entrada, además de quién la imprimió y cuándo. Muestra lo que está guardado: si cambiaste algo, pulsa antes **Guardar Cambios**. **Imprimir** también permite guardarla como PDF.

**Desde PC, después:** también se puede registrar desde una computadora, anotando la fecha y hora reales (en PC, **Agregar foto** abre el explorador para elegir fotos guardadas y **Usar cámara de la PC** las toma en el momento). Si se captura más de 30 minutos después de la hora real de salida o entrada, el movimiento queda marcado con la etiqueta amarilla **Capturada … después** (por ejemplo *Capturada 3 h después*) en la lista de movimientos y al registrar la entrada. Al pasar el cursor sobre la etiqueta se ve cuándo se capturó.

**Reporte de turno (Vigilancia):** en *Registro vehicular › Reporte de turno* (o el botón **Reporte de turno** en Movimientos). Al abrirlo muestra el turno en curso; se puede elegir otra fecha y el turno (**Día 06:00 a 18:00** o **Noche 18:00 a 06:00**, que termina al día siguiente) y pulsar **Ver**. Con **Solo lo que registré yo** muestra únicamente los movimientos que capturó quien imprime.
- La hoja trae: resumen (salidas, entradas y unidades fuera al cierre), cada movimiento del turno con unidad, conductor, salida (hora, km y combustible), destino y motivo, quién autorizó, entrada, km recorridos, revisión (anomalías al salir y las nuevas al regresar), notas y quién registró la salida (S) y la entrada (E). Las capturas tardías aparecen marcadas.
- Incluye las **visitas y unidades de otros centros de costos** que entraron o salieron en el turno, y las visitas que siguen dentro al cierre.
- Después, la lista de **unidades que se entregan fuera** al cierre del turno, un espacio para observaciones y las firmas en papel: **Entrega** (vigilante del turno), **Recibe** (vigilante del siguiente turno) y **Vo. Bo.** del supervisor.
- **Imprimir** abre la impresión en hoja carta horizontal; también se puede guardar como PDF.

### Salidas
*Registro vehicular › Salidas* es el historial: fecha, unidad, conductor, quién registró, estado (*Abierto*, *Completado* o *Cancelado*), kilómetros recorridos, destino, motivo y quién autorizó. Busca dentro de la tabla y descárgala con **Exportar CSV** o **Exportar Excel**.

### Conductores
- **Nuevo conductor:** elige a la persona de Personal y captura su licencia: tipo (A, B, C o F) y fecha de vencimiento.
- Las licencias vencidas o que vencen en 30 días aparecen en un aviso, en Conductores y en Personal.
- Si el trabajador causa baja en Personal, su registro de conductor se desactiva solo.

### Vehículos y equipos
- **Consultar:** elige la unidad y se abre su ficha con foto, identificación, asignación, motor y documentos. *Falta capturar* dice qué datos no tiene.
- **Nueva unidad** y **Editar ficha:** además de los datos generales, revisa dos que usan otros módulos:
  - **Se mide en** (horas o kilómetros): sin medidor la unidad no aparece en los pendientes del checklist ni se le pide lectura al cargar combustible.
  - **Familia** (por ejemplo TROMPO o SCOOP): liga al equipo con sus gamas de preventivo y lo compara con equipos iguales. Escríbela siempre igual.
- **Documentos:** foto, tenencia, tarjeta de circulación y póliza, de hasta 5 MB cada uno (los documentos, en PDF, JPG o PNG). Con las fechas de vencimiento de la **póliza** y la **verificación**, el sistema avisa desde 30 días antes.
- **Carga masiva CSV:** descarga la plantilla, llénala y súbela (máximo 5 MB). Actualiza la unidad si coincide la clave, la placa o el número de serie; si no, la crea. **Ver líneas omitidas** dice qué no se cargó y por qué.

### Conductores sin licencia registrada
**Falta registro de licencia:** el personal puede estar dado de alta como conductor de forma provisional, sin tipo ni vencimiento. En Conductores y en Personal un aviso rojo dice cuántos faltan (**Ver solo estos** los lista); cada uno aparece como **Falta registro** y al registrar una salida se ve *(falta registro de licencia)* junto al nombre: el sistema **no comprueba** su licencia, así que Vigilancia debe pedirla antes de dejar salir la unidad. Al capturar la licencia en Conductores o en el expediente de Personal, deja de ser temporal.

## 5. Mantenimiento

| Opción | Para qué sirve |
|---|---|
| Tablero de unidades | Estado de cada equipo (operando, en taller…). |
| Escanear QR | Abre la ficha del equipo desde la etiqueta QR con el celular. |
| Checklist diario | El operador revisa el equipo al iniciar; las fallas pueden abrir una orden de trabajo. Los equipos sin checklist del día salen agrupados por prefijo (CLF, COP…) con su total; toca un grupo para cerrarlo o abrirlo. |
| Preventivo | Lecturas de horómetro/odómetro, servicios por gama y órdenes de trabajo preventivas. |
| Órdenes de trabajo | Reparaciones: mecánicos, refacciones usadas (desde Almacén) y cierre. |
| Servicios externos | Trabajos hechos por talleres externos. Compras también entra (menú Compras → Servicios externos) para **complementar** costos, factura y fecha de recepción; registrarlas o editarlas es de Mantenimiento. |
| Componentes mayores, Llantas | Montajes y vida de componentes. |
| Combustible, Rendimiento | Despachos de combustible y lubricantes, y consumo por equipo. |
| Indicadores, Costo por equipo | Disponibilidad, fallas y costo de mantenimiento (refacciones netas de devoluciones). |
| Backlog, Códigos de falla, Mecánicos | Catálogos y trabajos pendientes. |

### Orden de trabajo paso a paso
1. **Abrir:** *Mantenimiento › Órdenes de trabajo › Nueva*. Elige el equipo, el tipo (**Correctivo** o **Preventivo**; el preventivo pide la gama de servicio), fecha y hora de inicio, turno, lectura de horómetro u odómetro, quién reportó y la falla reportada. También se abre desde el **Checklist diario** cuando el operador marca una falla, o desde **Preventivo** para los servicios que ya tocan.
2. **Registrar el trabajo:** en **Editar** se capturan las **actividades** (sistema, aplicación y descripción), los **mecánicos** con sus horas y, si hace falta, refacciones de referencia.
3. **Refacciones reales:** Almacén hace el **vale de salida** ligado a la orden. El costo de la orden usa esos vales (costo real, menos devoluciones); lo capturado en la orden solo es estimado.
4. **Esperando refacción:** si el trabajo se detiene, cambia el estado a **Esperando refacción** y anota qué falta. Cuando llega, regrésala a **En proceso**. Cada cambio queda en el historial de la orden.
5. **Cerrar:** pulsa **Cerrar orden**, anota la fecha y hora de término y las horas de trabajo. Debe tener al menos una actividad. En las correctivas también se eligen el **problema**, la **causa** y la **solución** (catálogo de *Códigos de falla*), que alimentan los indicadores.
6. Al cerrar una **preventiva**, el servicio queda registrado en el plan del equipo con su lectura, y la lectura se agrega al equipo si es la más alta.
7. **Imprimir** genera la hoja de la orden.

### Tablero y código QR del equipo
- **Tablero de unidades:** toca el ícono de un equipo para marcarlo **Disponible** o **No disponible** y anotar por qué.
- **Etiquetas QR:** marca los equipos, imprime las etiquetas y pégalas en cada uno.
- **Al escanear el QR** con el celular (la cámara o *Escanear QR*) se abre la página del equipo, después de iniciar sesión. Según tus permisos puedes:
  - **Guardar lectura** del horómetro u odómetro.
  - Hacer el **checklist** de hoy.
  - En **Reportar falla**, describirla y pulsar **Abrir orden de trabajo**.
  - Ver el próximo servicio preventivo, las órdenes abiertas y el historial completo.

### Checklist diario del operador
1. Escanea el QR del equipo y abre el checklist de hoy.
2. Contesta **todos** los puntos: bien o falla. Cada falla lleva su comentario.
3. Anota la lectura del medidor (no puede ser menor que la última), notas y una foto de hasta 8 MB si hace falta. Guarda.

- Si falla un punto **crítico**, el equipo queda **no disponible** hasta que Mantenimiento lo revise.
- En *Checklist diario*, Mantenimiento ve los del día, primero los que tienen fallas, y los equipos que faltan. Desde un checklist con fallas se abre su orden de trabajo (una por checklist).
- **Puntos del checklist:** con el permiso de preventivo se agregan, se marcan como críticos y se activan o desactivan. Un punto sin familia se revisa en todos los equipos.

### Mantenimiento preventivo
- **Gamas:** son las rutinas de servicio de una familia, con cada cuántas horas o kilómetros toca y sus tareas. Escribe la familia **igual** que en los equipos; si no coincide, el equipo no aparece y la pantalla dice cuántos están así.
- **Qué servicio toca:** el sistema avanza de paso en paso (por ejemplo, cada 250 horas) y en cada uno pide la gama más grande que le corresponde: 250, 500, 250, 1000… Un servicio hecho un poco antes o después cuenta como el más cercano.
- **Estados:** *Vencido* (ya se pasó), *Próximo* (falta el 10 % del intervalo o menos; en equipos por horas, también al faltar 50 y 20 horas), *Al día* y *Sin lectura*.
- **Lecturas:** captura la nueva lectura de uno o varios equipos, elige la fecha y pulsa **Guardar lecturas**. También llegan del checklist y del QR.
- **Órdenes:** **Generar orden** crea la de un equipo, con las tareas de su gama; **Generar órdenes de vencidos y próximos** crea las de todos.

### Servicios externos
1. Mantenimiento registra la orden: taller, equipos y trabajos solicitados.
2. **Imprimir** saca la hoja para el proveedor.
3. Mantenimiento o Compras la **complementa** con costos, factura y fecha de recepción. Esos costos entran al *Costo por equipo*.

### Componentes mayores y llantas
1. Da de alta el componente (motor, transmisión, convertidor, diferencial, bomba hidráulica, mando final…) o la llanta, con su número de serie, marca, horas que ya traía, **vida útil esperada** y costo.
2. **Montar:** elige el equipo, la fecha y la lectura del horómetro. En llantas, también la posición; no deja montar dos en el mismo lugar. Sin lectura, ese periodo no suma horas.
3. **Desmontar:** fecha, lectura, motivo y dónde queda: almacén, reparación o baja.

- Las horas se suman de todos los equipos donde ha estado. Al llegar al 90 % de su vida útil aparece un aviso.
- La ficha guarda los montajes, las órdenes de trabajo y lo gastado. En *Llantas* se compara el costo por hora de cada marca con las que ya se dieron de baja.

### Combustible y rendimiento
- **Despacho:** equipo, producto (diésel, gasolina, aceites, anticongelante o grasa), litros, fecha y, si se tiene, turno, costo por litro, vale y quién despachó. En diésel y gasolina la **lectura es obligatoria** si el equipo tiene medidor.
- **Totales:** arriba de la lista, litros e importe por producto en el periodo.
- Un despacho equivocado se elimina y se captura de nuevo. Los que vienen de SISAD no se borran.
- **Rendimiento:** litros por hora, o kilómetros por litro, de carga a carga. Hacen falta al menos dos cargas con lectura. Se marca como consumo alto al equipo que gasta más de 25 % arriba de la mediana de su familia; para comparar, la familia necesita tres equipos o más con datos.

### Indicadores y costos
Por omisión muestran el mes actual y los dos anteriores; se filtran por familia y área.

| Indicador | Qué significa |
|---|---|
| Disponibilidad | Parte del tiempo del periodo (las 24 horas del día) en que el equipo no estuvo parado por una orden. |
| MTBF | Horas promedio entre una falla y la siguiente. Mientras más alto, mejor. |
| MTTR | Horas promedio que tarda en repararse una falla. Mientras más bajo, mejor. |
| Cumplimiento del preventivo | Equipos con servicio al día o próximo, entre los que tienen gama y lectura. |
| Fallas por problema y causa | Las más frecuentes primero, con sus horas de paro. |

- El tiempo parado sale de las horas capturadas al **cerrar** cada orden; las abiertas cuentan hasta hoy. Una orden olvidada sin cerrar baja la disponibilidad.
- **Costo por equipo:** mano de obra, refacciones de órdenes, salidas directas de almacén, servicios externos y combustible, con el costo por hora o kilómetro. Lo que está en otra moneda se muestra aparte.

### Backlog, códigos de falla y mecánicos
- **Backlog:** piezas que necesita un equipo. Pulsa **Seleccionar equipo** y registra descripción, cantidad, costo, sistema, criticidad y estado: *Requerida*, *Comprada* o *Utilizada*. Abajo aparecen las requisiciones de ese equipo.
- **Códigos de falla:** problema, causa y solución para cerrar órdenes correctivas. Un código en uso no se borra: se desactiva.
- **Mecánicos:** se eligen de Personal. Su costo por hora es el sueldo diario entre las horas de su jornada.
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
- **Entrada sin pedido:** en *Entradas y salidas*, elige el almacén (centro de costos), la fecha, la factura y, por cada material, nombre, cantidad, costo y ubicación. Si el material ya existe, **elígelo de la lista** para que se sume su existencia; crear otro con el mismo nombre pide el nombre de quien lo autoriza.
- **Captura el costo.** Sin costo, el inventario valorizado y el costo de las órdenes de trabajo salen incompletos.
- **Traspasos:** envía material a otro almacén; el otro almacén lo recibe para que entre a su inventario. Al registrarlo se avisa por correo a los designados del almacén de destino, con origen, quién lo lleva y la lista de material (se configuran en *Notificaciones*).

**Traspaso paso a paso**
1. **Nuevo traspaso:** almacén de origen y destino, fecha, quién lo lleva y los materiales. Al guardar, el material **sale** del origen y queda *En tránsito*.
2. El almacén de destino abre el traspaso, revisa la cantidad de cada material, elige ubicación y lo recibe. Llega con el mismo costo que tenía.
3. Si llegó menos, captura lo que llegó: queda *Recibido con diferencia*. No se puede recibir más de lo enviado.
4. Mientras está en tránsito, el origen puede usar **Cancelar traspaso**, con motivo, y el material regresa a su inventario.

### Inventario
- **Inventario:** existencias por almacén.
- **Ficha del material:** además de clave, unidad y aplicación, captura **marca/fabricante**, **número de parte del fabricante** y **modelos de equipo compatibles**. Con esos datos los demás encuentran la pieza al requisitar; las **equivalencias** (otros números de parte) también se buscan.
- **Inventario físico:** conteo y ajuste de diferencias.
  1. Abre un conteo de todo el almacén o de una categoría. Solo puede haber uno abierto por almacén.
  2. Captura lo contado y pulsa **Guardar esta página**, o usa **Descargar CSV**, llena la columna *Contado* y vuelve a cargarlo. Deja vacío lo que no contaste; escribe 0 si no hay.
  3. Revisa *Con diferencia* y *Sin contar*.
  4. El administrador de Almacén pulsa **Aplicar ajustes**: lo que sobra entra y lo que falta sale. Lo que no se contó no se toca. La diferencia se calcula con la existencia de ese momento, pero conviene no mover material durante el conteo.
- **Mínimos y máximos:** captura el mínimo y el máximo de cada material en tu almacén. La lista muestra lo que está en el mínimo o abajo y sugiere cuánto pedir para llegar al máximo. Marca lo que quieras, elige la prioridad y pulsa **Generar requisición con lo seleccionado**. Si ya está pedido, aparece el folio de su requisición.
- **Ubicaciones:** racks o lugares del almacén, cada uno con su nivel. Se piden al recibir material. Las que ya no se usan se desactivan; siempre queda al menos una activa.
- **Etiquetas:** elige los materiales y cuántas etiquetas de cada uno, y pulsa **Ver etiquetas para imprimir**. El código es el de barras del material o, si no tiene, su clave.
- **Refacciones:** catálogo que comparten Almacén y Mantenimiento. Solo Almacén lo edita.

### Reportes
- **Inventario valorizado:** valor de las existencias a una fecha, con costo PEPS.
- **Sin movimiento:** material con existencia que no ha salido en 6, 12 o 24 meses, del más valioso al menos. Sirve para preparar el inventario anual.
- **Kárdex:** entradas y salidas de un material con su saldo. Busca el material con una o varias palabras (por ejemplo *filtro aceite*), por clave, clave SISAD, código de barras, número de parte, marca o equivalencia; si solo hay un resultado se abre su kárdex directamente.
- **Entradas por periodo, Costo de salidas, Reportes:** exportables a CSV o Excel.
- **Historial de SISAD:** movimientos del sistema anterior (solo consulta).

## 7. Compras

- **Pendientes:** requisiciones por atender, con el botón **Cotizaciones** para comparar proveedores.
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

### De la requisición al pago
1. **Pendientes:** lista las requisiciones autorizadas que siguen abiertas. Una requisición que aún espera la autorización de su departamento, o que ya está cerrada, no deja hacer pedido.
2. **Generar pedido:** desde la requisición elige los materiales (solo aparecen los que no están en otro pedido vigente), el proveedor, precios, descuento, IVA y moneda.
3. **Autorización:** si lo hace quien tiene **control total de Compras**, el pedido nace **Autorizado**; si lo hace un auxiliar, queda **Por autorizar** y el administrador pulsa **Autorizar**. Al autorizar, los materiales de la requisición quedan como pedidos y la requisición avanza de estado.
4. **Imprimir** el pedido para enviarlo al proveedor.
5. **Recepción:** Almacén lo recibe (total o parcial); al completarse pasa a **Recibido**.
6. **Cancelar:** solo el administrador, con motivo, mientras esté por autorizar o autorizado. Los materiales quedan libres en la requisición.

### Cotizaciones comparativas
1. En **Pendientes**, pulsa **Cotizaciones** en la requisición.
2. Captura una cotización por proveedor: fecha, vigencia, moneda (con tipo de cambio si es en dólares), días de entrega, condiciones, el PDF o foto y el **precio unitario sin IVA** de cada material. Deja vacío lo que no cotizó. Si el proveedor ya tenía una, se reemplaza.
3. El cuadro muestra a cada proveedor en una columna, todo en pesos. En verde: el precio más bajo de cada material y el total más bajo entre quienes cotizaron **todo**. También se ven la última compra del material y la evaluación del proveedor. Las cotizaciones vencidas no compiten.
4. **Pedir todo** abre el pedido ya lleno con ese proveedor. **Solo lo más bajo** marca únicamente los materiales en que ganó, para repartir la compra entre varios. El pedido guarda de qué cotización salió, y esa cotización ya no se puede eliminar.

### Pagos a proveedores
- **Por pagar:** pedidos autorizados o recibidos con saldo, con búsqueda por proveedor o RFC. Los de SISAD se ven marcando la opción correspondiente.
- **Registrar pago:** *Pagos › Nuevo*. Elige proveedor, fecha, forma de pago (transferencia, cheque, efectivo o tarjeta), referencia y factura, y anota cuánto se abona a cada pedido. Un pago puede cubrir varios pedidos del mismo proveedor, pero no mezclar pesos y dólares, ni abonar más del saldo de un pedido.
- Cada pedido muestra si está **No pagado**, con **Pago parcial** o **Pagado**.
- **Cancelar un pago:** con motivo; los pedidos vuelven a quedar por pagar.

## 8. Recursos Humanos

Personal (expediente, foto, beneficiarios, altas y bajas), asistencia del reloj checador, turnos, kardex, capacitaciones (constancias DC-3), comedor y carga de documentos.

### Panel de Recursos Humanos
- **Últimos ingresos:** las 10 personas que entraron más recientemente (altas y reingresos), con fecha de ingreso, número, puesto y departamento. Siempre es al día de hoy: no cambia con el periodo. Pulsa el nombre para abrir el expediente, o **Ver altas y bajas** para el reporte completo. Si alguien ya causó baja, dice *(baja)*. También se puede incluir en el PDF del panel.

### Reclutamiento
Menú **Recursos Humanos › Reclutamiento**. Las pestañas llevan a todas las vistas. Recursos Humanos ve todas las unidades; el personal de las unidades solo ve y captura en las suyas, sin entrar a los expedientes de personal.

**Para que una unidad capture:** el administrador le da al usuario los permisos de *Reclutamiento* (consultar y capturar) en *Configuración › Usuarios*. Después, Recursos Humanos lo marca en su unidad en **Unidades**. Una unidad nueva se escribe igual que el centro de costos de Personal, para que cuadren sus altas y bajas.

- **Vacantes:** es la requisición de personal de la unidad: puesto, área, personas requeridas y fecha de solicitud. La **fecha de fin** se pone sola al contratar a todas las personas, y se quita si alguna deja de estar contratada. Una requisición cancelada no cuenta como pendiente.
- **Postulantes:** al elegir la vacante, la unidad, el área y el puesto se toman de ella. La edad se calcula sola. Solo son obligatorios nombre, apellido paterno, unidad, área y puesto. La lista muestra la fecha y el resultado de cada etapa: entrevista, prueba técnica, médicos, filtro 1 (liberación), filtro 2 (mina) e inducción.
- **Ficha del postulante:** ahí se guardan las etapas y los requisitos del expediente ya entregados. **Copiar datos para F1** copia sus datos con etiqueta; **Copiar como fila** los pega en Excel, uno por celda. Avisa si la CURP ya tiene expediente.
- **Médicos:** escribe el nombre del postulante o trabajador y se muestran sus datos. Tipos: ingreso, periódico, regreso y especialista. **Reprogramado** pide la nueva fecha y crea otra cita; la anterior queda en el historial. Si el postulante se rechaza o desiste, su cita pendiente se cancela sola. Aquí solo va la cita: los resultados médicos van en Clínica.
- **Contratado:** al cambiar el estado, la vacante descuenta a esa persona. Luego Recursos Humanos usa **Dar de alta en Personal**, que abre el alta con los datos ya llenos. Si es reingreso, **Ligar a su expediente** usa el anterior y después se reactiva.
- **Altas y bajas:** contratados que faltan de alta y los movimientos de cada unidad entre dos fechas. Las bajas se registran en *Personal*.
- **Reportes:** el **general** da lo solicitado, contratado y pendiente por unidad y puesto, con gráficas; el **detallado**, cada vacante con sus postulantes, etapas y médicos. Las fechas son las de solicitud de la vacante. **Descargar imagen** guarda una gráfica para presentaciones.
- **Perfiles de puesto** y **Tabuladores:** los perfiles guardan lo que pide la mina; el tabulador, el sueldo diario mínimo y máximo de un puesto en una unidad. Los tabuladores solo los ve quien tiene ese permiso.

### Pre-nómina
Menú **Recursos Humanos › Pre-nómina**. Cada unidad captura las incidencias semanales de su gente y las envía a Recursos Humanos. **No muestra sueldos ni importes.**

**Quién captura:** en *Pre-nómina › Quién captura y fecha límite*, Recursos Humanos elige la unidad y el usuario y pulsa *Designar*. El permiso se da solo y cada quien ve únicamente sus unidades. *Quitar* le retira la unidad y, si era la última, el permiso. Un auxiliar de RH necesita el permiso *Designar quién captura y la fecha límite*.

**Fecha límite y avisos:** en la misma pantalla se fija el día, la hora y desde cuándo avisar (1 a 3 días antes). Para cambiar una sola semana (por ejemplo, por un festivo), usa el campo al pie de esa semana. Mientras falte enviarla, el designado ve el aviso en todas sus pantallas; si tiene correo capturado, recibe uno al empezar el aviso y otro al vencer. Después de la fecha todavía puede enviarla: RH la verá como *Fuera de fecha*. No se avisa si la unidad no tiene gente de pago semanal o la nómina de esa semana ya se cerró.

1. Elige la semana, de jueves a miércoles, y pulsa *Capturar* en tu unidad.
2. Las faltas, permisos sin goce, incapacidades y vacaciones vienen del kardex; corrige lo que haga falta. Las horas de más del checador son solo referencia.
3. Captura horas dobles y triples, descansos o festivos trabajados y domingos trabajados. En *Observaciones* anota guardias, bonos por metro, viáticos y lo que RH deba saber.
4. *Guardar* conserva el avance. *Guardar y enviar a RH* la cierra: para corregirla, RH la regresa con *Devolver a la unidad*.

**En la nómina:** en el borrador semanal, *Pre-nóminas de las unidades* dice cuáles se enviaron. *Traer las enviadas* sustituye las incidencias de esas personas y recalcula; las observaciones aparecen bajo cada nombre. Los importes de guardias, bonos y viáticos los agrega RH en el recibo. Corregir la pre-nómina no cambia el kardex.

### Nóminas (confidencial)
Menú **Recursos Humanos › Nóminas**. Calcula sueldo, horas extra, primas, ISR, subsidio, IMSS, INFONAVIT y descuentos, y divide el pago entre banco y efectivo.

**Quién entra:** solo SuperAdmin y a quien se le den los permisos de *Nóminas* en *Configuración › Usuarios*, también dentro de Recursos Humanos. Hay permisos separados para consultar, calcular, cerrar y configurar.

**Antes de la primera nómina**
1. En **Personal**, revisa que cada trabajador tenga *Sueldo diario* (el completo, con la parte que se paga en efectivo), jornada, cuenta y fecha de ingreso. En *Trabajadores*, el filtro «Sin sueldo diario» muestra a quién le falta.
2. En **Trabajadores**, marca a varios y aplica su periodicidad y forma de pago: todo al banco, todo en efectivo, un neto pactado, un porcentaje en efectivo, o una cantidad fija al banco o en efectivo y el resto por el otro medio. En *Editar* están su INFONAVIT, pensión alimenticia y SBC registrado.
3. En **Conceptos y valores**, captura la prima de riesgo de trabajo y el impuesto sobre nómina (solo afectan el costo patronal estimado).
4. En **Bonos y descuentos fijos**, registra lo que se repite. Un préstamo lleva *Total*: al cubrirse deja de descontarse solo.

**Cada nómina**
1. *Nueva nómina*: elige periodicidad, inicio y fecha de pago. Se crea en **borrador** con las faltas (F), permisos sin goce (PSG), incapacidades (I) y vacaciones (V) del kardex.
2. Captura en la tabla las incidencias que falten y pulsa **Guardar incidencias**. Si el trabajador tiene turno, se muestran las horas de más según el checador; solo se pagan si las capturas.
3. Revisa «Por revisar»: sueldos faltantes, sin cuenta, SBC menor al que corresponde, descuentos que no alcanzaron.
4. Pulsa el nombre para ver el recibo, agregar un bono o descuento de esa vez, o quitar a la persona.
5. **Cerrar nómina** bloquea los importes. Puede reabrirse hasta que se marca como **pagada**.
6. Saca los *Recibos*, la *Lista de efectivo* (billetes necesarios y espacio para firma), los *TXT* para BBVA, los *Depósitos a Excel* y el *Detalle a Excel*.

**Comparar con Microsip:** en la nómina, *Comparar con Microsip* pide el *Listado de la nómina tabular* en Excel, como sale de Microsip y sin quitarle columnas. Si el libro trae varias semanas, usa la hoja con la fecha de esta nómina. Muestra, por trabajador:
- **Coincide:** ningún importe cambia más de $1.
- **Sueldo diario distinto:** el sueldo de Personal no es el de Microsip; por eso cambian los demás importes.
- **Mismo sueldo, otro importe:** abre el detalle para ver qué concepto cambia (horas extra, premios, ISR…).
- **Solo en uno de los dos:** dice si falta en Personal, está dado de baja o es de otra unidad.

Une a las personas por nombre, en cualquier orden; si el nombre es parecido, lo avisa para que confirmes. Microsip reparte los días de IMSS del mes entre sus semanas de pago (en un mes de 31 días con 5 semanas, 6.2 por semana) y el sistema cobra 7: la comparación lo ajusta, el recibo no cambia. La *Revisión de impuestos* dice en cuántas personas el sistema obtiene el mismo ISR e IMSS con los datos de Microsip. *Comparar y descargar a Excel* baja la lista completa. El archivo no se guarda. Requiere permiso de calcular.

**Pago por BBVA:** *TXT BBVA* lleva a quienes tienen cuenta de BBVA (10 dígitos) y *TXT otros bancos*, a quienes tienen CLABE de 18 de otro banco. Se suben en BBVA Empresas como dispersión de nómina con layout 108. Quien tenga la cuenta vacía o con otra cantidad de dígitos **no va en ningún archivo**: un aviso rojo dice quién es y cuánto suma. Corrige la cuenta en Personal y pulsa *Recalcular*. Antes de autorizar, compara el total del banco con el de la pantalla. Un TXT de una nómina sin cerrar se descarga con la palabra BORRADOR.

**Cómo calcula**
- Cada falta o permiso sin goce descuenta el día y la sexta parte del séptimo. La quincena paga 15 días y el mes 30.
- Horas dobles y triples se capturan por separado. El valor de la hora es el sueldo diario entre la jornada del expediente, como en el SISAD; se puede fijar otra en *Conceptos y valores*.
- El efectivo es solo una forma de pago: ISR, IMSS, aguinaldo y vacaciones se calculan sobre el sueldo completo.
- **Neto pactado:** en *Trabajadores*, elige «Neto pactado», captura el *Neto a pagar* por periodo y cuánto va *Al banco*; el *Efectivo* se completa solo. Es lo que recibe en un periodo sin incidencias, después de ISR e IMSS y antes de INFONAVIT, FONACOT, pensión y préstamos, que se restan del efectivo y, si no alcanza, del banco. Las horas extra y los bonos se suman; las faltas lo bajan en proporción.
- Si el sueldo diario no alcanza para ese neto, el recibo agrega un *Complemento a neto pactado*, que grava ISR y cotiza al IMSS como el resto del sueldo. Si el sueldo ya da más, se paga lo que da y aparece un aviso. Horas extra, vacaciones y aguinaldo se siguen calculando con el sueldo diario del expediente.
- Con pago mixto, el efectivo se entrega en pesos cerrados y los centavos van al banco.
- **Aguinaldo** es otro tipo de nómina: proporcional a los días del año y con su parte exenta.

**Valores del año:** en enero cambian el salario mínimo y el subsidio; el 1 de febrero, la UMA. Si falta capturarlos, la pantalla lo avisa.

**Lo que no hace:** no timbra el CFDI ni presenta el SUA; el recibo que imprime es interno. Tampoco calcula finiquitos, PTU ni el ajuste anual de ISR.

### Buscar personal
En **Personal**, los filtros **Mostrar** (activos, bajas o todos), **Centro de costos** y **Departamento** acortan la lista de *Buscar colaborador*, y se pueden combinar. Abajo dice cuántas personas quedan, y se abre el expediente de la primera. **Quitar filtros** regresa la lista completa. En el buscador también puedes escribir el centro de costos.

Si al colaborador le faltan datos, un aviso amarillo dice cuántos (**Falta capturar…**); púlsalo para ver la lista.

### Altas, bajas y reingresos
- **Alta:** *Personal › Nuevo*. Datos personales, laborales (departamento, puesto, centro de costos, turno, fecha de ingreso, contrato) y oficiales (IMSS, RFC, CURP). La foto se sube en el mismo formulario.
- **Baja:** en el expediente, **Dar de baja** con fecha (hoy si se deja vacía) y motivo. El trabajador deja de aparecer en listas, checador y kardex; si era conductor, su registro de conductor también se desactiva.
- **Reingreso:** **Reactivar** con la fecha de reingreso.
- Cada alta, baja y reingreso queda en el historial y en el reporte **Altas y bajas**.
- **Beneficiarios** y **Nombramientos** (fecha, área, puesto y objetivo del puesto) se capturan en el expediente; cada nombramiento imprime su **carta**.

### Asistencia y turnos
- **Turnos:** cada turno tiene horario de entrada y salida, **tolerancia** en minutos y días de descanso. Abajo se asigna el turno a las personas, una por una o a todo un departamento. Sin turno, Asistencia solo muestra la primera y última checada.
- **Asistencia del día:** cada colaborador con su entrada, salida y estado: *Asistencia*, *Retardo* (llegó después del inicio más la tolerancia), *Sin salida*, *Falta* (no checó en día laboral), *Justificada* (el kardex trae vacaciones, incapacidad o permiso), *Descanso*, *Checó (sin turno)* o *Sin checada*. Se filtra por departamento y estado.
- **Pasar al cardex:** registra **A** a quien checó y **F** a quien faltó ese día, sin tocar los días que ya tienen clave en el kardex.
- **Asistencia por periodo:** días trabajados, retardos, faltas y horas de cada colaborador entre dos fechas; al elegir a una persona se ve su detalle por día. Se exporta a CSV.

### Vacaciones
Los días de vacaciones se suman solos al cumplir cada año de antigüedad, según la **tabla de vacaciones** (*Configuración › Tabla de vacaciones*). Al capturar **V** en el kardex se descuenta un día pendiente; si se cambia la clave, el día regresa. No deja capturar vacaciones si no hay días disponibles.

### Kardex de asistencias
Claves: **A** asistencia, **V** vacaciones, **F** falta, **I** incapacidad, **PSG** permiso sin goce, **PCG** permiso con goce, **G** guardia, **D** descanso, **S** sin asignar. En *Captura de clave* elige fecha inicial y final (un rango registra varios días) y la clave. La vista puede ser por semana, mes o año, con el resumen de cada clave.

En **Personal** de la consulta escribe parte del nombre o el número de empleado (varias palabras en cualquier orden, con o sin acentos) y elige de la lista; el kardex se abre al elegirlo. La lista solo muestra personal **activo**; el de baja se consulta desde su expediente o enlace y aparece marcado *(baja)*.

### Capacitaciones
- **Nueva capacitación:** nombre del curso, norma, tema, horas, modalidad (presencial, en línea o mixta), objetivo, área temática, fechas de inicio y fin, e instructor (interno o externo, con su registro STPS si aplica).
- En la ficha del curso se agregan los **asistentes** (varios a la vez) y se imprimen las **constancias DC-3** de todos o de cada uno.
- La lista se filtra por año y se busca por curso, norma, tema o instructor.

### Comedor
La pantalla de registro (**https://clfmarca.com/comedor**) anota a cada persona que come con su nombre y la hora. En *Recursos Humanos › Comedor* se consultan los registros, con el total del día.

### Cargar documentos (kardex)
*Recursos Humanos › Cargar documentos* importa claves de kardex desde un archivo CSV con columnas **clave, fecha, nombre**. La pantalla muestra las claves permitidas y una plantilla para descargar.

### Documentos del expediente
En **Personal**, al elegir un colaborador aparece la tarjeta **Documentos del expediente** con la lista de la hoja de ingreso (solicitud, INE, IMSS, acta de nacimiento, cuenta BBVA, RFC, CURP, estudios, domicilio, semanas cotizadas, cartas de recomendación, no antecedentes, licencia, Infonavit/Fonacot, DC-3, carta de liberación, vacunas COVID y otros). La lista aparece cerrada: pulsa el título para abrirla o cerrarla.
- El círculo verde indica que ya se entregó. Si un documento no le corresponde al colaborador (por ejemplo licencia o Infonavit), pulsa **No aplica**; se marca N/A y cuenta como completo. **Quitar N/A** lo regresa a pendiente.
- El contador del título dice cuántos van de 17 (entregados más N/A; no cuenta "Otros").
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

### Permisos de trabajo
Para trabajos de riesgo: alturas, corte y soldadura, espacio confinado, eléctrico, maniobras u otro.
1. **Seguridad › Permisos de trabajo › Nuevo permiso.** Elige uno o varios tipos: aparece la lista de verificación de cada uno.
2. Anota el trabajo y sus riesgos, lugar, horario, supervisor, contratista (si es externo) y el personal. Contesta cada punto: **Sí**, **No** o **No aplica**. Se puede guardar incompleto como borrador.
3. **Autorizar:** quien tenga el permiso *Autorizar permisos de trabajo* revisa en el lugar y firma en pantalla. No se puede si falta un punto, si alguno está en «No» o si ya pasó el horario. Algunos trabajos piden al menos dos personas.
4. **Imprimir** para que lo firme el personal. La hoja de un permiso sin autorizar, vencido, cerrado o cancelado dice **NO VÁLIDO PARA TRABAJAR**.
5. **Cerrar** al terminar, confirmando que el área quedó segura; se puede agregar foto. Los que pasan de su horario aparecen como **Vencido sin cerrar**.

Un permiso autorizado no se modifica: si cambian las condiciones, usa **Suspender el trabajo** (con motivo) y elabora otro.

### Accidentes e incidentes
1. **Seguridad › Accidentes e incidentes**, nuevo informe. Elige el tipo: *Accidente* o *Incidente*.
2. **Qué pasó:** fecha y hora, y **descripción** (obligatorias); turno, área, lugar exacto y equipo involucrado.
3. **Persona involucrada:** nombre, puesto, actividad que realizaba y lesión.
4. **Análisis:** causas, quién informó y observaciones.
5. **Acciones preventivas y correctivas:** cada una con responsable y fecha compromiso; usa **Agregar acción** para sumar más.
6. Al guardar recibe su folio. Las acciones aparecen en **Pendientes** hasta que se marcan como **Cumplida**.

La lista se filtra por tipo y se busca por folio, persona, área o descripción.

## 10. Laboratorio, Producción, Desarrollo

### Laboratorio
1. **Nueva muestra:** obra o ubicación, fecha de colado, mezcla, tipo de obra, **f'c de proyecto** (kg/cm²), diámetro de la muestra, revenimiento y observaciones. Recibe un folio.
2. **Rupturas:** en la ficha de la muestra se captura cada ruptura con su edad en días, fecha y **carga de ruptura** (kg). El sistema calcula la resistencia (kg/cm²) y el **% de f'c**.
3. Las edades de prueba son **3, 7, 14 y 28 días**. Arriba de la lista, el cuadro **Rupturas por hacer** muestra qué muestras tienen ruptura pendiente, con la fecha en que toca y la edad.

### Producción
- **Producción diaria:** por fecha, los metros cúbicos de cada destino (y otro destino si hace falta). La tabla del periodo suma por destino.
- **Presupuestos:** por destino y periodo (del, al, volumen); la pantalla compara lo producido contra lo presupuestado.
- **Colados:** concreto vendido a clientes: fecha, cliente, domicilio de la obra, concreto, tipo, si lleva factura, volumen, remisiones e importe. **Pagado** registra la cobranza; el filtro *Pendiente de cobro* muestra lo que falta cobrar.

### Desarrollo
- **Avance de obra:** un registro por obra y turno: fecha, turno, cliente, área o unidad, bloque, obra o frente, **avance en metros**, machote, disparos, longitud de barreno, barrenos dados, anclas, productos usados y observaciones. La lista suma metros y disparos por obra en el periodo.
- **Estimaciones de topografía:** histórico de SISAD de 2012 a 2014, solo consulta.

## 11. Clínica (confidencial)

Historiales clínicos, exámenes periódicos, empresas externas, médico designado y reportes. Los datos médicos se guardan cifrados y **cada consulta queda registrada**.

- **Consultas:** atención diaria. Elige al empleado (o escribe el nombre si es externo), tipo de consulta, signos vitales, **alergias**, motivo, diagnóstico, tratamiento y resultado (regresa a trabajar, con restricciones, reposo o traslado). La ficha muestra las consultas e historiales anteriores de la persona, y **Dar seguimiento** abre otra con sus datos y alergias.
  - **Medicamentos entregados:** se capturan en la misma consulta y se descuentan de la existencia. Si no alcanza, avisa y no guarda. Al editar la consulta no cambian; se corrigen con un ajuste.
- **Medicamentos:** existencia por lote y caducidad, con avisos de lo que está en el mínimo, por caducar en 60 días o caducado. Al surtir sale primero lo que caduca antes; lo caducado no se surte.
  - **Alta, entradas y ajustes:** piden el permiso *Dar de alta medicamentos, sus entradas y ajustes*. Para dar de baja un lote caducado, ajústalo a 0 con el motivo.
- **Nuevo historial:** tipo de examen (**Ingreso**, **Periódico** o **Empresa externa**). Para personal propio se elige al trabajador y se llenan solos su nombre, número y puesto. El formulario sigue el formato de historial: ficha de identificación, antecedentes, no patológicos, somatometría y signos vitales, exploración, laboratorio y gabinete, prueba de esfuerzo, diagnóstico y dictamen, resultado e historial laboral. Ahí se anota la fecha del **próximo examen periódico**.
- **Imprimir** el historial; la hoja lleva el nombre y la cédula del médico.
- **Periódicos:** exámenes programados del personal activo, agrupados por unidad, con el último y el próximo. El panel cuenta los vencidos y los que tocan en 30 días.
- **Empresas externas:** catálogo de empresas a las que se da servicio; aparecen como sugerencia en el campo Empresa.
- **Médico designado:** quien firma los exámenes del año. Al cambiarlo, los exámenes del año en curso pasan a su nombre.
- **Reportes:** *Exámenes médicos por empresa*, *Actividad diaria* y *Resultados de exámenes periódicos*, entre dos fechas, para imprimir.

## 12. Sistemas y Configuración

El menú tiene dos grupos:
- **Sistemas** (departamento de Sistemas y superadministrador): panel, servicios, detectores, resguardo de equipos de cómputo (con firma digital por correo), consumibles de impresión, Tailscale y Starlink.
- **Configuración** (solo superadministrador): usuarios y permisos, invitaciones y solicitudes de registro, notificaciones, chat interno, asistente de ayuda, centros de costos, tabla de vacaciones, cargas masivas, bitácora del sistema y eliminación de registros.

**Usuarios y permisos.** En la lista de usuarios marca la casilla de cada persona (o la de arriba para toda la página; *Por página* deja ver 50 o 100) y aparece una barra con lo que puedes hacer con todos los seleccionados:
- *Aplicar los mismos permisos…* abre una ventana con los accesos y acciones por módulo. Lo que marques **reemplaza** sus permisos; si activas *Conservar los permisos que ya tienen*, solo se **agregan**.
- *Marcar todos los permisos de un departamento*: al asignar permisos (a una persona o a varias), marca un departamento para darle todas las acciones de sus módulos, o la casilla *Todos* de un solo módulo. Después puedes quitar las que no correspondan; por ejemplo, Recursos Humanos incluye ver y editar el sueldo diario. No se guarda nada hasta pulsar el botón de guardar.
- *Activar* o *Desactivar* las cuentas (tu propia cuenta nunca se modifica).
- *Eliminar*: solo se borran las cuentas que no han capturado nada. Las que tienen registros (movimientos, requisiciones, pedidos, mensajes…) se conservan para no perder quién hizo cada cosa; el aviso dice cuáles son y cuántos registros tienen, y lo indicado es desactivarlas.

**Notificaciones.** En *Configuración › Notificaciones* se escriben los correos que reciben un aviso en cuanto se registra un hallazgo, sale material sin pase o se envía un traspaso. Los traspasos tienen una lista por almacén: el aviso llega solo a los correos del almacén de destino. Pueden ser varios por aviso, uno por renglón (también se aceptan separados con coma), y les llega a todos; vacío, ese aviso queda apagado (así arrancan todos). **Agregar del directorio** sugiere los contactos de la empresa: escribe un nombre o correo, elige y se agrega a la lista; después pulsa **Guardar**. **Enviar prueba** confirma que el correo llega.
- *Golpes y hallazgos en vehículos:* cuando Vigilancia marca algo mal en la revisión al registrar una salida, un regreso con algo que la unidad no tenía al salir, o la llegada de una unidad de otro centro de costos. El correo trae unidad, conductor, qué se encontró, notas, quién registró y enlaces a las fotos.
- *Material sin pase de salida:* cuando Vigilancia marca esa casilla al registrar una salida. El correo trae unidad, material, conductor, destino, quién autorizó y quién registró. Corregirlo después en **Editar** (SuperAdmin) no envía otro aviso.
- *Hallazgos de Seguridad:* un correo por recorrido con las anomalías nuevas.
- Los enlaces piden iniciar sesión. Si el correo falla, el registro se guarda de todos modos.

Además: **chat interno** (encender o apagar para todos y elegir quién lo usa; arranca apagado) y **asistente de ayuda** (encender o apagar la IA del botón ? y ver las preguntas recibidas; arranca apagado).

### Servicios y detectores (menú Sistemas)
- **Panel:** reúne lo que llevaba el Excel *Dashboard Sistemas*: casos por estado, por categoría y por centro de costo, soporte remoto o presencial, fallas de detectores y reincidencias. Se filtra por periodo, centro de costo, estado, tipo y modalidad, y se guarda en PDF. A los detectores solo les aplican el periodo y el centro de costo.
- **Servicios:** un caso por fila, con folio REG. Un servicio *Resuelto* necesita fecha de cierre. Si no indicas la modalidad, instalaciones queda *Presencial*, soporte *Por confirmar* y lo demás *No aplica*.
- **Tickets de usuarios:** lo que se envía desde *Inicio › Soporte de Sistemas* llega a *Servicios y tickets* como un servicio más, así que cuenta en el panel. Los que tienen novedades salen primero y el menú muestra cuántos son; *Solo tickets de usuarios* filtra la lista. Al abrirlo con *Editar* se ve lo que escribió la persona y su archivo, y se quita la novedad. **El solicitante ve el estado y los avances**, pero no *Reparación o acción* ni *Evidencia o bloqueo*: usa esos campos para notas internas.
- **Detectores:** una fila por falla. Es **reincidencia** cuando la misma serie repite el mismo tipo de falla después de un registro *Reparado* (y, si ese registro tiene fecha de cierre, después del cierre). El *% de reparación* es reparados entre reparados más no reparables.
- **Avances:** en un reporte abierto (servicio o falla de detector), *Avance* abre su historia y permite anotar qué se hizo, la fecha y en qué estado queda. La lista muestra el último avance.
- **Completar:** desde la lista marca el servicio *Resuelto*, o la falla *Reparado*, con fecha de hoy. Para otra fecha o para dejar una nota, usa *Avance* y luego *Marcar resuelto* o *Marcar reparado*. Un detector *No reparable* se cierra en *Editar*, y ahí mismo se reabre un reporte cerrado.
- **Carga del Excel:** mientras Sistemas no haya capturado servicios ni detectores (los tickets de usuarios no cuentan), *Servicios y tickets* muestra la opción para subir el archivo .xlsx. Se hace una sola vez, conserva los folios y crea el proyecto *Documentación de procesos*. Los folios vacíos no se cargan; si a un servicio le falta la fecha, avisa cuáles son y no carga nada.

### Proyectos (menú Proyectos)
Lleva los proyectos que necesites; la documentación de procesos es uno de ellos.
1. **Nuevo proyecto:** nombre, responsable, estado (*En curso*, *En pausa* o *Terminado*), fecha compromiso y qué se cuenta (procesos, equipos, tareas).
2. Ábrelo y agrega sus **conceptos** (departamentos, etapas…) con lo hecho y el total. El avance es lo hecho entre el total de todos los conceptos.
3. Un proyecto sin terminar con la fecha compromiso pasada se marca *Vencido*.

**Proyecto desde el formato de autorización**
1. Llena el *Formato de autorización* en Word (.docx). *Nombre*, *Concepto* y *Justificación* son obligatorios, y no cambies los títulos de los campos.
2. En *Nuevo proyecto desde el formato de autorización* sube el archivo (hasta 512 KB) y escribe el correo de quien autoriza. En **Justificación** puedes anexar el documento completo con el problema, costos, alternativas y plan (Word o PDF, hasta 1.5 MB). El concepto será el nombre del proyecto. Si el folio va sin llenar (*SIS-AUT-____*), el sistema le pone número.
3. El proyecto queda *Por autorizar* y a esa persona le llega un correo con el resumen, el Word y la justificación adjuntos y un enlace para firmar. No necesita cuenta. **Quien tenga el enlace puede firmar**: revisa bien el correo antes de enviar.
4. Elige *Autorizado*, *Autorizado con cambios* o *No autorizado*, escribe sus observaciones (obligatorias en los dos últimos), su nombre y firma.
5. Si autoriza, el proyecto pasa a *En curso*; si no, a *No autorizado*. El resultado llega con el formato firmado al *Correo* del solicitante que viene en el formato, y queda en la pantalla del proyecto.
6. Mientras no se firme, *Reenviar* corrige el correo, agrega o cambia la justificación, o repite el envío, y el enlace anterior deja de servir. En un proyecto *No autorizado* puedes *Cargar formato corregido*; se conserva el historial.

Lo usa el departamento de Sistemas; a otras personas se les da permiso de *ver* o *capturar* en su usuario. Gerencia lo consulta.

### Resguardo de equipos (menú Sistemas)
1. Registra el resguardo con el correo del responsable. Elige al **Trabajador (de Personal)** para llenar nombre, puesto, departamento y número de empleado; así el resguardo aparece en su expediente. Para encontrarlo escribe parte de su nombre o su número (varias palabras en cualquier orden, con o sin acentos). Si no está en Personal, deja vacío ese cuadro y captura los datos a mano.
2. El sistema le envía un enlace para firmar desde el celular. El cuadro del correo sugiere los del **Directorio** al escribir un nombre o correo; también puedes capturar otro.
3. Al firmar, queda guardado el formato firmado y Sistemas recibe un aviso por correo.
4. **Reenviar a firma:** pulsa el sobre en el renglón del resguardo, revisa el correo y envíalo. También sirve si lo registraste sin correo. Si cambias el correo, el enlace anterior deja de servir.
5. **Firma en papel:** abre el resguardo digital, imprímelo y, ya firmado, súbelo con la flecha hacia arriba (PDF, JPG o PNG de hasta 10 MB). Queda como «Escaneado», también en el expediente del trabajador, y se puede reemplazar.

Los dos botones desaparecen cuando el resguardo ya se firmó en línea o está cancelado.

### Consumibles, Tailscale y Starlink (menú Sistemas)
- **Consumibles:** existencia de tóner, cartuchos y cintas. En **Registrar entrada o entrega** elige el consumible, el movimiento, la cantidad y la fecha; la entrega pide el departamento. No deja entregar más de lo que hay.
- **Tailscale:** equipos de la red privada, solo consulta: en línea o fuera de línea, claves por vencer en 30 días y actualizaciones pendientes. Se filtra por estado y se busca por nombre, dirección o etiqueta.
- **Starlink:** estado de la antena de cada sitio, con latencia, pérdida, obstrucción y tiempo conectada en 24 horas. Un programa en una PC del sitio reporta cada 5 minutos. Sin reportes en 15 minutos, el enlace está caído o esa PC está apagada.
  - **Registrar y generar clave** da de alta una antena; la clave se muestra una sola vez y se copia al programa del sitio. **Nueva clave** anula la anterior.

### Invitar usuarios por correo (Configuración)
1. En *Configuración › Invitaciones y solicitudes*, escribe o pega los correos (uno por renglón) o búscalos en el directorio, y pulsa **Enviar invitaciones**. Cada persona recibe su propio enlace.
2. Se envían de 20 en 20. Si la lista es más larga, pulsa **Enviar las pendientes** hasta terminar.
3. Cuando alguien se registra, a todos los superadministradores les aparece un aviso en cualquier pantalla y un número en el menú. Pulsa **Revisar**.
4. Confirma el departamento y los centros de costos, elige el tipo de usuario, marca sus permisos y pulsa **Aceptar y crear usuario**; o pulsa **Denegar**, con un motivo opcional. La persona recibe la respuesta por correo.

- **Reenviar** manda un enlace nuevo, válido otros 15 días, y anula el anterior. **Cancelar** anula la invitación.
- Un correo que ya tiene invitación, solicitud o cuenta por este medio se omite. A quien se le denegó se le puede invitar otra vez.
- El sistema no sabe el correo de las cuentas creadas con *Nuevo usuario*: no invites a quien ya tiene cuenta, o quedará con dos.

### Dar de alta un usuario (Configuración)
1. *Configuración › Usuarios › Nuevo usuario*: nombre, usuario, contraseña temporal, rol, departamento y sus **centros de costos** (los almacenes a los que entra).
2. Elige el rol: *Administrador de módulo* controla el módulo de su departamento; *Auxiliar* solo hace las acciones que le marques.
3. En **Acciones por módulo** marca lo que puede hacer. *Acceso especial completo* da todo un módulo adicional.
4. Entrega la contraseña temporal en persona.

- Si alguien deja la empresa, **desactiva** su cuenta; no la borres.
- **Ver el sistema como otro usuario:** toca tu nombre, arriba a la derecha, elige a la persona en *Ver el sistema como* y pulsa **Cambiar vista**. Sirve para revisar qué le aparece. Es solo de lectura. **Volver a mi usuario** regresa a la tuya.

### Otras opciones de Configuración
- **Centros de costos:** clave, nombre y si está activo. Al crear uno se agrega su primera ubicación de almacén, *General*.
- **Tabla de vacaciones:** días que se dan según los años de antigüedad. Todos los rangos deben tener días. Los cambios aplican a los aniversarios que falten por cumplirse; no recalculan los anteriores.
- **Cargas masivas:** descarga la plantilla, llénala y súbela en CSV (máximo 5 MB). Al terminar dice qué renglones se omitieron y por qué.
  - *Personal*: actualiza por número de empleado. También acepta el .xls de personal que genera SISAD.
  - *Bajas de personal*: solo da de baja a quienes vienen en el archivo.
  - *Vehículos*: actualiza por clave, placa o número de serie.
  - *Refacciones*: actualiza por nombre.
- **Bitácora del sistema:** quién dio de alta, cambió o borró cada registro, los inicios de sesión y los accesos rechazados. Se filtra por usuario, acción, tipo de registro y fechas; **Ver detalle** muestra el antes y el después.
- **Eliminar registros:** último recurso para quitar un registro equivocado. Elige la tabla, busca el registro y confirma. **No se puede recuperar.** Si otros registros dependen de él, el sistema no lo deja borrar. Siempre que se pueda, cancela o desactiva.
## 13. Compromisos y minutas

Da seguimiento a los compromisos de la reunión diaria, los del Excel *Concentrado de compromisos*.

| Quién | Qué ve y qué hace |
|---|---|
| **Administrador de área** | Los compromisos de su área: anota avances, cambia el semáforo, pone fecha límite y asigna a una persona. |
| **Persona asignada** | Solo los que le asignaron: anota avances y cambia el semáforo. |
| **Gerencia** | Todas las áreas y las minutas. El administrador además captura y carga el Excel. |
| **Otras personas** | Lo que les dé el permiso *Compromisos y minutas*: consultar todas las áreas, registrar avances en cualquiera o cargar el concentrado. |

Los del Excel llegan así a cada área: *Operación* a Producción y Desarrollo; *Premezclado* a Producción; *Calidad* a Calidad y Laboratorio; *Mantenimiento* también a Lampistería y Pailería; *Salud Ocupacional* a Clínica; *Seguridad* a Seguridad Industrial; *Gerencia Administrativa* y *Dirección General* a Gerencia.

### Dar seguimiento
- **Semáforo:** rojo es atraso o urgencia, amarillo en proceso y verde completado. La lista abre con los que no están en verde.
- **Avance:** abre el compromiso, escribe qué se hizo y pulsa *Guardar*. Cada cambio de semáforo, fecha o asignado queda en la historia con tu nombre.
- **Fecha límite:** en el Excel la fecha es un texto libre (por ejemplo, «al llegar la refacción»). Para que el sistema marque **Vencido** hay que ponerle una fecha; el recuadro *Sin fecha límite* muestra los que faltan.
- **Completar:** en la lista lo pasa a verde con fecha de hoy. Para reabrirlo, cambia el semáforo dentro del compromiso.
- **Panel:** abiertos por área y por unidad, nuevos y cerrados por periodo, y PDF.

### Cargar la minuta del día
1. En *Cargar concentrado*, **descarga el Excel**: trae el semáforo y los avances capturados en el sistema.
2. Úsalo como última minuta en ChatGPT junto con la transcripción. Pídele que conserve las marcas como *(S123)*: con ellas el sistema reconoce los avances que ya están en el Excel y no los repite.
3. Sube el Excel nuevo y pulsa **Revisar cambios**. Verás los nuevos, los actualizados, los que se cierran y los que cambiaron en los dos lados. Todavía no se guarda nada.
4. Pulsa **Cargar**.

- El Excel manda en los textos. El semáforo que un área cambió en el sistema se conserva, aunque el Excel diga otra cosa.
- Un compromiso que no venga en el Excel no se borra.
- No se acepta un Excel anterior al último cargado, con folios repetidos o con un semáforo distinto de Rojo, Amarillo o Verde: avisa y no carga nada.
- Los compromisos nuevos solo entran con el Excel, para que los folios no se repitan.

---

## Glosario

| Término | Significado |
|---|---|
| **Backlog** | Lista de piezas o trabajos pendientes de un equipo. |
| **Centro de costos** | Unidad, obra o almacén al que se cargan los gastos. |
| **DC-3** | Constancia oficial de capacitación del trabajador. |
| **EPP** | Equipo de protección personal: casco, botas, guantes, lentes… |
| **Existencia** | Lo que hay de un material según el sistema. |
| **f'c** | Resistencia de proyecto del concreto, en kg/cm². |
| **Folio** | Número que el sistema da a cada documento para encontrarlo. |
| **Gama** | Rutina de servicio preventivo de una familia de equipos. |
| **Horómetro / odómetro** | Medidor de horas de trabajo / de kilómetros. |
| **Kárdex** | En Almacén, entradas y salidas de un material. En Recursos Humanos, la clave diaria de asistencia de cada persona. |
| **PEPS** | Primeras entradas, primeras salidas: cada salida toma el costo del material más antiguo. |
| **Requisición / pedido** | La solicitud interna de material / la compra que se le hace al proveedor. |
| **Resguardo** | Documento con el que una persona se hace responsable de un equipo. |
| **SBC** | Salario base de cotización: el que se registra ante el IMSS. |
| **SISAD** | El sistema anterior. |
| **Vale de salida** | Documento con el que Almacén entrega material. |

---
## Preguntas frecuentes

**No veo un módulo.** Te falta el permiso; pídelo al administrador de tu área o a Sistemas.

**Capturé algo mal.** Muchos registros se corrigen con *Editar*. Un vale de salida se corrige con una devolución; un pedido o un pago se cancela con motivo. Si no hay opción, pídelo al administrador del área; un SuperAdmin puede eliminarlo como último recurso.

**No me deja sacar material.** La existencia del sistema en ese almacén no alcanza. Revisa que estés en el almacén correcto y que la entrada, la recepción o el traspaso ya estén registrados.

**No encuentro mi requisición en Compras.** Si dice *Por autorizar*, falta que el administrador de tu departamento la autorice.

**Un equipo no aparece en Preventivo.** Su familia no coincide con la de ninguna gama, o está dado de baja. Revísala en la ficha del vehículo.

**No llegó un correo del sistema.** Revisa la carpeta de correo no deseado. Si no está, pide a Sistemas que verifique los destinatarios en *Notificaciones* o que lo reenvíe.

**Tengo una duda de una pantalla.** Pulsa el botón **?** de la esquina inferior derecha. Si no lo resuelve, levanta un ticket en *Inicio › Soporte de Sistemas*.

**Me sacó del sistema.** Alguien entró con tu usuario desde otro equipo, o la sesión expiró.

**Al guardar marcó un error y perdí las fotos.** El navegador no conserva las fotos elegidas cuando hay un error; vuelve a elegirlas.

**Soporte:** Sistemas · sistemas@clfmarca.com
