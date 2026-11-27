# IA, revisión y auditoría de LandiCy

La instalación conserva la versión 0.6.8 y agrega el módulo opcional ai-module-1. No hay migraciones de tablas.

## Activación

1. Como superadministrador, abrir **Tus sitios → Configurar IA**.
2. Elegir OpenAI, Claude o Gemini, introducir una API key y el identificador exacto de un modelo disponible en esa cuenta. No se deduce un modelo ni se realiza una llamada al guardar. Habilitar el proveedor y establecer el máximo de tokens de salida.
3. En la misma pantalla habilitar los sitios y usuarios asignados que pueden consumir IA. Cada usuario tiene un límite de 1 a 100 solicitudes al día por sitio (UTC). Los intentos fallidos también cuentan. El límite no es un presupuesto monetario: configurar además los límites del proveedor.
4. Los editores abren **Proyecto → IA y revisión**, seleccionan hasta 8 archivos, describen un cambio y confirman qué archivos se enviarán al proveedor. Solo se envían la solicitud y esos archivos; no se envían toda la base, claves ni historial de otros sitios.

Requiere PHP con cURL, sodium, mbstring, DOM y PDO ya usados por la aplicación. Peast 1.18.3, incluido bajo licencia BSD-3-Clause, valida JavaScript sin ejecutarlo ni instalar Node en el hosting. No se necesitan procesos de IA residentes ni herramientas de shell para el agente.

## Edición

El agente recibe `landicy-private/ai/SKILL.md` como instrucciones del sistema. Es un contrato de contexto; el servidor impone aparte la lista de archivos seleccionados, límites de tamaño, permisos, formato, validación y versiones. No tiene herramientas para ejecutar shell, PHP, SQL, publicar ni leer archivos arbitrarios.

Puede proponer cambios en HTML/CSS importado, incluido index y los componentes de cabecera/pie; bloques nativos en JSON; plantillas y fragmentos nativos; CSS y JavaScript personalizados. Los scripts originales importados siguen siendo fuentes inactivas: el agente implementa el comportamiento pedido en `code/js/custom.js`, que se publica después del runtime. El núcleo de LandiCy no es editable mediante el agente.

Las propuestas muestran el contenido anterior y el resultante saneado, autor, fecha, proveedor, modelo y uso de tokens comunicado por la API. La vista previa de la propuesta no ejecuta scripts ni envía formularios. Tras aceptar, la vista previa JS existente de las páginas importadas ejecuta el JavaScript personalizado en su sandbox opaco y sin conexiones externas. En páginas nativas la vista previa sigue siendo estática; probar el JavaScript publicado en una copia aislada antes de la confirmación final.

La validez sintáctica no garantiza que un diseño o comportamiento sea correcto. El editor debe revisar los cambios. El HTML/CSS conserva los filtros existentes, por lo que recursos y construcciones no admitidos pueden ser eliminados; las diferencias muestran el resultado real. JavaScript válido puede cambiar el comportamiento de la web pública y requiere revisión humana.

Las propuestas conservan el contenido previo para preparar un deshacer revisable. Si los archivos cambiaron después, el deshacer se detiene para no sobrescribir ediciones. Los cambios nativos conservan versiones y autor en revisions. Una propuesta no puede aplicarse dos veces ni reutilizarse en otro sitio.

## Aprobación y publicación

El editor envía la versión guardada al superadministrador. La solicitud aparece en el panel del sitio. El superadministrador puede aprobar esa versión exacta o pedir cambios con un comentario.

Se calcula una huella de páginas, versiones, metadatos del sitio, tema, archivos importados, código y medios. Si cambia cualquier recurso, la aprobación deja de servir. Tanto la compilación como la publicación directa comprueban esa huella para los sitios sujetos al flujo de revisión. La confirmación final del dominio sigue siendo una operación separada; aprobar el contenido no publica automáticamente.

Los sitios sin cambios IA ni solicitud de revisión conservan el flujo previo, reservado al superadministrador. Tras aplicar IA o solicitar revisión, el sitio queda sujeto a aprobación de versiones exactas. Los administradores secundarios conservan edición de sus sitios asignados; la aprobación/publicación corresponde al superadministrador, siguiendo los permisos existentes.

## Auditoría y secretos

`IA y revisión → Auditoría` muestra fecha UTC, usuario, rol, acción y hashes de los recursos modificados. Se registran ediciones manuales, solicitudes/propuestas IA, aplicación/deshacer, envíos a revisión, aprobación/rechazo y operaciones de publicación. Se registra el inicio antes de modificar y el resultado al finalizar. Las propuestas privadas conservan solicitud y diferencias; la auditoría enlaza sus identificadores.

La cadena HMAC permite detectar alteraciones de entradas, pero no sustituye almacenamiento externo inmutable ni evita que un operador con acceso total elimine un registro completo. Mantener respaldos externos si se requiere retención probatoria. El registro se conserva en un archivo privado; instalaciones con mucho autoguardado deberán vigilar su crecimiento y planificar archivado.

Las claves se cifran con sodium y una clave maestra aleatoria en almacenamiento privado (`storage/ai`), con permisos 0700/0600 en Linux. No se devuelven a la interfaz ni a los modelos. No se guardan respuestas de error crudas del proveedor. Las exportaciones públicas y los ZIP de fuente/actualización excluyen almacenamiento, configuración real, sesiones y credenciales. Respaldar la clave maestra junto con la configuración cifrada en una copia privada cifrada: perderla impide recuperar las claves.

El envío exige consentimiento explícito para los archivos seleccionados. Se rechazan las claves guardadas y algunos patrones de credenciales detectables en la solicitud/contexto/respuesta; esto no sustituye revisar que el contenido seleccionado sea apto para compartir con el proveedor.

## Pruebas y operación

`tests/ai.php` prueba cifrado, cuotas, proveedores mediante respuestas sintéticas, validadores, límites de rutas e integridad. `tests/ui-ai.cjs` recorre el flujo sobre una copia privada con cuentas sintéticas. `tests/ai-workflow.php` exige explícitamente una base SQLite sintética y prueba revisiones, entidades HTML y aprobaciones.

La integración con APIs reales necesita una clave, modelo y saldo válidos del propietario. Las pruebas de desarrollo no consumen APIs ni envían contenido real. Una cuenta de ChatGPT, Claude o Gemini de uso personal no implica que haya saldo para su API.

Contratos consultados: [OpenAI Responses](https://developers.openai.com/api/reference/resources/responses/methods/create), [Claude Messages](https://platform.claude.com/docs/en/api/messages/create), [Gemini generateContent](https://aistudio.google.com/api-reference/generate-content). Endpoints HTTPS fijos, sin redirecciones y con verificación TLS.

## Chat conversacional integrado

Desde el proyecto o IA y revisión se puede abrir **Chat IA**. En los editores visuales nativo/importado aparece también un botón Chat IA que abre un panel lateral sin abandonar el lienzo. Guarda antes los cambios del editor. El chat y el editor tienen formularios independientes; aceptar una propuesta se hace en su revisión y después hay que recargar el editor para ver el borrador nuevo. Las comprobaciones existentes de versiones evitan sobrescribirlo desde un lienzo antiguo.

Cada conversación pertenece a un usuario y sitio, persiste al cerrar/reabrir y permite respuestas informativas sin generar cambios. En el siguiente mensaje se conservan proveedor y selección de archivos, y se envían hasta 20 mensajes recientes / 40 KB junto al contexto de hasta 8 archivos / 180 KB. Cada envío pide consentimiento; al cambiar de proveedor, esa conversación reciente también se envía al proveedor elegido. El historial completo queda privado en LandiCy, no en una conversación remota del proveedor.

Si una propuesta anterior sigue pendiente y corresponde al borrador actual, su contenido se usa como punto de partida para ajustes posteriores, conservando sus otros cambios en los archivos seleccionados. La propuesta nueva se calcula contra el borrador real para que pueda aplicarse una vez. Si el borrador cambió, el contexto usa el estado actual y avisa al modelo de que la propuesta anterior está obsoleta. Los archivos excluidos de la nueva selección no se envían ni se incorporan a la nueva propuesta. Las propuestas anteriores se conservan en el historial.

Límites: 50 intercambios por conversación y 100 conversaciones por usuario/sitio. El contexto de API es reciente, no memoria ilimitada. Las cuotas diarias existentes se comparten con las solicitudes de IA anteriores; errores de proveedor también consumen un intento. Las respuestas de error no exponen diagnósticos crudos ni claves. La conversación no aplica ni publica cambios: cada respuesta con cambios enlaza a las diferencias, aceptación al borrador, revisión del superadministrador y confirmación de publicación existentes.

El chat solo se instala en el administrador de LandiCy. No agrega un bot de atención a visitantes a las páginas públicas ni añade scripts a sus exportaciones. Las pruebas de conversación y navegador usan transportes simulados y datos sintéticos, sin consumo real de APIs.

## Burbuja de chat y activación administrativa

El acceso principal es una burbuja fija en la esquina inferior derecha, con ventana compacta, cabecera LandiCy, mensajes y cuadro de escritura inferior. Está disponible en las páginas del proyecto y los editores nativo/importado que tengan contexto de sitio. El panel general sin un sitio seleccionado no muestra una burbuja asociada a otro proyecto.

Solo se renderiza si concurren todas estas condiciones: usuario autenticado y asignado al sitio; IA habilitada para ese sitio y usuario por el superadministrador; al menos un proveedor admitido habilitado con API key no vacía y modelo configurado. El superadministrador también debe estar autorizado en los permisos IA del sitio. Guardar una clave sin habilitar el proveedor y el acceso del usuario/sitio no basta. No se comprueba el saldo o la validez remota de una clave haciendo una llamada automática: el primer envío real depende del proveedor.

Sin esas condiciones se ocultan la burbuja y los enlaces de entrada al chat, y la ruta directa rechaza GET/POST con 403, conservando las conversaciones previas. Antes de abrir la ventana se vuelve a comprobar el acceso. Mientras la página está visible se revisa cada 30 segundos y al recuperar el foco: si se revoca el permiso, se desactiva el proveedor o se quita la clave, la burbuja y ventana se retiran. Después de habilitar IA en una página que no la tenía, recargar esa página para que aparezca.

Las claves no se incluyen en atributos HTML, JavaScript ni respuestas de estado. La ruta de comprobación solo devuelve un booleano. Los controles de envío, propuestas, aprobación y auditoría siguen en el servidor. Esta presentación pertenece al administrador de LandiCy y no modifica las webs públicas.

## Correcciones de UX del editor

El editor móvil prioriza el lienzo. Ajustes del lienzo permanece plegado inicialmente; Herramientas abre un panel inferior y Volver al lienzo lo cierra. La barra inferior conserva Revisión y un espacio reservado para la burbuja IA, sin cubrir los controles de vista. Los botones de sesión y cierre tienen áreas táctiles mayores y los controles del lienzo aumentan con puntero táctil.

El proyecto ofrece una entrada principal Editar página, válida para páginas nativas e importadas. El código y la importación quedan en Herramientas avanzadas. La vista previa importada se denomina Vista previa; conserva el aislamiento y ejecución de scripts ya existentes en esa vista.

Los conflictos de versión devuelven 409/draft_conflict; los datos rechazados por validación usan 422/validation_error. El editor mantiene el contenido local y ofrece Descargar mis cambios, Ver versión guardada, Recargar conservando copia y Continuar editando. La descarga es JSON de contenido editable, sin CSRF, claves ni sesiones. Es un respaldo de consulta, no un importador automático adicional.

Tras recargar se puede recuperar la copia local en el lienzo. El autoguardado permanece desactivado y hay que revisar las diferencias y permitir expresamente el guardado. Se conservan los tokens de la versión recién cargada; no se reponen hashes/versiones antiguos ni se fuerza una escritura sobre cambios posteriores. Si el servidor cambia otra vez, el control de concurrencia vuelve a detener el guardado. No hay una fusión automática: guardar la copia revisada sustituye el contenido correspondiente y requiere decisión del editor. Si el navegador no puede guardar recuperación local, se bloquea la recarga guiada y se ofrece descargar primero.

El chat muestra el campo de escritura desde la primera apertura, cuando tiene autorización y proveedor activo. La conversación se crea al primer envío válido; un token de inicio impide que reenviar ese formulario cree otra conversación o cobre otra solicitud. Los permisos, consentimiento, cuotas, propuestas y auditoría se conservan.
