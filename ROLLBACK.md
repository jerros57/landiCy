# Reversión de v0.6.5

Ejecutar rollback.php --verify-only del respaldo previo antes de --apply. El informe identifica su ruta. La reversión restaura únicamente los archivos de código reemplazados y, para esta instalación, el footer de la copia privada anterior. Rechaza cambios posteriores y comprueba el hash de configuración. No restaura tablas SQL.

El archivo cifrado de respaldo conserva la configuración y el almacenamiento anteriores. La reversión habitual de esta actualización conserva la configuración actual verificada y no requiere editar credenciales.

## Recuperar una publicación de un sitio

Sitio en línea → Publicaciones y recuperación → Restaurar versión anterior. Confirmar el dominio y checkbox. El registro y los archivos anteriores están en storage/publications/TOKEN/backup; plan.json registra hashes y archivos nuevos. Se restauran solo las rutas afectadas, sin borrar carpetas ni recursos ajenos. Un cambio posterior o respaldo corrupto detiene la recuperación. El borrador se conserva. No restaura bases de datos, configuración del servidor ni integraciones externas. Un proceso interrumpido queda como applying para recuperación desde la misma pantalla. No eliminar el historial mientras se necesite recuperación.
