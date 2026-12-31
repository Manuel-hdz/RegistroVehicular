<?php

/*
 * Guía rápida del botón "?" (partials/help). La clave son nombres de ruta separados por "|" (acepta *);
 * gana la primera que coincide, así que las rutas específicas van antes que las generales.
 * Al cambiar una pantalla, actualiza su guía aquí junto con los manuales.
 */
return [
    'general' => [
        'titulo' => 'Ayuda',
        'que' => 'Cada área del menú lateral agrupa sus pantallas; solo ves las que tu permiso permite.',
        'pasos' => [
            'Usa el menú lateral o el buscador de arriba del menú (Ctrl K) para encontrar una opción.',
            'Arriba de cada pantalla se ve dónde estás.',
            'Si te falta una opción, pide el permiso al administrador de tu área.',
        ],
    ],

    'pantallas' => [
        // Inicio
        'panels.sistemas' => [
            'titulo' => 'Panel de Sistemas',
            'que' => 'Servicios atendidos y fallas de detectores.',
            'pasos' => [
                'Elige el periodo y, si quieres, centro de costo, estado, tipo o modalidad; pulsa Ver.',
                'El periodo y el centro de costo aplican también a los detectores; los demás filtros, solo a los servicios.',
                'Para el PDF: Generar PDF, desmarca lo que no quieras, Imprimir o guardar PDF y elige Guardar como PDF como impresora.',
            ],
        ],
        'panels.compromisos' => [
            'titulo' => 'Panel de Compromisos',
            'que' => 'Semáforo de los compromisos de la reunión diaria por área y unidad.',
            'pasos' => [
                'Elige el periodo, el área o la unidad y pulsa Ver. El periodo solo aplica a los nuevos y cerrados.',
                'Un compromiso de varias unidades se cuenta en cada una.',
                'Cada recuadro abre la lista con el detalle.',
                'Para el PDF: Generar PDF, desmarca lo que no quieras, Imprimir o guardar PDF y elige Guardar como PDF como impresora.',
            ],
        ],
        'panels.rrhh' => [
            'titulo' => 'Panel de Recursos Humanos',
            'que' => 'Plantilla, asistencia, capacitación, últimos ingresos y gráficas de altas y bajas.',
            'pasos' => [
                'Los botones de arriba abren lo que más se usa en el área.',
                'Elige el periodo; los pendientes y los últimos ingresos siempre son al día de hoy.',
                'Cada recuadro abre la pantalla con el detalle; la franja naranja marca lo que requiere atención.',
                'En Últimos ingresos están las 10 personas que entraron más recientemente, con sus reingresos; pulsa el nombre para abrir su expediente.',
                'Para el PDF: Generar PDF, desmarca lo que no quieras, Imprimir o guardar PDF y elige Guardar como PDF como impresora.',
            ],
        ],
        'home|panels.*' => [
            'titulo' => 'Panel del módulo',
            'que' => 'Resumen del área: accesos directos, indicadores del periodo, pendientes de hoy y gráficas.',
            'pasos' => [
                'Los botones de arriba abren lo que más se usa en el área.',
                'En Periodo elige Esta semana, Semana pasada, Este mes, Mes pasado u Otras fechas (hasta un año).',
                'Cada recuadro abre la pantalla con el detalle; la franja naranja marca lo que requiere atención.',
                'Las gráficas comparan 8 semanas si el periodo es de hasta dos semanas, y 6 meses si es más largo.',
                'Para el PDF: Generar PDF, desmarca lo que no quieras, Imprimir o guardar PDF y elige Guardar como PDF como impresora.',
            ],
        ],
        'management.index' => [
            'titulo' => 'Panel de Gerencia',
            'que' => 'Indicadores del mes de todas las áreas y pendientes al día de hoy.',
            'pasos' => ['Cambia el mes para comparar.', 'Cada indicador abre el detalle del área.'],
        ],
        'requisitions.create' => [
            'titulo' => 'Nueva requisición',
            'que' => 'Pide materiales o refacciones a Compras.',
            'pasos' => [
                'Llena solicitante, prioridad, centro de costos y la justificación.',
                'Busca la pieza en el catálogo por nombre, número de parte, marca o modelo y pulsa «Usar en la requisición».',
                'Si no está en el catálogo, escríbela a mano; los botones de internet ayudan a identificarla.',
                'Agrega un registro por material y pulsa «Guardar solicitud».',
            ],
            'tip' => 'Si tu departamento requiere autorización, la requisición llega a Compras cuando la autoriza tu administrador.',
        ],
        'requisitions.index' => [
            'titulo' => 'Requisiciones',
            'que' => 'Tus requisiciones y su estado: por autorizar, enviada a compras, cotizando, en proceso, en tránsito, pedido y entregada.',
            'pasos' => ['Filtra por estado o busca por folio, solicitante o material.', 'Abre una para ver el estado de cada material.'],
        ],
        'requisitions.pending' => [
            'titulo' => 'Requisiciones pendientes (Compras)',
            'que' => 'Requisiciones autorizadas que Compras debe atender.',
            'pasos' => [
                'Revisa los materiales y cambia el estado conforme avanza.',
                '«Cotizaciones» compara los precios de varios proveedores.',
                'Genera el pedido desde la requisición; solo salen los materiales que no están en otro pedido.',
            ],
        ],
        'tickets.*' => [
            'titulo' => 'Soporte de Sistemas',
            'que' => 'Reporta una falla o pide algo a Sistemas y sigue su atención.',
            'pasos' => [
                'En «Nuevo ticket» elige qué necesitas y tu unidad, y escribe qué pasa.',
                'Agrega una foto del mensaje o de la falla si puedes; ayuda a resolver más rápido.',
                'Marca «Es urgente» solo si no puedes trabajar.',
                'Un número en el menú «Soporte de Sistemas» avisa que hay respuesta; abre el folio para leerla o comentar.',
                'Si quedó resuelto pero sigue fallando, abre el ticket, escribe qué pasa y pulsa «Reabrir ticket».',
            ],
            'tip' => 'No escribas contraseñas en el ticket.',
        ],
        'directory.index' => [
            'titulo' => 'Directorio',
            'que' => 'Correos y teléfonos de las cuentas activas de la empresa.',
            'pasos' => ['Escribe un nombre o área en el buscador.', 'El icono de copiar, junto al correo, lo deja en el portapapeles; la palomita confirma que se copió.'],
        ],
        'tutorials.index' => [
            'titulo' => 'Tutoriales',
            'que' => 'Videos de un minuto que enseñan los pasos de cada pantalla. Solo aparecen los de tus permisos.',
            'pasos' => ['Busca por nombre o baja hasta tu área.', 'Pulsa el video para verlo. Tiene voz y subtítulos, así que también se entiende sin sonido.', 'En las pantallas que tienen video, este botón «?» lo ofrece directo.'],
            'tip' => 'Las personas y los importes de los videos son inventados.',
        ],
        'team.index' => [
            'titulo' => 'Mi equipo',
            'que' => 'El administrador de área asigna qué acciones puede hacer cada auxiliar.',
            'pasos' => ['Marca o desmarca las acciones de cada persona, o «Todos» para marcarlas juntas, y guarda.'],
            'tip' => 'Las cuentas nuevas las da de alta el superadministrador en Configuración › Usuarios.',
        ],
        'chat.*' => [
            'titulo' => 'Chat',
            'que' => 'Mensajes con otros usuarios del sistema, directos o en grupo.',
            'pasos' => [
                '«Nueva conversación» abre la plática con una persona; «Nuevo grupo» junta a varias.',
                'Enter envía; Mayús + Enter hace salto de línea. El clip adjunta foto o PDF (10 MB).',
                'Los mensajes nuevos llegan solos; no se pueden borrar.',
            ],
        ],
        'password.change' => [
            'titulo' => 'Cambiar contraseña',
            'que' => 'Cambia tu contraseña de acceso.',
            'pasos' => ['Escribe la actual y la nueva dos veces.', 'No la compartas: el sistema permite una sola sesión por usuario.'],
        ],

        // Registro vehicular
        'movements.create' => [
            'titulo' => 'Registrar salida',
            'que' => 'Vigilancia registra la salida de una unidad.',
            'pasos' => [
                'Elige la unidad y el conductor; anota motivo, destino, kilometraje y combustible.',
                'En la revisión marca solo lo que esté mal.',
                '«Agregar foto» abre la cámara de la tablet; púlsalo de nuevo para sumar más fotos de evidencia (opcional).',
                'En computadora, «Usar cámara de la PC» toma las fotos con la cámara conectada.',
                'En «Pase de salida» agrega la foto de la nota de Almacén; si aún no la tienes, pide a Sistemas que la agregue después.',
                'Si sale material sin pase, marca «Sale material sin pase de salida» y anota qué es; al guardar se avisa por correo.',
                'Desde PC puedes capturar después con la hora real; si pasan más de 30 min queda marcada como captura tardía.',
            ],
        ],
        'movements.checkin.form' => [
            'titulo' => 'Registrar entrada',
            'que' => 'Cierra el movimiento cuando la unidad regresa.',
            'pasos' => ['Anota el kilometraje de regreso y la revisión.', 'Si hay daños nuevos, agrega fotos con «Agregar foto»; púlsalo de nuevo para sumar más (hasta 7).', 'En computadora, «Usar cámara de la PC» toma las fotos con la cámara conectada.', 'Ya guardada la entrada, solo un SuperAdmin puede agregar o quitar fotos.'],
        ],
        'vehicle-arrivals.*' => [
            'titulo' => 'Entrada sin salida previa',
            'que' => 'Registra vehículos que entran sin haber salido de aquí.',
            'pasos' => [
                '«Proveedor o visita»: anota empresa, placas, conductor, a quién visita y el motivo.',
                '«Agregar foto» abre la cámara de la tablet; púlsalo de nuevo para sumar más (hasta 7).',
                'En computadora, «Usar cámara de la PC» toma las fotos con la cámara conectada.',
                'Cuando la visita se retire, pulsa «Registrar salida» en Movimientos › Visitas dentro.',
                '«Unidad de la empresa»: elige la unidad, el centro de costos de donde viene, kilometraje, combustible y revisión.',
                'Si la unidad salió de aquí, no uses esta pantalla: pulsa «Registrar entrada» en la lista de Abiertos.',
            ],
        ],
        'movements.shift-report' => [
            'titulo' => 'Reporte de turno',
            'que' => 'Hoja de entrega del turno de Vigilancia con todos los movimientos.',
            'pasos' => [
                'Elige fecha y turno (Día 06:00–18:00 o Noche 18:00–06:00) y pulsa «Ver».',
                '«Solo lo que registré yo» deja únicamente tus capturas.',
                '«Imprimir» la saca en hoja carta horizontal para las firmas de entrega y recibe.',
            ],
        ],
        'movements.edit' => [
            'titulo' => 'Editar movimiento',
            'que' => 'Corrige un movimiento y completa sus fotos o su pase de salida (solo SuperAdmin).',
            'pasos' => [
                'Corrige los datos de salida o entrada.',
                'En «Fotografías y pase de salida» y en «Fotografías de entrada» usa «Agregar foto» o marca «Quitar» en las que sobren.',
                'En computadora, «Usar cámara de la PC» toma las fotos con la cámara conectada.',
                'Pulsa «Guardar Cambios».',
                '«Reporte del movimiento» abre una hoja para imprimir con los datos, notas, fotografías y pase.',
            ],
            'tip' => 'El reporte muestra lo guardado: guarda tus cambios antes de abrirlo.',
        ],
        'movements.*' => [
            'titulo' => 'Movimientos',
            'que' => 'Unidades fuera y entradas recientes.',
            'pasos' => ['«Registrar salida» para una unidad que sale.', 'En una unidad fuera, «Registrar entrada» al regresar.', '«Entrada sin salida previa» para proveedores, visitas y unidades propias que llegan de otro centro de costos.', '«Reporte de turno» imprime la hoja del turno.'],
            'tip' => 'La etiqueta amarilla «Capturada … después» indica que se registró más tarde que la hora real.',
        ],
        'departures.*' => [
            'titulo' => 'Registros de salidas',
            'que' => 'Historial de salidas de vehículos.',
            'pasos' => ['Filtra por fecha, vehículo o conductor.', 'Exporta a Excel con el botón de exportar.'],
        ],
        'drivers.*' => [
            'titulo' => 'Conductores',
            'que' => 'Personal autorizado para manejar y la vigencia de su licencia.',
            'pasos' => ['«Nuevo» enlaza a una persona de Recursos Humanos y registra su licencia.', '«Falta registro» es un alta provisional sin licencia capturada: pulsa editar y anota el tipo y el vencimiento.', 'Al dar de baja al trabajador, su registro de conductor se desactiva.'],
        ],
        'vehicles.*' => [
            'titulo' => 'Vehículos y equipos',
            'que' => 'Ficha de cada unidad con sus datos y documentos (tenencia, tarjeta de circulación, póliza).',
            'pasos' => ['Busca la unidad y abre su ficha.', 'En Editar se completan datos y se suben documentos.'],
        ],

        // Mantenimiento
        'maintenance.index' => [
            'titulo' => 'Estado de unidades',
            'que' => 'Tablero con el estado de cada equipo.',
            'pasos' => ['Toca el ícono de una unidad para marcarla como disponible o no disponible.'],
        ],
        'equipment-qr.labels' => [
            'titulo' => 'Etiquetas QR',
            'que' => 'Imprime el QR que se pega en cada equipo.',
            'pasos' => ['Marca los equipos e imprime.', 'Con el celular, el QR abre la página del equipo: lectura, reportar falla y órdenes abiertas.'],
        ],
        'equipment-qr.*' => [
            'titulo' => 'Equipo por QR',
            'que' => 'Página del equipo que se abre al escanear su etiqueta.',
            'pasos' => ['Captura la lectura del horómetro u odómetro.', 'Reporta una falla o haz el checklist diario.', 'Consulta sus órdenes abiertas.'],
        ],
        'checklists.items' => [
            'titulo' => 'Puntos del checklist',
            'que' => 'Lo que el operador revisa cada día.',
            'pasos' => ['Sin familia, el punto aplica a todos los equipos.', 'Un punto crítico con falla deja el equipo no disponible.'],
        ],
        'checklists.*' => [
            'titulo' => 'Checklist diario',
            'que' => 'Revisiones de los operadores hechas desde el QR del equipo.',
            'pasos' => ['Abre un checklist para ver cada punto, la lectura y las fotos.', 'Una falla puede abrir una orden de trabajo.', 'Los equipos sin checklist salen agrupados por prefijo; toca un grupo para cerrarlo o abrirlo.'],
        ],
        'preventive.*' => [
            'titulo' => 'Mantenimiento preventivo',
            'que' => 'Qué equipos ya les toca servicio según su última lectura y sus gamas.',
            'pasos' => ['Captura lecturas de horómetro u odómetro.', 'Marca los equipos que tocan y genera sus órdenes de trabajo preventivas.'],
        ],
        'maintenance-plans.*' => [
            'titulo' => 'Gamas de mantenimiento',
            'que' => 'Rutinas de servicio por familia de equipos.',
            'pasos' => ['Escribe la familia igual que en los equipos (por ejemplo TROMPO, SCOOP).', 'A cada equipo le toca la gama más grande que coincide con sus horas o kilómetros.'],
        ],
        'repairs.create|repairs.edit' => [
            'titulo' => 'Orden de trabajo',
            'que' => 'Datos de la reparación o servicio.',
            'pasos' => [
                'Elige equipo, tipo (correctivo o preventivo con su gama), inicio, turno, lectura y la falla reportada.',
                'Captura actividades (sistema, aplicación, descripción) y mecánicos con sus horas.',
                'Las refacciones reales salen de los vales de Almacén ligados a la orden.',
            ],
            'tip' => 'El folio se asigna al guardar; editar no cambia el estado de la orden.',
        ],
        'repairs.show' => [
            'titulo' => 'Detalle de la orden',
            'que' => 'Estado, actividades, mecánicos, refacciones y costo de la orden.',
            'pasos' => [
                'Si falta una pieza, cambia a «Esperando refacción» y anota qué falta; regrésala a «En proceso» al llegar.',
                '«Cerrar orden» pide fin, horas de trabajo y, en correctivas, problema, causa y solución.',
                'Debe tener al menos una actividad para cerrarse.',
            ],
        ],
        'repairs.*' => [
            'titulo' => 'Órdenes de trabajo',
            'que' => 'Reparaciones y servicios del taller.',
            'pasos' => ['Filtra por estado, equipo o fecha.', '«Nueva» abre una orden; da clic en el folio para ver el detalle.'],
        ],
        'service-orders.*' => [
            'titulo' => 'Servicios externos',
            'que' => 'Trabajos hechos por talleres externos: qué se le hizo a cada equipo, cuánto costó y su factura.',
            'pasos' => ['Mantenimiento registra la orden.', 'Compras la complementa con costos, factura y fecha de recepción.', '«Imprimir» saca la orden para el proveedor.'],
        ],
        'tires.*' => [
            'titulo' => 'Llantas',
            'que' => 'Cada llanta con su número de serie y posición.',
            'pasos' => ['Monta o desmonta la llanta en un equipo.', 'Sus horas o kilómetros se suman del medidor de cada equipo donde ha estado.'],
        ],
        'components.*' => [
            'titulo' => 'Componentes mayores',
            'que' => 'Motores, transmisiones y demás, con su vida en horas.',
            'pasos' => ['Monta el componente en un equipo para que sume las horas de su horómetro.', 'La ficha muestra su historial de montajes.'],
        ],
        'fluids.*' => [
            'titulo' => 'Combustible y lubricantes',
            'que' => 'Litros despachados a cada equipo.',
            'pasos' => ['Elige equipo, producto (diésel, gasolina, aceites, anticongelante), litros y la lectura del medidor.', 'La lectura sirve para calcular el rendimiento.'],
        ],
        'maintenance.fuel-efficiency' => [
            'titulo' => 'Rendimiento de combustible',
            'que' => 'Consumo por equipo calculado de carga a carga con la lectura de cada despacho.',
            'pasos' => ['Elige el periodo.', 'Los equipos lejos de la mediana de su familia se marcan para revisar.'],
        ],
        'maintenance.kpis' => [
            'titulo' => 'Indicadores de mantenimiento',
            'que' => 'Disponibilidad, fallas y tiempos por equipo en el periodo.',
            'pasos' => ['Elige el periodo.', 'El tiempo parado sale de lo capturado al cerrar cada orden.'],
        ],
        'maintenance.costs' => [
            'titulo' => 'Costo por equipo',
            'que' => 'Suma de órdenes de trabajo, salidas de almacén, servicios externos y combustible por equipo.',
            'pasos' => ['Elige el periodo; las refacciones ya descuentan devoluciones.'],
        ],
        'maintenance.backlog.*' => [
            'titulo' => 'Backlog',
            'que' => 'Piezas requeridas, compradas y utilizadas por equipo y centro de costos.',
            'pasos' => ['Filtra por equipo o centro de costos para ver lo pendiente.'],
        ],
        'failure-codes.*' => [
            'titulo' => 'Códigos de falla',
            'que' => 'Catálogo de problema, causa y solución con que se cierran las órdenes correctivas.',
            'pasos' => ['Agrega códigos nuevos por tipo.', 'Un código en uso no se borra: se desactiva.'],
        ],
        'mechanics.*' => [
            'titulo' => 'Mecánicos',
            'que' => 'Personal de taller enlazado con Recursos Humanos.',
            'pasos' => ['«Nuevo» enlaza a la persona y su salario diario.', 'El costo por hora es el sueldo diario entre las horas de su jornada.'],
        ],

        // Almacén
        'warehouse.exits.create' => [
            'titulo' => 'Nuevo vale de salida',
            'que' => 'Salida de varios materiales en un mismo vale.',
            'pasos' => [
                'Captura cada material por clave o con el lector de código de barras y su cantidad.',
                'Puedes ligar el vale a una orden de trabajo y a quien recibe.',
                'El sistema no deja sacar más de lo que hay.',
            ],
        ],
        'warehouse.epp.create' => [
            'titulo' => 'Entrega de EPP',
            'que' => 'Equipo de protección que recibe un trabajador.',
            'pasos' => ['Elige al trabajador, la fecha y el material.', 'Se genera el vale para que firme; queda en su expediente de Recursos Humanos.'],
            'tip' => '«Ver todo el material» muestra lo que no es equipo de seguridad.',
        ],
        'warehouse.exits.voucher|warehouse.material-exits.voucher' => [
            'titulo' => 'Vale de salida',
            'que' => 'Detalle del vale con materiales y costo.',
            'pasos' => [
                '«Firmar de recibido»: quien recibe firma con el dedo en el celular o tableta.',
                '«Registrar devolución al almacén» regresa material sobrante al mismo costo.',
                'Imprime el vale si se necesita en papel.',
            ],
        ],
        'warehouse.movements' => [
            'titulo' => 'Entradas y salidas',
            'que' => 'Registro de entradas de material y salidas sencillas del almacén.',
            'pasos' => [
                'Elige el almacén arriba.',
                'Entrada: material, cantidad, costo, ubicación y documento.',
                'Si ya existe un material con el mismo nombre, elige el existente para sumar existencias.',
            ],
            'tip' => 'Después de guardar aparece «Imprimir entrada» con el formato de entrada de almacén.',
        ],
        'warehouse.receipts.*' => [
            'titulo' => 'Recepción de pedidos',
            'que' => 'Recibe lo que Compras pidió.',
            'pasos' => ['Elige el pedido y captura lo que llegó (total o parcial) con su ubicación.', 'Al guardar entra al inventario y se actualizan el pedido y la requisición.'],
        ],
        'warehouse.transfers.*' => [
            'titulo' => 'Traspasos',
            'que' => 'Envío de material a otro almacén.',
            'pasos' => ['El material sale del origen al enviarse.', 'Al enviarlo llega un correo a los designados del almacén de destino (se definen en Configuración › Notificaciones).', 'El almacén destino abre el traspaso y lo recibe para que entre a su inventario.'],
        ],
        'warehouse.inventory' => [
            'titulo' => 'Inventario',
            'que' => 'Existencias del almacén seleccionado.',
            'pasos' => ['Busca un material y abre su ficha.', 'Exporta la lista si la necesitas.'],
        ],
        'warehouse.material-card' => [
            'titulo' => 'Ficha del material',
            'que' => 'Datos del catálogo, foto, equivalencias y existencia por almacén.',
            'pasos' => [
                'Captura marca, número de parte del fabricante y modelos compatibles: así lo encuentran al requisitar.',
                'Agrega equivalencias (otros números de parte).',
                'Sube la foto del material.',
            ],
        ],
        'warehouse.counts.*' => [
            'titulo' => 'Inventario físico',
            'que' => 'Conteo de lo que hay físicamente y ajuste de diferencias.',
            'pasos' => ['Abre un conteo.', 'Captura lo contado en pantalla o con CSV.', 'El administrador de Almacén revisa y aplica los ajustes.'],
        ],
        'warehouse.stock-alerts' => [
            'titulo' => 'Mínimos y máximos',
            'que' => 'Materiales por debajo del mínimo y la cantidad sugerida hasta el máximo.',
            'pasos' => ['Genera la requisición de lo que falta.', 'Si ya está en una requisición abierta, aparece su folio.'],
        ],
        'warehouse.valuation' => [
            'titulo' => 'Inventario valorizado',
            'que' => 'Existencia y valor por material a una fecha, con costo PEPS.',
            'pasos' => ['Elige almacén y fecha.', 'Pesos y dólares se suman por separado.'],
        ],
        'warehouse.idle' => [
            'titulo' => 'Material sin movimiento',
            'que' => 'Material con existencia que no ha salido en el periodo, del más valioso al menos.',
            'pasos' => ['Elige 6, 12 o 24 meses.', 'Sirve para preparar el inventario anual.'],
        ],
        'warehouse.kardex' => [
            'titulo' => 'Kárdex',
            'que' => 'Entradas y salidas de un material con saldo y costo.',
            'pasos' => [
                'Busca con una o varias palabras, clave, código de barras, número de parte o marca.',
                'Si hay un solo resultado se abre directo; si hay varios, elige uno de la lista.',
                'Cambia almacén y fechas y pulsa «Consultar»; «CSV» lo exporta.',
            ],
        ],
        'warehouse.entry-report' => [
            'titulo' => 'Entradas por periodo',
            'que' => 'Lo recibido con proveedor, pedido, documento y costo.',
            'pasos' => ['Elige el periodo y exporta.', 'Da clic en el folio para imprimir la entrada.'],
        ],
        'warehouse.exit-costs' => [
            'titulo' => 'Costo de salidas',
            'que' => 'Importe de las salidas (costo PEPS) en el periodo.',
            'pasos' => ['Elige el periodo y cómo agrupar (equipo, cuenta, destino…).'],
        ],
        'warehouse.reports.*' => [
            'titulo' => 'Reportes de almacén',
            'que' => 'Consumos y salidas del almacén por periodo.',
            'pasos' => ['Elige el reporte y el periodo; exporta a CSV o Excel.'],
        ],
        'warehouse.legacy-history' => [
            'titulo' => 'Historial de SISAD',
            'que' => 'Entradas y salidas capturadas en SISAD. Solo consulta: no afectan existencias.',
            'pasos' => ['Busca por material, folio o fecha.'],
        ],
        'warehouse.labels' => [
            'titulo' => 'Etiquetas con código de barras',
            'que' => 'Imprime etiquetas para los materiales.',
            'pasos' => ['Agrega los materiales y cuántas etiquetas de cada uno.', 'El código es el código de barras del material o, si no tiene, su clave.'],
        ],
        'warehouse.locations.*' => [
            'titulo' => 'Ubicaciones',
            'que' => 'Racks o lugares del almacén donde se guarda el material.',
            'pasos' => ['Da de alta las ubicaciones; se piden al recibir material.'],
        ],
        'parts.*' => [
            'titulo' => 'Refacciones',
            'que' => 'Catálogo compartido de refacciones.',
            'pasos' => ['Consulta por nombre o clave.', 'Solo Almacén puede editarlo.'],
        ],

        // Compras
        'quotations.index' => [
            'titulo' => 'Cotizaciones de la requisición',
            'que' => 'Compara lo que cotizó cada proveedor para la misma requisición.',
            'pasos' => [
                'Captura una cotización por proveedor: precios sin IVA, vigencia, entrega y archivo. Deja vacío lo que no cotizó.',
                'En verde está el precio más bajo; los dólares se comparan en pesos con su tipo de cambio.',
                '«Pedir todo» o «Solo lo más bajo» abre el pedido ya lleno; revísalo y guárdalo.',
            ],
            'tip' => 'Las vencidas se ven, pero no compiten por el precio más bajo.',
        ],
        'purchase-orders.create|purchase-orders.edit' => [
            'titulo' => 'Pedido',
            'que' => 'Pedido al proveedor a partir de una requisición.',
            'pasos' => [
                'Elige proveedor, condiciones y moneda.',
                'Marca los materiales y captura cantidad y precio; ajusta descuento e IVA.',
                'Si no tienes control total de Compras, queda «Por autorizar».',
            ],
            'tip' => 'Modificar solo es posible sin entradas de almacén ni pagos; conserva folio y fecha.',
        ],
        'purchase-orders.*' => [
            'titulo' => 'Pedidos',
            'que' => 'Pedidos a proveedores y su estado: por autorizar, autorizado, recibido o cancelado.',
            'pasos' => [
                'El administrador abre un pedido por autorizar y pulsa «Autorizar».',
                '«Imprimir» saca el pedido para el proveedor.',
                'Cancelar pide motivo y libera los materiales de la requisición.',
            ],
        ],
        'suppliers.evaluations' => [
            'titulo' => 'Evaluación de proveedor',
            'que' => 'Historial de evaluaciones del proveedor.',
            'pasos' => ['Registra periodo, tiempo de entrega, producto y certificado de calidad.', 'El total es la suma, máximo 18 puntos.'],
        ],
        'suppliers.*' => [
            'titulo' => 'Proveedores',
            'que' => 'Catálogo con RFC, contacto, domicilio, datos bancarios y evaluación.',
            'pasos' => [
                'Con BBVA se captura el número de cuenta (10 dígitos); con otro banco, la CLABE (18 dígitos).',
                'La columna Evaluación abre el historial y permite registrar una nueva.',
            ],
        ],
        'supplier-payments.payables' => [
            'titulo' => 'Pedidos por pagar',
            'que' => 'Pedidos autorizados o recibidos que aún tienen saldo.',
            'pasos' => ['Busca por proveedor o RFC.', 'Elige el proveedor para registrar su pago.'],
        ],
        'supplier-payments.create' => [
            'titulo' => 'Registrar pago',
            'que' => 'Un pago puede cubrir varios pedidos del mismo proveedor.',
            'pasos' => [
                'Captura fecha, forma de pago, referencia y factura.',
                'Anota cuánto se paga de cada pedido; deja en 0 los que no se pagan ahora.',
                'No se mezclan pesos y dólares ni se paga más del saldo.',
            ],
        ],
        'supplier-payments.*' => [
            'titulo' => 'Pagos a proveedores',
            'que' => 'Pagos registrados contra pedidos.',
            'pasos' => ['Abre un pago para ver a qué pedidos se aplicó.', 'Cancelarlo pide motivo y deja los pedidos por pagar.'],
        ],
        'petty-cash.funds' => [
            'titulo' => 'Fondos anteriores',
            'que' => 'Consulta del esquema anterior de fondos y entregas por comprobar, incluido SISAD.',
            'pasos' => ['Solo consulta.'],
        ],
        'petty-cash.*' => [
            'titulo' => 'Caja chica',
            'que' => 'Efectivo en caja: ingresos y salidas con su destino.',
            'pasos' => [
                '«Ingreso de efectivo»: fecha, origen y monto.',
                '«Salida de efectivo»: monto, descripción, factura, centro de costos, equipo y a quién se entregó.',
                'No deja sacar más de lo que hay en caja.',
            ],
        ],

        // Recursos Humanos › Reclutamiento
        'payroll.index' => [
            'titulo' => 'Nóminas',
            'que' => 'Lista de nóminas y alta de una nueva.',
            'pasos' => ['Elige periodicidad, inicio del periodo y fecha de pago; el fin se pone solo.', 'Se crea en borrador con las faltas y vacaciones del kardex.', 'Pulsa el folio para capturar incidencias, revisar y cerrar.'],
        ],
        'payroll.show' => [
            'titulo' => 'Preparar una nómina',
            'que' => 'Incidencias, totales, avisos y cierre.',
            'pasos' => [
                'Captura faltas, horas extra y demás en la tabla y pulsa «Guardar incidencias».',
                '«Traer las enviadas» pasa a los recibos las incidencias que capturaron las unidades.',
                'Atiende lo que aparece en «Por revisar».',
                'Pulsa un nombre para ver su recibo o agregarle un bono o descuento.',
                '«Cerrar nómina» bloquea los importes; después saca recibos, lista de efectivo y los TXT para BBVA.',
                'El aviso rojo dice quién no va en los TXT por su cuenta: corrígela en Personal y recalcula.',
            ],
        ],
        'payroll.slip' => [
            'titulo' => 'Recibo del trabajador',
            'que' => 'Cómo se calculó su pago.',
            'pasos' => ['Revisa percepciones, descuentos y cuánto va al banco y en efectivo.', 'En borrador puedes agregar un bono o descuento solo de esta nómina.'],
        ],
        'payroll.receipts|payroll.cash' => [
            'titulo' => 'Imprimir recibos y lista de efectivo',
            'que' => 'Documentos para pagar y recabar firmas.',
            'pasos' => ['Usa «Imprimir o PDF».', 'La lista de efectivo incluye los billetes que se necesitan.', 'El recibo es interno: no sustituye al CFDI.'],
        ],
        'payroll.compare|payroll.compare.file' => [
            'titulo' => 'Comparar con Microsip',
            'que' => 'Diferencias entre esta nómina y el listado tabular de Microsip, por trabajador.',
            'pasos' => [
                'Sube el Excel como sale de Microsip, sin quitarle columnas.',
                'Revisa primero «Mismo sueldo, otro importe»: abre el detalle para ver qué concepto cambia.',
                '«Sueldo diario distinto» se corrige en Personal o en Microsip, según cuál esté bien.',
                'Corrige, recalcula la nómina y vuelve a comparar. El archivo no se guarda.',
            ],
        ],
        'payroll.workers' => [
            'titulo' => 'Forma de pago de los trabajadores',
            'que' => 'Cada cuánto se paga y cómo se divide entre banco y efectivo.',
            'pasos' => ['Marca a varios y aplica la misma forma de pago abajo de la lista.', 'Con «Neto pactado» captura el neto a pagar y lo que va al banco; el efectivo se completa solo.', '«Editar» tiene además INFONAVIT, pensión y SBC registrado.', 'El sueldo diario y la cuenta se cambian en Personal. El sueldo es el completo, incluida la parte en efectivo.'],
        ],
        'payroll.recurrings' => [
            'titulo' => 'Bonos y descuentos fijos',
            'que' => 'Lo que se repite en cada nómina.',
            'pasos' => ['Elige trabajador, concepto e importe por nómina.', 'Para un préstamo captura el total: al cubrirse deja de descontarse.', '«Detener» lo suspende sin borrar su historial.'],
        ],
        'payroll.accumulated' => [
            'titulo' => 'Acumulados',
            'que' => 'Lo pagado y retenido en el año por trabajador.',
            'pasos' => ['Elige el año.', 'Solo cuenta nóminas cerradas o pagadas.', '«Excel» descarga la lista.'],
        ],
        'payroll.settings' => [
            'titulo' => 'Conceptos y valores',
            'que' => 'UMA, salario mínimo, subsidio, políticas y conceptos.',
            'pasos' => ['Captura un renglón nuevo en enero y otro en febrero.', 'Recalcula los borradores para que tomen el cambio.', 'En Conceptos agrega bonos o descuentos propios.'],
        ],
        'presheets.index' => [
            'titulo' => 'Pre-nómina',
            'que' => 'Incidencias semanales de cada unidad para la nómina.',
            'pasos' => ['Elige la semana (jueves a miércoles) y pulsa «Capturar» en tu unidad.', '«Enviada» significa que Recursos Humanos ya puede usarla.', 'Si no ves tu unidad, pide a Recursos Humanos que te designe.', 'Si falta poco para la fecha límite, el aviso sale en todas tus pantallas hasta que la envías.', 'Recursos Humanos: en «Quién captura y fecha límite» designas usuarios y fijas el día y la hora; abajo puedes cambiar la fecha solo de esta semana.'],
        ],
        'presheets.settings' => [
            'titulo' => 'Quién captura y fecha límite',
            'que' => 'Designa a los usuarios de cada unidad y fija hasta cuándo envían la pre-nómina.',
            'pasos' => [
                'Elige el día, la hora y desde cuándo avisar. Sin fecha límite no hay avisos.',
                'Elige la unidad y el usuario, y pulsa «Designar»: el permiso se le da solo.',
                'Con correo, le llega un aviso antes de la fecha y otro si se vence. Sin correo, solo lo ve en el sistema.',
                '«Quitar» le retira la unidad y, si era la última, el permiso.',
            ],
        ],
        'presheets.edit' => [
            'titulo' => 'Capturar la pre-nómina',
            'que' => 'Faltas, permisos, horas extra y descansos trabajados de tu gente.',
            'pasos' => [
                'Revisa lo que viene del kardex y corrige lo que haga falta.',
                'Captura horas dobles y triples, descansos o festivos y domingos trabajados.',
                'En Observaciones anota guardias, bonos por metro y viáticos.',
                '«Guardar» conserva el avance; «Guardar y enviar a RH» la cierra. Para corregir después, pide a RH que la devuelva.',
            ],
        ],
        'recruitment.index' => [
            'titulo' => 'Reclutamiento',
            'que' => 'Menú del reclutamiento y lo pendiente al día de hoy.',
            'pasos' => ['Pulsa un dato para abrir su lista.', '«Nueva vacante» pide personal; «Nuevo postulante» registra a la persona.', 'Si no ves tu unidad, pide a Recursos Humanos que te la asigne en Unidades.'],
        ],
        'recruitment.vacancies.*' => [
            'titulo' => 'Vacantes',
            'que' => 'Requisiciones de personal de cada unidad.',
            'pasos' => [
                'Elige la unidad, el puesto, las personas requeridas y la fecha de solicitud. Con un perfil se llenan el puesto y el área.',
                'La fecha de fin se pone sola al contratar a todas las personas requeridas.',
                'Para dejar de contarla, edítala y marca «Cancelar esta requisición».',
            ],
        ],
        'recruitment.candidates.create|recruitment.candidates.edit' => [
            'titulo' => 'Datos del postulante',
            'que' => 'Alta o cambios de un postulante.',
            'pasos' => ['Elige la vacante: la unidad, el área y el puesto se toman de ella.', 'La edad se calcula con la fecha de nacimiento.', 'Solo los campos con * son obligatorios; lo demás se completa después.'],
        ],
        'recruitment.candidates.*' => [
            'titulo' => 'Postulantes y seguimiento',
            'que' => 'Cómo va cada postulante en sus etapas.',
            'pasos' => [
                'Busca por nombre y pulsa al postulante para abrir su ficha.',
                'Anota la fecha y el resultado de cada etapa y marca los requisitos entregados. «Guardar seguimiento».',
                'La fecha de Médicos se toma de la pestaña Médicos.',
                '«Copiar datos para F1» copia sus datos; «Copiar como fila» los pega en Excel, uno por celda.',
                'Al terminar, cambia el estado a Contratado, Rechazado o Desistió.',
            ],
        ],
        'recruitment.exams.*' => [
            'titulo' => 'Médicos',
            'que' => 'Programación de exámenes de postulantes y trabajadores.',
            'pasos' => ['Escribe el nombre y elige de la lista: se muestran sus datos.', 'Indica tipo de examen y fecha.', 'Después marca si se realizó, no se presentó o se canceló. «Reprogramado» pide la nueva fecha y crea otra cita.', 'No anotes resultados médicos: van en Clínica.'],
        ],
        'recruitment.movements' => [
            'titulo' => 'Altas y bajas por unidad',
            'que' => 'Movimientos de personal y contratados que faltan de alta.',
            'pasos' => ['Filtra por unidad y fechas.', 'Recursos Humanos pulsa «Dar de alta» y desde la ficha crea el expediente con los datos ya llenos.', 'Las bajas se registran en Personal.'],
        ],
        'recruitment.reports' => [
            'titulo' => 'Reportes de reclutamiento',
            'que' => 'Solicitado, contratado y pendiente, con gráficas.',
            'pasos' => ['Elige unidad y fechas de solicitud.', '«Detallado» muestra cada vacante con sus postulantes, etapas y médicos.', '«Descargar imagen» guarda una gráfica para tu presentación; «Imprimir o PDF» saca todo el reporte.'],
        ],
        'recruitment.profiles.*' => [
            'titulo' => 'Perfiles de puesto',
            'que' => 'Lo que la mina pide para cada puesto.',
            'pasos' => ['Consulta escolaridad, experiencia, requisitos y funciones.', 'Con permiso de catálogos puedes agregarlos o editarlos.'],
        ],
        'recruitment.scales.*' => [
            'titulo' => 'Tabuladores de sueldo',
            'que' => 'Sueldo diario mínimo y máximo de cada puesto por unidad.',
            'pasos' => ['Elige unidad y puesto y captura el rango.', 'Si ya existía, se actualiza.'],
        ],
        'recruitment.units.*' => [
            'titulo' => 'Unidades',
            'que' => 'Quién captura el reclutamiento de cada unidad.',
            'pasos' => ['Marca a los usuarios de cada unidad y guarda.', 'Solo aparecen quienes ya tienen permiso de Reclutamiento, que se da en Usuarios.', 'Una unidad nueva se escribe igual que el centro de costos de Personal.'],
        ],

        // Recursos Humanos
        'personnel.create|personnel.edit' => [
            'titulo' => 'Datos del colaborador',
            'que' => 'Alta o cambios del expediente.',
            'pasos' => [
                'Llena datos personales, laborales (departamento, puesto, centro de costos, turno, contrato) y oficiales.',
                'Las tallas de overol y botas van en Datos personales.',
                'Los campos con * son obligatorios.',
            ],
        ],
        'personnel.*|hr.*' => [
            'titulo' => 'Personal',
            'que' => 'Expediente de cada colaborador.',
            'pasos' => [
                'Filtra por centro de costos o departamento para acortar la lista; «Quitar filtros» la regresa completa.',
                'Elige al colaborador para ver sus datos, documentos, EPP, beneficiarios y nombramientos.',
                'Pulsa el aviso amarillo «Falta capturar» para ver qué datos le faltan.',
                'Pulsa Documentos del expediente para abrir la lista; ahí sube archivos o marca «No aplica».',
                '«Dar de baja» con fecha y motivo; «Reactivar» para un reingreso.',
                '«Imprimir expediente» saca la hoja de ingreso.',
            ],
        ],
        'attendance.daily' => [
            'titulo' => 'Asistencia del día',
            'que' => 'Entrada, salida y estado de cada colaborador según su turno.',
            'pasos' => [
                'Filtra por fecha, departamento o estado.',
                'Retardo: llegó después del inicio más la tolerancia. Falta: no checó en día laboral.',
                '«Pasar al cardex» registra A a quien checó y F a quien faltó, sin tocar días ya capturados.',
            ],
        ],
        'attendance.period' => [
            'titulo' => 'Asistencia por periodo',
            'que' => 'Días trabajados, retardos, faltas y horas de cada colaborador.',
            'pasos' => ['Elige el periodo.', 'Da clic en una persona para ver su detalle por día.', '«CSV» lo exporta.'],
        ],
        'attendance.shifts' => [
            'titulo' => 'Turnos',
            'que' => 'Horario, tolerancia y días de descanso de cada turno.',
            'pasos' => ['Crea o edita el turno.', 'Asígnalo a personas o a todo un departamento.', 'Sin turno no se califican retardos ni faltas.'],
        ],
        'attendance.devices*' => [
            'titulo' => 'Checador',
            'que' => 'Dispositivos autorizados para checar.',
            'pasos' => [
                'Escribe el nombre del dispositivo y pulsa «Dar de alta»: sale un QR y un enlace (vencen en 24 h).',
                'Ábrelo en el dispositivo y pulsa «Activar este dispositivo».',
                'Si se pierde, «Revocar». «Con foto» en 0 indica que la cámara no funciona.',
            ],
        ],
        'cardex.import.*' => [
            'titulo' => 'Cargar documentos (kardex)',
            'que' => 'Importa claves del kardex desde un CSV.',
            'pasos' => ['Descarga la plantilla (columnas clave, fecha, nombre).', 'Llénala con las claves permitidas y súbela.'],
        ],
        'cardex.index' => [
            'titulo' => 'Kardex de asistencias',
            'que' => 'Claves diarias de cada trabajador activo.',
            'pasos' => [
                'En Personal escribe nombre o número de empleado y elige de la lista.',
                'Captura la clave en un día o un rango de fechas: A, V, F, I, PSG, PCG, G, D o S.',
                'Las vacaciones (V) descuentan días pendientes; cambiar la clave los regresa.',
            ],
        ],
        'trainings.*' => [
            'titulo' => 'Capacitaciones',
            'que' => 'Cursos impartidos, asistentes y constancias DC-3.',
            'pasos' => [
                '«Nueva»: curso, norma, horas, modalidad, objetivo, fechas e instructor.',
                'En la ficha agrega los asistentes.',
                'Imprime la DC-3 de todos o de cada uno.',
            ],
        ],
        'comedor.*' => [
            'titulo' => 'Comedor',
            'que' => 'Registros de quién come y a qué hora, con el total del día.',
            'pasos' => ['La pantalla de registro está en clfmarca.com/comedor.'],
        ],
        'hr-reports.*' => [
            'titulo' => 'Reportes de Recursos Humanos',
            'que' => 'Expedientes incompletos, altas y bajas, plantilla, contratos y cumpleaños.',
            'pasos' => ['Elige el reporte en las pestañas y ajusta los filtros.'],
        ],

        // Seguridad
        'safety.permits.*' => [
            'titulo' => 'Permisos de trabajo',
            'que' => 'Autorización previa para trabajos de riesgo: alturas, corte y soldadura, espacio confinado y otros.',
            'pasos' => [
                'Elige los tipos de trabajo; aparece la lista de verificación de cada uno.',
                'Anota lugar, horario, supervisor y personal, y contesta todos los puntos.',
                'Seguridad revisa en el lugar, firma y autoriza. Con un punto en «No» o sin contestar no se puede.',
                'Al terminar, ciérralo confirmando que el área quedó segura.',
            ],
            'tip' => 'Un permiso autorizado no se modifica: si cambian las condiciones, suspéndelo y haz otro.',
        ],
        'safety.pending' => [
            'titulo' => 'Pendientes de seguridad',
            'que' => 'Anomalías sin corregir y acciones de accidentes sin cumplir; primero lo que vence antes.',
            'pasos' => [
                'Anomalía: escribe cómo se corrigió, agrega foto y pulsa ✓.',
                'Acción de accidente: «Cumplida».',
                'Filtra por responsable, área o «Solo vencidos».',
            ],
        ],
        'safety.inspections.*' => [
            'titulo' => 'Recorridos de seguridad',
            'que' => 'Anomalías encontradas en cada recorrido.',
            'pasos' => [
                '«Nuevo recorrido» y por cada anomalía: área, lugar, descripción, responsable, fecha compromiso y foto.',
                'Si se corrigió en el momento, anota la corrección y queda cerrada.',
            ],
        ],
        'safety.incidents.*' => [
            'titulo' => 'Accidentes e incidentes',
            'que' => 'Informes con sus acciones preventivas y correctivas.',
            'pasos' => ['Captura fecha, turno, área, equipo, persona, lesión y causas.', 'Agrega acciones con responsable y fecha; se siguen en Pendientes.'],
        ],

        // Laboratorio, Producción, Desarrollo
        'lab.show' => [
            'titulo' => 'Muestra de concreto',
            'que' => 'Rupturas de la muestra y su resistencia.',
            'pasos' => ['Captura edad (3, 7, 14 o 28 días), fecha y carga de ruptura.', 'El sistema calcula la resistencia y el % de f\'c.'],
        ],
        'lab.*' => [
            'titulo' => 'Pruebas de resistencia',
            'que' => 'Muestras de concreto y su resistencia a compresión.',
            'pasos' => ['«Nueva muestra» con obra, fecha de colado, mezcla y f\'c de proyecto.', '«Rupturas por hacer» muestra lo que toca romper.'],
        ],
        'production.*' => [
            'titulo' => 'Producción diaria',
            'que' => 'Metros cúbicos producidos por destino.',
            'pasos' => ['Captura la fecha y los m³ de cada destino.', 'Registra presupuestos por destino y periodo para comparar.'],
        ],
        'pours.*' => [
            'titulo' => 'Colados',
            'que' => 'Concreto vendido a clientes, con remisión y cobranza.',
            'pasos' => ['Captura fecha, cliente, obra, tipo, volumen, remisiones e importe.', 'Marca «Pagado» al cobrar; filtra «Pendiente de cobro».'],
        ],
        'mine.estimates' => [
            'titulo' => 'Estimaciones de topografía',
            'que' => 'Histórico de SISAD de 2012 a 2014. Solo consulta.',
            'pasos' => ['Filtra por año u obra.'],
        ],
        'mine.*' => [
            'titulo' => 'Avance de obra',
            'que' => 'Metros avanzados por obra y turno.',
            'pasos' => ['Un registro por obra y turno: avance, disparos, barrenos, anclas y productos.', 'La lista suma metros y disparos por obra.'],
        ],

        // Clínica
        'clinic.consultations.*' => [
            'titulo' => 'Consultas',
            'que' => 'Atención diaria de la clínica. Lo médico se guarda cifrado.',
            'pasos' => [
                '«Nueva consulta»: elige al empleado o escribe el nombre si es externo.',
                'Anota alergias, motivo y diagnóstico, y los medicamentos entregados; se descuentan solos.',
                '«Dar seguimiento» abre otra consulta de la misma persona.',
            ],
            'tip' => 'Al editar no se cambia lo entregado; eso se corrige con un ajuste en Medicamentos.',
        ],
        'clinic.medicines.*' => [
            'titulo' => 'Medicamentos',
            'que' => 'Existencia de medicamentos y material de curación por lote y caducidad.',
            'pasos' => [
                'Da de alta el medicamento con su mínimo y registra sus entradas con lote y caducidad.',
                'Las consultas surten primero el lote que caduca antes; lo caducado no se surte.',
                'Para corregir o dar de baja, escribe lo que contaste en el lote (0 si se retira) y el motivo.',
            ],
        ],
        'clinic.create|clinic.edit' => [
            'titulo' => 'Historial clínico',
            'que' => 'Examen de ingreso, periódico o de empresa externa. Todo se guarda cifrado.',
            'pasos' => [
                'Para personal propio elige al trabajador y se llenan sus datos.',
                'Llena las secciones del formato; solo los campos con * son obligatorios.',
                'Anota la fecha del próximo examen periódico.',
            ],
        ],
        'clinic.periodic' => [
            'titulo' => 'Exámenes periódicos',
            'que' => 'Periódicos programados del personal activo, agrupados por unidad.',
            'pasos' => ['Revisa los vencidos y los próximos.', 'Abre al trabajador para registrar su examen.'],
        ],
        'clinic.companies.*' => [
            'titulo' => 'Empresas externas',
            'que' => 'Empresas a las que la clínica da servicio.',
            'pasos' => ['Aparecen como sugerencia en el campo Empresa del historial.'],
        ],
        'clinic.doctors.*' => [
            'titulo' => 'Médico designado',
            'que' => 'Quien firma los exámenes del año en curso.',
            'pasos' => ['Al cambiarlo, los exámenes del año pasan a su nombre.'],
        ],
        'clinic.reports' => [
            'titulo' => 'Reportes de clínica',
            'que' => 'Exámenes por empresa, actividad diaria y resultados de periódicos.',
            'pasos' => ['Elige el reporte y las fechas; «Imprimir».'],
        ],
        'clinic.*' => [
            'titulo' => 'Clínica',
            'que' => 'Historiales clínicos. Información confidencial: cada consulta queda registrada.',
            'pasos' => ['Busca por nombre, folio o empresa.', '«Nuevo historial» para un examen.', 'Abre un historial para verlo o imprimirlo.'],
        ],

        // Configuración
        'users.*' => [
            'titulo' => 'Usuarios',
            'que' => 'Cuentas de acceso, centros de costos y permisos por módulo.',
            'pasos' => [
                'Marca varias personas para aplicar los mismos permisos, activar, desactivar o eliminar.',
                'En los permisos, marca un departamento para darle todas sus acciones, o «Todos» en un solo módulo.',
                'Solo se eliminan cuentas sin registros; las demás se desactivan.',
            ],
        ],
        'user-invitations.show' => [
            'titulo' => 'Revisar una solicitud de registro',
            'que' => 'Aceptas o deniegas la cuenta que pidió una persona invitada.',
            'pasos' => [
                'Confirma el departamento y el centro de costos: los eligió la persona y definen a qué entra.',
                'Elige el tipo de usuario, marca los permisos y pulsa «Aceptar y crear usuario».',
                'Para no crear la cuenta, escribe el motivo si quieres y pulsa «Denegar».',
                'En ambos casos la persona recibe un correo con la respuesta.',
            ],
        ],
        'user-invitations.*' => [
            'titulo' => 'Invitaciones y solicitudes',
            'que' => 'Invita por correo a registrarse y revisa a quienes ya lo hicieron.',
            'pasos' => [
                'Escribe o pega los correos, o búscalos en el directorio, y pulsa «Enviar invitaciones».',
                'Se envían de 20 en 20; si quedan, pulsa «Enviar las pendientes».',
                'Cuando alguien se registra aparece arriba, en «Solicitudes de registro»: pulsa «Revisar».',
                '«Reenviar» manda un enlace nuevo y anula el anterior; «Cancelar» anula la invitación.',
            ],
        ],
        'notification-settings.*' => [
            'titulo' => 'Notificaciones',
            'que' => 'Define a qué correos llega un aviso cuando se registra un golpe, un hallazgo, material que sale sin pase o un traspaso entre almacenes.',
            'pasos' => [
                'Escribe uno o varios correos, uno por renglón, en cada tipo de aviso y pulsa «Guardar». El aviso llega a todos.',
                'Para no escribirlos, busca a la persona en «Agregar del directorio» y elígela: su correo se agrega a la lista.',
                '«Enviar prueba» manda un correo a los que ya están guardados.',
                'Los traspasos tienen un cuadro por almacén: el aviso llega solo a los correos del almacén de destino.',
                'Deja el cuadro vacío para apagar ese aviso.',
            ],
        ],
        'chat-settings.*' => [
            'titulo' => 'Chat interno',
            'que' => 'Enciende o apaga el chat y elige quién lo usa.',
            'pasos' => ['El botón enciende o apaga para todos.', 'En la tabla marca a las personas que lo usan y guarda.'],
        ],
        'assistant-settings.*' => [
            'titulo' => 'Asistente de ayuda',
            'que' => 'Enciende o apaga el asistente con IA del botón ? y muestra lo que preguntan los usuarios.',
            'pasos' => [
                'El botón lo enciende o apaga para todos; necesita la clave de la API en el servidor.',
                'Revisa las preguntas sin respuesta para completar los manuales.',
            ],
        ],
        'cost-centers.*' => [
            'titulo' => 'Centros de costos',
            'que' => 'Almacenes y áreas a los que se asignan usuarios, equipos y movimientos.',
            'pasos' => ['Da de alta o edita el centro de costos.'],
        ],
        'vacation-policies.*' => [
            'titulo' => 'Tabla de vacaciones',
            'que' => 'Días de vacaciones por años de antigüedad.',
            'pasos' => ['Edita los días de cada rango; se acreditan solos en cada aniversario.'],
        ],
        'bulk-imports.*' => [
            'titulo' => 'Cargas masivas',
            'que' => 'Importa catálogos desde archivo.',
            'pasos' => ['Descarga la plantilla de la carga.', 'Llénala y súbela.'],
        ],
        'it-services.*' => [
            'titulo' => 'Servicios y tickets de Sistemas',
            'que' => 'Tickets que envían los usuarios y registro de soporte, equipos, internet, detectores, instalaciones y diseño.',
            'pasos' => [
                'Los tickets con novedades salen primero y se cuentan en el menú; ábrelos con «Editar». «Solo tickets de usuarios» filtra la lista.',
                'En un ticket, el solicitante ve el estado y los avances; no ve «Reparación o acción» ni «Evidencia o bloqueo».',
                'Abre «Registrar servicio» y captura un caso por fila.',
                'Si dejas la modalidad vacía: instalaciones queda Presencial, soporte Por confirmar y lo demás No aplica.',
                'Con «Avance» anotas lo que se hizo y en qué estado queda; se guarda la historia con fecha y persona.',
                '«Completar» lo marca Resuelto con fecha de hoy. Para otra fecha, usa «Avance» y «Marcar resuelto».',
                'Para corregir datos o reabrirlo, usa «Editar».',
            ],
        ],
        'detector-failures.*' => [
            'titulo' => 'Atención de detectores',
            'que' => 'Fallas y reparaciones de los detectores de gas por número de serie.',
            'pasos' => [
                'Captura una fila por falla, con la serie exacta y el mismo tipo de falla en cada visita.',
                'Con «Avance» anotas el seguimiento; «Completar» la marca Reparada con fecha de hoy.',
                'La reincidencia se marca sola: misma serie y misma falla después de haberse reparado.',
            ],
        ],
        'commitments.index' => [
            'titulo' => 'Compromisos',
            'que' => 'Compromisos de la reunión diaria. Ves los de tu área y los que tienes asignados.',
            'pasos' => [
                'Los recuadros de arriba filtran los rojos, los vencidos y los que no tienen fecha límite.',
                'Abre uno para leer su historia, anotar un avance o ponerle fecha límite.',
                'Completar lo pasa a verde con fecha de hoy.',
            ],
        ],
        'commitments.show' => [
            'titulo' => 'Compromiso',
            'que' => 'Avances capturados en el sistema y lo que dice la minuta.',
            'pasos' => [
                'Escribe el avance, cambia el semáforo si hace falta y pulsa Guardar.',
                'El administrador del área pone la fecha límite y a quién le toca; esa persona ya puede verlo y anotar avances.',
                'Los textos de la minuta no se editan aquí: llegan con el Excel de cada día.',
            ],
        ],
        'commitments.minutes|commitments.minute' => [
            'titulo' => 'Minutas',
            'que' => 'Resumen de cada reunión y los compromisos que se agregaron.',
            'pasos' => ['Abre una fecha para leerla.', 'El folio lleva al compromiso, con su semáforo de hoy.'],
        ],
        'commitments.import|commitments.preview' => [
            'titulo' => 'Cargar concentrado',
            'que' => 'Sube el Excel del día y descarga el que lleva los avances capturados aquí.',
            'pasos' => [
                'Elige el Excel más reciente y pulsa Revisar cambios: todavía no se guarda nada.',
                'Revisa los que cambiaron en los dos lados (se conserva el semáforo del sistema) y pulsa Cargar.',
                'Antes de hacer la siguiente minuta, descarga el Excel y úsalo como última minuta en ChatGPT.',
            ],
        ],
        'projects.*' => [
            'titulo' => 'Proyectos',
            'que' => 'Avance de cada proyecto según sus conceptos (departamentos, etapas, equipos…).',
            'pasos' => [
                'Crea el proyecto con «Nuevo proyecto», o súbelo desde el formato de autorización en Word con el correo de quien autoriza. Puedes anexar la justificación completa (Word o PDF).',
                'Con formato, queda «Por autorizar» hasta que esa persona firme desde su correo; si no lo autoriza, ábrelo para cargar el formato corregido.',
                'Agrega sus conceptos con lo hecho y el total; el avance se calcula solo.',
                'Para actualizar, cambia lo hecho o el total y pulsa Guardar.',
            ],
        ],
        'equipment-custodies.*' => [
            'titulo' => 'Resguardo de equipos',
            'que' => 'Equipos de cómputo y EPP entregados en resguardo.',
            'pasos' => [
                'Registra el resguardo con el correo del responsable y elige al trabajador de Personal: escribe parte de su nombre o su número.',
                'Si no está en Personal, deja vacío ese cuadro y captura sus datos a mano.',
                'El correo se puede elegir del directorio: escribe un nombre o correo en ese cuadro.',
                'Le llega un enlace para firmar desde el celular.',
                'Si no le llegó o lo registraste sin correo, pulsa el sobre en su renglón, revisa el correo y envíalo.',
                'Si firma en papel, abre el resguardo, imprímelo y sube el escaneado con la flecha hacia arriba.',
            ],
        ],
        'tailscale.*' => [
            'titulo' => 'Red Tailscale',
            'que' => 'Equipos de la red privada y sus subredes; primero los que están fuera de línea.',
            'pasos' => ['Consulta el estado de cada equipo.'],
        ],
        'starlink.*' => [
            'titulo' => 'Monitoreo Starlink',
            'que' => 'Estado de cada antena; el agente del sitio reporta cada 5 minutos.',
            'pasos' => ['Si una antena deja de reportar, el enlace está caído o la PC del sitio está apagada.'],
        ],
        'it-consumables.*' => [
            'titulo' => 'Consumibles de impresión',
            'que' => 'Existencia de tóner, cartuchos y cintas, y a qué departamento se entregan.',
            'pasos' => ['Registra entradas y entregas.'],
        ],
        'audit-logs.*' => [
            'titulo' => 'Bitácora del sistema',
            'que' => 'Altas, cambios, bajas y accesos por usuario.',
            'pasos' => ['Filtra por usuario, acción o fecha.'],
        ],
        'records.*' => [
            'titulo' => 'Eliminar registros',
            'que' => 'Permiso especial del superadministrador.',
            'pasos' => ['Elige la tabla, revisa el registro y confirma.', 'Lo eliminado no se recupera.'],
        ],
    ],
];
