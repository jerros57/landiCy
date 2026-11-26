# Actualización v0.6.3 → v0.6.7

Verificar rutas canónicas, dominio, base exclusiva y hashes anteriores. Preparar respaldo privado cifrado recuperable y comprobar rollback. Aplicar los cinco update_files de MANIFEST.json. Instalar sandbox-preview.js antes de ScriptPreview.php, seguido de imported-editor.js y Views.php, con index.php al final.

Guardar la fuente correspondiente en landicy-private/source-packages/LandiCy_codigo_fuente_v0.6.5_AGPL.zip. La ruta source-download sirve ese archivo fijo. Conservar configuración, almacenamiento y tablas existentes. Esta actualización no requiere migraciones.

Comprobar la vista previa desde el editor, logos en ambos temas, móvil/tableta y navegación entre páginas con sección. Para logos que deben conservar el mismo bitmap, asignar esa ruta a data-lcy-light-src y data-lcy-dark-src en el borrador. El informe de esta entrega describe el ajuste del footer privado de herUX.

## Publicación directa

Configurar privadamente publish-targets.php siguiendo publish-targets.example.php: proyecto, dominio, raíz canónica y lista exacta de archivos exclusivos. source_files contiene solo los archivos públicos verificados para crear una copia del sitio actual; no se recorre toda la raíz compartida. El nombre del dominio en un proyecto no habilita escritura. No incluir configuración real de destinos en Git ni paquetes. Las incorporaciones de rutas requieren verificar y ampliar la lista explícitamente.

En el proyecto abrir Revisar y publicar: solo compilar ZIP conserva el dominio. Publicar en dominio muestra archivos, destino y avisos; exige checkbox y escribir el dominio exacto. Revisiones válidas durante 30 minutos, ligadas a usuario/proyecto y hashes del paquete, destino y web actual. Sitio en línea ofrece enlaces, copias privadas e historial de recuperación. No publica automáticamente por abrir la pantalla.

## Elección de proyecto y nombres (v0.6.7)

El superadministrador abre Publicar un proyecto… desde el panel, selecciona un proyecto activo y un dominio verificado y revisa los archivos antes de confirmar. Los administradores secundarios no pueden publicar ni cambiar nombres de proyectos. Cambiar nombre está disponible en cada tarjeta y dentro del proyecto; modifica su identificación en el panel, no su URL o contenido de cabecera.

La configuración privada conserva los destinos históricos. Para un dominio compartido seleccionable puede añadirse un destino nuevo con site_id=0 y selectable=true, reutilizando exclusivamente su raíz y rutas ya verificadas. new_file_prefixes admite nuevas rutas de recursos solo en carpetas previamente aprobadas; allow_new_pages permite nuevas páginas HTML raíz y allow_new_media nuevos archivos de biblioteca con nombre hexadecimal generado por LandiCy. Ninguno permite sobrescribir archivos preexistentes ajenos. No añadir prefijos de otras webs o del panel.
