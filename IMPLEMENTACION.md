# LandiCy v0.6.4

ScriptPreview conserva los recursos HTML del snapshot sin duplicar sus bitmaps y sandbox-preview.js expande los componentes y CSS locales bajo demanda. El resolvedor comprueba origen, acción e ID en URLs del proxy privado. Las variantes explícitas del logo se aplican al cambiar el tema y después de mutaciones heredadas.

La navegación envía al editor una página adjunta y su fragmento. El editor valida fuente del mensaje, origen opaco y pertenencia de la página antes de cambiar el iframe. La apertura de la vista previa respeta el tamaño elegido.

Se conserva sandbox allow-scripts con origen opaco, CSP con nonce, imágenes/fuentes data y bloqueo de red, formularios y frames. Los cambios se prueban con v064.php y ui-preview.cjs, además de las regresiones existentes.

## Revisión local de movimiento — 2026-11-25

Canvas normaliza el destino de secciones al nivel de sus hermanos y rechaza destinos internos o inválidos. Los adaptadores diferencian las filas completas del creador y los bloques individuales. Las filas se insertan respecto al grupo completo de destino. Un drop inválido no añade márgenes. La limpieza del gesto también se ejecuta con Escape, pointercancel y lostpointercapture. ui-canvas.cjs añade regresiones para estructura, historial y cancelaciones repetidas.

Esta corrección queda en Git local y pendiente de instalación; no se modificaron hosting, datos ni borradores reales en esta revisión. Los paquetes v0.6.4 ya instalados pertenecen a la revisión anterior y no incluyen estos ajustes nuevos.
