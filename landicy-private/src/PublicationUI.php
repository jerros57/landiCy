<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
namespace LandiCy;
/** Publication screens stay in the administrator origin; customer scripts never run here. */
final class PublicationUI {
    public static function handle(string $action,array $site,array $user,bool $post):never {
        if($user['role']!=='superadmin'||!\can_publish($site)){http_response_code(403);exit('Solo el superadministrador puede aprobar publicaciones.');}
        $storage=\config()['storage'];$id=(int)$site['id'];$actor=(int)$user['id'];$targets=PublicationDestinations::all(\config());$choices=PublicationDestinations::choices($targets);
        if($action==='live-site'){
            Views::start('Sitio en línea',$user);self::back($id);
            echo '<section class="card"><h1>Sitio en línea</h1><p>Consulta la web pública y prepara cambios en una copia privada. Editar el borrador no cambia lo que ven los visitantes.</p>';
            if(!$choices)echo '<p class="notice">Todavía no hay un dominio de publicación verificado para este proyecto. Un responsable del hosting debe configurar su ruta y lista exclusiva de archivos antes de habilitar la publicación directa.</p>';
            foreach($choices as $key=>$target){echo '<h2>'.\e($target['domain']).'</h2><p><a class="button" target="_blank" rel="noopener noreferrer" href="https://'.\e($target['domain']).'/">Abrir web actual ↗</a> <a class="button primary" href="?action=edit&amp;id='.$id.'">Editar borrador de este proyecto</a></p>';
                if(!empty($target['source_files']))echo '<form method="post" action="?action=live-copy&amp;id='.$id.'">'.\csrf_field().'<input type="hidden" name="target" value="'.\e($key).'"><button>Crear otra copia editable de la web actual</button><p>Se copiarán únicamente sus archivos públicos verificados; el origen y tu borrador actual se conservan.</p></form>';
                echo '<p>Destino verificado con '.count($target['files']).' rutas base autorizadas. Los nuevos recursos permitidos se revisan antes de publicar. No cambia otros sitios, bases de datos, dominios ni configuración del hosting.</p>';}
            echo '<p><a class="button success" href="?action=publish-review&amp;id='.$id.'">Revisar y publicar cambios…</a></p></section><section class="card"><h2>Publicaciones y recuperación</h2>';
            $history=Deployment::history($storage,$id);if(!$history)echo '<p>Aún no hay publicaciones directas registradas. La web actual sigue en su estado original.</p>';
            foreach($history as $plan){echo '<p>'.\e($plan['created']).' · '.\e($plan['domain']).' · '.\e(['published'=>'Publicada','restored'=>'Restaurada','applying'=>'Interrumpida; revisar recuperación'][$plan['status']]??$plan['status']);if(in_array($plan['status'],['published','applying'],true))echo ' <a class="button" href="?action=deploy-rollback&amp;id='.$id.'&amp;token='.\e($plan['token']).'">Restaurar versión anterior…</a>';echo '</p>';}
            echo '</section>';Views::end();exit;
        }
        if($action==='live-copy'){
            if(!$post)throw new \RuntimeException('Confirma la creación de una copia.');$target=$targets[(string)($_POST['target']??'')]??null;if(!$target||empty($target['source_files']))throw new \RuntimeException('Origen no verificado.');
            $manifest=Importer::prepareSelectedDirectory($storage,$actor,$target['root'],$target['source_files']);
            $_SESSION['import-details'][$manifest['token']]=['name'=>substr($site['name'],0,80).' — copia actual','slug'=>substr($site['slug'],0,30).'-actual-'.bin2hex(random_bytes(4)),'domain'=>$target['domain'],'primary'=>'#a63892','accent'=>'#561451'];
            \go('import-review',['token'=>$manifest['token']]);
        }
        if($action==='deploy-rollback'){

            $token=(string)($_POST['token']??$_GET['token']??'');$plan=Deployment::read($storage,$token,$id);$target=$targets[$plan['target']]??null;if(!$target)throw new \RuntimeException('Destino ya no autorizado.');
            if($post){if(($_POST['confirm_restore']??'')!=='1')throw new \RuntimeException('Confirma la restauración.');$lock=DraftTrash::projectLock($storage,$id);Deployment::rollback($storage,$token,$id,$target,(string)($_POST['domain']??''));\message('Web anterior restaurada desde el respaldo. El borrador se conserva para seguir editando.');\go('live-site',['id'=>$id]);}
            Views::start('Restaurar web anterior',$user);self::back($id);echo '<section class="card narrow"><h1>¿Restaurar la web anterior?</h1><p>Se restaurarán únicamente los archivos de esta publicación de <strong>'.\e($plan['domain']).'</strong>. Si un archivo cambió después, la recuperación se detendrá para no sobrescribirlo.</p><p>El borrador de LandiCy se conserva; la restauración afecta lo que ven los visitantes.</p><form method="post">'.\csrf_field().'<input type="hidden" name="token" value="'.\e($token).'">';self::confirm($plan['domain'],'confirm_restore','Confirmo que quiero restaurar la versión anterior.');echo '<button class="danger">Restaurar web anterior</button></form></section>';Views::end();exit;
        }
        $lock=DraftTrash::projectLock($storage,$id);if(DraftTrash::contains($storage,$id))throw new \RuntimeException('Proyecto en la papelera.');
        // The final confirmation re-reads site metadata and recompiles, detecting stale reviews.
        $site=\site_or_404($id,$user);$pages=\query("SELECT * FROM pages WHERE site_id=? ORDER BY (slug = 'index') DESC, id ASC",[$id])->fetchAll();$pages=Pages::listing($pages,json_decode($site['theme_json'],true)?:[]);
        if($action==='deploy-confirm'){
            if(!$post||($_POST['confirm_live']??'')!=='1')throw new \RuntimeException('Debes revisar y confirmar antes de publicar.');
            $token=(string)($_POST['token']??'');$plan=Deployment::read($storage,$token,$id,$actor);$target=$targets[$plan['target']]??null;if(!$target)throw new \RuntimeException('Destino no autorizado.');
            ReviewWorkflow::assertPublishable($storage,$site,\query('SELECT * FROM pages WHERE site_id=? ORDER BY id',[$id])->fetchAll());
            $candidate=Builder::publishPages($site,$pages,$storage,true);
            $plan=Deployment::apply($storage,$token,$id,$actor,$target,(string)($_POST['domain']??''),$candidate);
            try{\db()->beginTransaction();foreach($pages as $p)\query('UPDATE pages SET published_json=?,published_version=? WHERE id=? AND site_id=?',[$p['draft_json'],$p['draft_version'],$p['id'],$id]);\db()->commit();}
            catch(\Throwable $e){if(\db()->inTransaction())\db()->rollBack();Deployment::rollback($storage,$token,$id,$target,$target['domain']);throw new \RuntimeException('No se pudo registrar la publicación. Se restauró la web anterior.',0,$e);}
            \message('Publicado en https://'.$target['domain'].'/. Respaldo verificado disponible en Sitio en línea → Publicaciones y recuperación.');\go('live-site',['id'=>$id]);
        }
        Views::start('Revisar publicación',$user);self::back($id);
        echo '<section class="card"><h1>Revisar y publicar</h1><p>Elige si quieres generar un ZIP o actualizar un dominio verificado. Ningún cambio en la web pública se aplica hasta la confirmación final.</p><form method="post" action="?action=publish&amp;id='.$id.'">'.\csrf_field().'<button>Solo compilar ZIP privado</button><p>Prepara los archivos para descargar. No cambia el dominio.</p></form></section>';
        if(!$choices){echo '<section class="card"><h2>Publicar en el dominio</h2><p>Falta verificar y configurar el destino de este proyecto. No se deduce una carpeta a partir del dominio ni se utiliza todo public_html.</p></section>';Views::end();exit;}
        $key=(string)($_GET['target']??array_key_first($choices));$target=$targets[$key]??null;if(!$target)throw new \RuntimeException('Destino no autorizado.');
        self::picker($id,$key);
        $candidate=Builder::publishPages($site,$pages,$storage,true);$plan=Deployment::prepare($storage,$id,$actor,$key,$target,$candidate,array_column($pages,'draft_version','id'));
        echo '<section class="card"><h2>Publicar en '.\e($target['domain']).'</h2><p>Destino: <code>'.\e($target['root']).'</code>. Proyecto: <strong>'.\e($site['name']).'</strong> · '.count($pages).' páginas.</p><p><a class="button" target="_blank" rel="noopener noreferrer" href="https://'.\e($target['domain']).'/">Ver web actual ↗</a> <a class="button" target="_blank" rel="noopener noreferrer" href="?action=preview&amp;id='.$id.'">Revisar borrador</a></p><ul><li>Los visitantes verán esta versión al confirmar.</li><li>Se crea y comprueba un respaldo privado de cada archivo afectado antes de escribir.</li><li>No se borran archivos ajenos al paquete ni se modifican bases de datos del sitio, PHP o configuración del servidor.</li><li>El contenido estático conserva el modo oscuro y el runtime de LandiCy. Formularios, scripts externos e integraciones del sitio original requieren revisión separada.</li><li>La revisión caduca en 30 minutos. Si el borrador o la web cambian, debes revisar de nuevo.</li><li>La instalación usa sustitución atómica por archivo; durante unos instantes puede haber recursos de ambas versiones. Las cachés externas pueden tardar en actualizarse.</li></ul>';
        foreach($pages as $entry){$file=$candidate.'/'.($entry['slug']==='index'?'index.html':$entry['slug'].'.html');$html=(string)file_get_contents($file);if(preg_match_all('~data-lcy-form-endpoint="([^"]+)"~',$html,$endpoints))foreach(array_unique($endpoints[1]) as $endpoint)if(PublicForms::endpoint(html_entity_decode($endpoint,ENT_QUOTES,'UTF-8'))!=='')echo '<p class="notice">Formulario activo en '.\e($entry['title']).': envía a '.\e($endpoint).' mediante FormSubmit. El editor y la vista previa no realizan envíos.</p>';}
        $counts=['Nuevo'=>0,'Reemplazar'=>0,'Sin cambios'=>0];echo '<div class="table-scroll"><table><thead><tr><th>Archivo</th><th>Acción</th></tr></thead><tbody>';
        foreach($plan['changes'] as $path=>$change){$label=$change['before']===null?'Nuevo':($change['before']===$change['after']?'Sin cambios':'Reemplazar');$counts[$label]++;echo '<tr><td><code>'.\e($path).'</code></td><td>'.$label.'</td></tr>';}
        echo '</tbody></table></div><p>'.$counts['Nuevo'].' nuevos · '.$counts['Reemplazar'].' reemplazos · '.$counts['Sin cambios'].' sin cambios. Los demás archivos se conservan.</p><form method="post" action="?action=deploy-confirm&amp;id='.$id.'">'.\csrf_field().'<input type="hidden" name="token" value="'.\e($plan['token']).'">';self::confirm($target['domain'],'confirm_live','He revisado el borrador y autorizo reemplazar estos archivos en el dominio público.');echo '<div class="actions"><a class="button" href="?action=site&amp;id='.$id.'">Cancelar</a><button class="success">Aprobar y publicar en '.\e($target['domain']).'</button></div></form></section>';Views::end();exit;
    }
    public static function center(array $user):never {
        if($user['role']!=='superadmin'){http_response_code(403);exit('Solo superadministradores.');}
        Views::start('Publicar un proyecto',$user);echo '<p><a href="?action=dashboard">← Mis sitios</a></p><section class="card"><h2>Elige qué proyecto publicar</h2><p>Selecciona un proyecto y un dominio verificado. Después revisarás sus archivos y confirmarás la publicación. Elegir aquí no cambia la web pública.</p>';
        self::picker();echo '</section>';Views::end();exit;
    }
    private static function picker(int $selected=0,string $destination=''):void {
        $choices=PublicationDestinations::choices(PublicationDestinations::all(\config()));
        if(!$choices){echo '<p>No hay dominios de publicación verificados.</p>';return;}
        $projects=\query('SELECT id,name FROM sites ORDER BY name,id')->fetchAll();$projects=array_values(array_filter($projects,fn($s)=>!DraftTrash::contains(\config()['storage'],(int)$s['id'])));
        if(!$projects){echo '<p>Crea un sitio antes de publicar.</p>';return;}
        echo '<form method="get" class="card"><input type="hidden" name="action" value="publish-review"><label>Proyecto que quieres publicar<select name="id" aria-label="Proyecto que quieres publicar" required>';
        foreach($projects as $project)echo '<option value="'.(int)$project['id'].'"'.($selected===(int)$project['id']?' selected':'').'>'.\e($project['name']).'</option>';
        echo '</select></label><label>Dominio de destino<select name="target" aria-label="Dominio de destino" required>';
        foreach($choices as $key=>$target)echo '<option value="'.\e($key).'"'.($destination===$key?' selected':'').'>'.\e($target['domain']).'</option>';
        echo '</select></label><button class="primary">Revisar este proyecto en el dominio</button></form>';
    }
    private static function back(int $id):void {echo '<p><a href="?action=site&amp;id='.$id.'">← Proyecto</a></p>';}
    private static function confirm(string $domain,string $name,string $label):void {echo '<label>Escribe '.\e($domain).' para confirmar<input name="domain" required autocomplete="off" spellcheck="false" placeholder="'.\e($domain).'"></label><label style="display:flex;gap:12px;align-items:flex-start"><input type="checkbox" name="'.$name.'" value="1" required style="width:18px;height:18px;flex:0 0 18px"> '.\e($label).'</label>';}
}
