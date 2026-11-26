# Pruebas v0.6.6

v064.php comprueba que el documento principal incrusta su logo y que el modelo de componentes conserva referencias privadas sin duplicar imágenes. ui-preview.cjs comprueba logos, fuentes, proxy, componentes, anclas, móvil/tableta y aislamiento usando los módulos reales del editor y fixtures privados.

El informe de implementación registra los resultados ejecutados, los hashes de paquetes, respaldo y comprobaciones posteriores. Las capturas de prueba y recursos privados no se incluyen en el código fuente distribuido.

## Usabilidad — 2026-11-25

61 comprobaciones de ui-canvas.cjs con gestos reales de ratón en Edge sobre fixtures PHP sintéticos: creador e importados, columnas, secciones, tamaños, edición, autoguardado, conflictos, recuperación, móvil, deshacer/rehacer y cancelación repetida. Sin errores JavaScript. También 23 comprobaciones de ui-preview.cjs, 8 estáticas y sintaxis de 14 JS/CJS. No se ejecutaron PHP/MySQL ni despliegues en esta revisión de movimiento; las pruebas PHP de v0.6.5 constan en su informe previo.

El cambio de zoom se verifica como preferencia; no se certifica aquí el arrastre automatizado a 75 %, ya que Edge/Playwright devuelve coordenadas de iframe distintas de la captura al usar CSS zoom. Las pruebas de arrastre se ejecutan a escala normal.

## Interlineado v0.6.6

ui-canvas.cjs: 71 comprobaciones satisfactorias en Edge con eventos reales y fixtures PHP sintéticos. Incluye coma/punto decimal, estilos heredados, valores px, entrada incompleta/inválida, recuperación del estilo original y validación del formulario. Sin errores JavaScript. Los cambios PHP de esta revisión se limitan a versión y claves de caché; requieren validación de sintaxis antes de instalar.
