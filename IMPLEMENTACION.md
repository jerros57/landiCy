# LandiCy v0.6.7

ScriptPreview conserva los recursos HTML del snapshot sin duplicar sus bitmaps y sandbox-preview.js expande los componentes y CSS locales bajo demanda. El resolvedor comprueba origen, acción e ID en URLs del proxy privado. Las variantes explícitas del logo se aplican al cambiar el tema y después de mutaciones heredadas.

La navegación envía al editor una página adjunta y su fragmento. El editor valida fuente del mensaje, origen opaco y pertenencia de la página antes de cambiar el iframe. La apertura de la vista previa respeta el tamaño elegido.

Se conserva sandbox allow-scripts con origen opaco, CSP con nonce, imágenes/fuentes data y bloqueo de red, formularios y frames. Los cambios se prueban con v064.php y ui-preview.cjs, además de las regresiones existentes.

## Revisión local de movimiento — 2026-11-25

Canvas normaliza el destino de secciones al nivel de sus hermanos y rechaza destinos internos o inválidos. Los adaptadores diferencian las filas completas del creador y los bloques individuales. Las filas se insertan respecto al grupo completo de destino. Un drop inválido no añade márgenes. La limpieza del gesto también se ejecuta con Escape, pointercancel y lostpointercapture. ui-canvas.cjs añade regresiones para estructura, historial y cancelaciones repetidas.

Esta corrección queda en Git local y pendiente de instalación; no se modificaron hosting, datos ni borradores reales en esta revisión. Los paquetes v0.6.5 ya instalados pertenecen a la revisión anterior y no incluyen estos ajustes nuevos.

## Publicación verificada

Deployment aplica una lista explícita de archivos, con revisión privada inmutable, hashes de origen y destino, confirmación nominativa, bloqueo global de publicaciones, respaldo previo comprobado, sustitución atómica por archivo y rollback de cambios parciales. No interpreta rutas o dominios del formulario como destinos. PublicationUI exige superadministrador, CSRF y permisos del proyecto. Builder usa deployment-builds para revisar sin sobrescribir el ZIP compilado anterior. Sitio en línea crea copias mediante Importer::prepareSelectedDirectory, sin recorrer una raíz compartida.

Límites: instalación por archivo, no transacción de todo el sitio. Conserva recursos públicos antiguos; no elimina rutas que el nuevo paquete deja de usar. No reproduce backend ni ejecuta scripts originales no aprobados. El respaldo abarca todos los archivos afectados, no servicios externos o SQL del sitio público. Nuevas rutas requieren autorización explícita en la configuración privada.

## Interlineado v0.6.6

El control importado usa inputMode decimal y normaliza coma o punto a un multiplicador CSS válido. Lee line-height/font-size calculados sin modificar el nodo al seleccionarlo. Rechaza valores incompletos, no finitos o fuera de 0–10 (extremo 0 excluido), conserva el último estilo válido y permite retirar la excepción local vaciando el campo.

## Proyecto elegible y nombre (v0.6.7)

PublicationDestinations conserva todas las claves de destino para revisiones y recuperación anteriores, y presenta dominios únicos para elegir un proyecto. Deployment mantiene las comprobaciones de hashes y registra rutas publicadas en publication-ownership, por raíz y dominio, para permitir revisarlas desde otro proyecto. Una ruta nueva necesita permiso explícito de carpeta/página/imagen y ausencia de colisión; nunca se recorre ni reemplaza toda la raíz.

SiteIdentity valida nombres Unicode de 2–120 caracteres y bloquea controles. La escritura SQL es parametrizada y condicional al nombre anterior, con token de estado, bloqueo de proyecto y CSRF. No cambia slug, dominio, páginas, cabeceras o publicaciones.
