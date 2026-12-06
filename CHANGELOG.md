## Galería visual de imágenes sin cambio de versión (0.6.8)

- Selector con miniaturas, búsqueda, ampliación y confirmación para imágenes locales del sitio en editores nativo e importado.
- Inserción de imagen importada tras elegir el recurso; cancelar no añade elementos.
- Diálogo accesible en móvil y escritorio, compatible con el panel de herramientas y Escape.

## Vista previa de iconos sin cambio de versión (0.6.8)

- Conserva los glifos Unicode de CSS al serializar la vista previa aislada con JS, evitando mostrar entidades numéricas en lugar de iconos sociales.
- Regresión de fuentes locales, Unicode, sanitización y guardado importado.

## QA y usabilidad sin cambio de versión (0.6.8)

- Herramientas móviles con foco de teclado contenido, cierre con Escape y estado accesible coherente al cambiar a escritorio.
- Guardado con botón ocupado y supresión de envíos repetidos durante la misma solicitud, conservando ediciones posteriores.
- Pruebas de teclado, móvil y guardado lento junto con regresiones existentes.

## Correcciones de seguridad sin cambio de versión (0.6.8)

- Límite persistente y concurrente de acceso por IP, cuenta e IP/cuenta; las cookies nuevas no reinician el contador. Respuesta 429 y Retry-After, sin confiar en X-Forwarded-For. Contadores privados acotados y sin direcciones ni correos en texto claro.
- Regeneración de sesión y token CSRF al acceder; verificación de contraseña equivalente para cuentas inexistentes.
- Lectura y escritura de imágenes, importaciones y código de borrador rechazan enlaces simbólicos en componentes intermedios del almacenamiento privado.
- Pruebas de regresión de seguridad con datos sintéticos; no modifican webs de clientes.

# Correcciones de UX — v0.6.8

- Lienzo primero en móvil, herramientas plegables y burbuja sin solapamientos.
- Recuperación guiada con descarga, comparación y confirmación antes de guardar.
- Chat listo para escribir desde la primera apertura, con protección de reenvíos.
- Entrada Editar página unificada y acciones táctiles ampliadas.

# Burbuja de chat y autorización — v0.6.8

- Chat flotante inferior derecho, ventana compacta y escritura inferior.
- Oculto sin proveedor/key/modelo activo y autorización explícita del usuario/sitio.
- Ruta directa bloqueada y retirada de la burbuja al revocar el acceso.
- Sin cambios en webs públicas ni migraciones.

# Chat conversacional — v0.6.8

- Conversaciones privadas por usuario y sitio, historial y respuestas sin cambios obligatorios.
- Panel lateral en los editores y ajustes sucesivos de propuestas pendientes.
- Contexto reciente limitado, consentimiento por envío, cuotas y auditoría existentes.
- Sin cambios en las webs públicas ni migraciones de tablas.

# Módulo IA y revisión — v0.6.8

- Proveedores OpenAI, Claude y Gemini con claves cifradas y permisos/cuotas por sitio y usuario.
- Propuestas acotadas a archivos seleccionados, saneamiento y validación JavaScript en PHP.
- Aplicación y deshacer en borradores, revisión de versiones exactas y auditoría de ediciones.
- No cambia automáticamente ninguna web pública ni requiere migraciones de tablas.

# Reparación de publicación — v0.6.8 (sin incremento de versión)

- Formularios de contacto conservados como controles inactivos en edición y activados al exportar solo para servicios admitidos.
- Runtime de contacto con validación, envío explícito y mensajes de éxito/error que dependen de la respuesta real.
- Iconos Font Awesome 6.5.1 locales con licencia y fuentes incluidas en el paquete, sin sustituciones incompletas.
- Variantes de logo claras/oscuras y logo blanco del pie conservados.

# v0.6.8 — 2026-11-26

- Corregida la falsa detección de cambios simultáneos al renombrar sitios cuyos nombres están almacenados en latin1 y se leen mediante una conexión UTF-8.
- Comparación binaria tras convertir ambos operandos a UTF-8; se mantienen CSRF, token de estado y protección de concurrencia.
- Pruebas de SQL en tablas temporales utf8mb4 y latin1 con nombres que contienen guiones largos y acentos. Sin migración de tablas.

# v0.6.7 — 2026-11-25

- Centro de publicación: el superadministrador elige proyecto activo y dominio verificado, sin vincular cada copia manualmente en el hosting.
- Selector de proyecto y destino también en la revisión de publicación. Se mantienen confirmación, respaldo y detección de cambios posteriores.
- Cambiar nombre desde el panel y la gestión de cada proyecto, con validación de texto y protección contra cambios simultáneos.
- Nuevos recursos solo en espacios aprobados y sin colisionar con archivos ajenos; registro privado de archivos publicados para futuras revisiones. Los destinos históricos permanecen disponibles para recuperación.
- Sin migraciones SQL ni publicación automática de sitios.

# v0.6.6 — 2026-11-25

- Interlineado admite coma y punto decimal, sin validación entera que bloquee el guardado.
- El inspector muestra el factor real a partir del estilo calculado, incluidos valores heredados o expresados en px. Seleccionar no añade estilos locales.
- Entradas incompletas o inválidas no cambian el último valor; vaciar el campo recupera el estilo original.
- Diez regresiones nuevas del editor: 71 comprobaciones de navegador satisfactorias. Sin migración ni cambios de contenido.

# v0.6.5 — 2026-11-25

- Revisar y publicar separa compilación privada de publicación en un dominio verificado.
- Confirmación por dominio, resumen de reemplazos, archivos nuevos y advertencias.
- Registro privado por proyecto, respaldo verificado y recuperación con confirmación.
- Sitio en línea permite abrir la web actual y crear una copia editable desde archivos públicos explícitamente verificados.
- Destinos vinculados al proyecto y lista exacta de archivos; sin destinos recibidos del navegador ni cambios de hosting o SQL del sitio público.
- Integra los ajustes de movimiento ya probados localmente. Sin migración SQL.

## Usabilidad del editor

- Secciones completas se reordenan como hermanas, sin anidarse accidentalmente al soltarlas sobre un texto.
- Soltar fuera de un destino válido conserva la posición y los márgenes originales.
- Cancelar con Escape o perder la captura del puntero retira los eventos del gesto; desaparecen las guías y la línea de destino obsoleta.
- Filas del creador se insertan antes o después del grupo completo de destino.
- Seis regresiones adicionales de navegador, además de la suite de vista previa. Incluido en esta revisión.

# v0.6.4 — 2026-11-24

- Logos con variantes explícitas estables frente a scripts de tema heredados.
- Recursos privados insertados por JavaScript resueltos dentro del sandbox, sin solicitudes autenticadas desde el iframe.
- Navegación entre páginas conserva anclas y las valida contra la lista de páginas adjuntas.
- Vista previa con el tamaño móvil o tableta elegido en el editor.
- HTML de componentes expandido bajo demanda para reducir imágenes duplicadas.
- Pruebas de regresión PHP y navegador. Sin migración SQL.

## v0.6.3 — 2026-10-29

- Borrar borrador desde panel y gestión del proyecto, con pantalla nominativa y confirmación obligatoria en servidor.
- Papelera recuperable de proyectos sin publicación; restauración también confirmada.
- Permiso exclusivo superadministrador, CSRF, token de estado y bloqueo compartido con publicación.
- Proyectos en papelera bloqueados para edición, recursos y publicación; datos y archivos conservados.
- Sin migración SQL ni eliminación de contenido real durante las pruebas.

## v0.6.2 — 2026-10-29

- Agrupación de eventos de puntero por frame; cache de alineación limitado e invalidado al desplazar/redimensionar la vista. Un gesto conserva un solo commit.
- Proporciones de columnas calculadas desde las medidas iniciales, sin acumulación de redondeo por cada evento.
- Una serialización HTML por cambio en el editor importado, reutilizada para recuperación local.
- Menú exportado cierra al seguir un enlace, pulsar Escape o pulsar fuera; Escape devuelve el foco.
- Saneador conserva favicons bitmap locales reconocidos sin permitir SVG ni iconos remotos.
- Sin migraciones, credenciales ni cambios generales del hosting. La propuesta de contenido herUX se entrega aparte, fuera de los paquetes de software.

## v0.6.1 — 2026-10-23

- Guías, cuadrícula, contorno de sección y destinos de columna visibles únicamente al arrastrar o redimensionar.
- Selección y escritura sin cuadrícula permanente; control «Guías al mover» conserva la opción de desactivarlas.
- Escape cancela un gesto y oculta las guías sin alterar el bloque.
- Mismo comportamiento en creador nativo y copias HTML; sin cambios de datos o esquema.

## v0.6.0 — 2026-10-22

- Cuadrícula por contenedor de 12 columnas y guías horizontales, ajuste, zoom y capas exclusivas de edición.
- Arrastre con fantasma entre columnas/secciones y redimensionamiento responsive de bloques/imágenes; divisores proporcionales.
- Toolbar de texto enriquecido saneado, nuevos diseños de una a cuatro columnas, tarjetas/galería independientes y fondos.
- Cabecera/pie con tipografía, alturas, fondos y enlaces sociales visuales; respeto de plantillas y excepciones de página.
- Autoguardado con versiones/hashes, recuperación local con conflicto seguro, teclado e historial por gesto.
- Navegación interna de vista JS aislada restringida a páginas de la copia; compatibilidad anterior y permisos conservados.
- Sin migraciones SQL ni cambios de hosting; documentación/manual y pruebas sintéticas ampliadas.

## v0.5.2 — 2026-10-22

- Pestañas compartidas entre creador y editor importado; selección contextual, estructura, imágenes, columnas receptoras y Ctrl/Cmd+S.
- Vista JS clásica aislada de origen opaco con recursos de la copia y almacenamiento efímero; conserva orden de scripts en nuevas importaciones.
- Iconos locales, variantes de logo claro/oscuro y exportación de variantes con runtime propio.
- Sin migración SQL ni cambios del hosting; fuente y paquetes revisados.

## v0.5.1 — 2026-10-22

- Editor visual para copias HTML, movimiento de texto en flujo, estilos, imágenes y recuperación.
- Conversión estática de CSS modular y cabecera/pie, sin ejecutar scripts de origen; componentes excluidos de la lista de páginas.
- Corrección de falso positivo CSS scroll-behavior; recursos relativos preservados al guardar y exportar.
- Enlace directo inventario → borrador independiente y apertura del editor correspondiente.
- Temas nativos claro/oscuro/sistema, runtime ligero de exportación y plantillas HTML completas de cabecera/pie.
- Rombo negro propio como logo/favicon; estado de guardado compacto en la barra.
- Conflictos de edición HTML/cabecera/pie protegidos por hash y bloqueo. Sin migraciones SQL.

## v0.5.0 — 2026-10-22

- Embeds reales responsivos en lienzo, preview y exportación; normalización segura de YouTube e iframe pegado.
- Catálogo reversible de páginas, duplicación, título y orden, ocultación, archivo, papelera y restauración; historial de página y diseño global.
- Raíces de lectura explícitas y canonizadas, separadas del destino de importación. Exclusión de fuentes privadas y administrativas.
- IDs de bloques, títulos/botones/formulario por correo, columnas proporcionales, bordes, alineación y teclado.
- Controles globales ampliados, botón de cabecera, enlaces sociales, visibilidad responsive y excepciones de página.
- Recuperación de borrador de pestaña y rechazo de cambios de código concurrentes. Esquema SQL intacto.

# v0.4.2

Se conserva la arquitectura y funcionalidad anterior. Se recuperaron los componentes faltantes del parche local (sin secretos), se implementaron importación privada por carpeta/ZIP, modo HTML editable, filas flexibles, formato por bloque, controles globales ampliados, menú ordenable, favicon y enlaces de imágenes. Se añadieron control central de permisos, recuperación de código avanzado y protección contra guardados globales obsoletos.

Corregidos: inicialización temprana del historial, selección que impedía doble clic, selector de destinos de botones no expuesto, raíz implícita de inventario, copia de symlinks de medios y divergencia del compilador heredado de una página.

No hay cambio de esquema ni despliegue automático. MANIFEST.json identifica archivos y hashes.

Las sesiones de v0.5.0 se guardan exclusivamente en storage/sessions de LandiCy (0700). No se copian sesiones del hosting compartido. Tras actualizar, las cuentas deben iniciar sesión de nuevo una vez; sus proyectos y borradores permanecen intactos. No se cambia la configuración general de PHP ni del hosting.
