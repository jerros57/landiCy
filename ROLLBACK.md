# Reversión de v0.6.4

Ejecutar rollback.php --verify-only del respaldo previo antes de --apply. El informe identifica su ruta. La reversión restaura únicamente los archivos de código reemplazados y, para esta instalación, el footer de la copia privada anterior. Rechaza cambios posteriores y comprueba el hash de configuración. No restaura tablas SQL.

El archivo cifrado de respaldo conserva la configuración y el almacenamiento anteriores. La reversión habitual de esta actualización conserva la configuración actual verificada y no requiere editar credenciales.
