<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
namespace LandiCy;
use InvalidArgumentException;
final class AiChatUI {
    public static function handle(array $site,array $user,bool $post):never {
        $storage=config()['storage'];$siteId=(int)$site['id'];$embedded=($_GET['embedded']??'')==='1';
        if(!AiChat::enabled($storage,$siteId,$user)){http_response_code(403);Views::error('Chat no habilitado','El chat necesita un proveedor activo con API key y autorización del superadministrador para tu usuario y sitio.',$user);exit;}
        $id=(string)($_GET['chat']??$_POST['chat']??'');
        if($post&&($_POST['operation']??'')==='new'){$chat=AiChat::create($storage,$siteId,$user);go('ai-chat',['id'=>$siteId,'chat'=>$chat['id']]+($embedded?['embedded'=>1]:[]));}
        $chat=$id!==''?AiChat::read($storage,$siteId,(int)$user['id'],$id):null;
        if($post){
            if(($_POST['operation']??'')!=='send')throw new InvalidArgumentException('Operación de chat inválida.');
            if(!$chat){
                $nonce=(string)($_POST['start_token']??'');$starts=$_SESSION['chat-start'][$siteId]??[];
                if(!preg_match('/^[a-f0-9]{32}$/D',$nonce)||!array_key_exists($nonce,$starts))throw new InvalidArgumentException('La ventana cambió. Vuelve a abrir el chat antes de enviar.');
                if(is_string($starts[$nonce]))go('ai-chat',['id'=>$siteId,'chat'=>$starts[$nonce]]+($embedded?['embedded'=>1]:[]));
                $prompt=trim((string)($_POST['prompt']??''));$selected=$_POST['files']??[];$settings=AiStore::settings($storage);$cfg=$settings['providers'][(string)($_POST['provider']??'')]??[];
                if(mb_strlen($prompt)<2||strlen($prompt)>6000||($_POST['consent']??'')!=='1'||empty($cfg['enabled'])||empty($cfg['key']))throw new InvalidArgumentException('Revisa el mensaje, proveedor y autorización de envío.');
                if(!is_array($selected)||count($selected)>8)throw new InvalidArgumentException('Selecciona como máximo 8 archivos.');
                $catalog=AiWorkspace::catalog($storage,$siteId,query('SELECT * FROM pages WHERE site_id=? ORDER BY id',[$siteId])->fetchAll());$text=$prompt;$bytes=0;
                foreach($selected as $file){if(!is_string($file)||!array_key_exists($file,$catalog))throw new InvalidArgumentException('Archivo fuera del sitio.');$text.=$catalog[$file];$bytes+=strlen($catalog[$file]);}
                if($bytes>180000)throw new InvalidArgumentException('El contexto supera 180 KB.');AiChat::checkSecrets($storage,$text);
                $chat=AiChat::create($storage,$siteId,$user);$id=$chat['id'];$_SESSION['chat-start'][$siteId][$nonce]=$id;$_POST['chat']=$id;$_POST['version']=0;
            }
            $pages=query('SELECT * FROM pages WHERE site_id=? ORDER BY id',[$siteId])->fetchAll();
            AiChat::send($storage,$site,$pages,$user,$_POST);
            go('ai-chat',['id'=>$siteId,'chat'=>$id]+($embedded?['embedded'=>1]:[]));
        }
        $conversations=AiChat::listing($storage,$siteId,(int)$user['id']);
        if(!$chat&&$conversations){$chat=$conversations[0];$id=$chat['id'];}
        $pages=query('SELECT * FROM pages WHERE site_id=? ORDER BY id',[$siteId])->fetchAll();$catalog=AiWorkspace::catalog($storage,$siteId,$pages);$settings=AiStore::settings($storage);
        $composer=$chat??['version'=>0,'provider'=>'','files'=>[]];$startToken='';
        if(!$chat){$startToken=bin2hex(random_bytes(16));$_SESSION['chat-start'][$siteId]??=[];$_SESSION['chat-start'][$siteId][$startToken]=null;if(count($_SESSION['chat-start'][$siteId])>10)$_SESSION['chat-start'][$siteId]=array_slice($_SESSION['chat-start'][$siteId],-10,null,true);}
        Views::start('Chat de LandiCy · '.$site['name'],$user);
        echo '<link rel="stylesheet" href="assets/ai-chat.css?v=068-ux1"><script src="assets/ai-chat.js?v=068-ux1" defer></script><div class="lcy-chat'.($embedded?' lcy-chat-embedded':'').'" data-chat-root'.($embedded?' data-embedded="1"':'').'>';
        echo '<header class="lcy-chat-heading"><div><h2>Chat de LandiCy</h2><p>'.e($site['name']).' · conversación privada de '.e($user['name']).'</p></div><a class="button" href="?action=ai&amp;id='.$siteId.'"'.($embedded?' target="_blank" rel="noopener"':'').'>Propuestas y revisión ↗</a></header>';
        echo '<nav class="lcy-chat-navigation" aria-label="Conversaciones"><form method="post">'.csrf_field().'<button name="operation" value="new">＋ Nueva conversación</button></form><details><summary>Conversaciones anteriores ('.count($conversations).')</summary>';
        foreach(array_slice($conversations,0,100) as $c)echo '<a class="lcy-chat-thread" href="?action=ai-chat&amp;id='.$siteId.'&amp;chat='.e($c['id']).($embedded?'&amp;embedded=1':'').'"'.($c['id']===$id?' aria-current="page"':'').'>'.e($c['title']).'<small>'.e($c['updated']).'</small></a>';
        echo '</details></nav><p class="lcy-chat-hint">Puedes pedir cambios o hacer preguntas. Se recuerdan los últimos 20 mensajes al responder. Los cambios se preparan como propuestas: tú decides si los aplicas al borrador. Guarda el editor antes de empezar y recárgalo después de aceptar cambios.</p>';
        echo '<div class="lcy-chat-messages" role="log" aria-label="Mensajes de la conversación" aria-live="polite">';
        if(!$chat||!$chat['messages'])echo '<p class="lcy-chat-empty">Hola, soy el asistente de LandiCy. Guarda primero tus cambios del editor y dime qué quieres mejorar. Para modificar la página, selecciona sus archivos abajo.</p>';
        foreach($chat['messages']??[] as $m){echo '<article class="lcy-chat-message lcy-chat-'.e($m['role']).(!empty($m['error'])?' lcy-chat-error':'').'"><header><strong>'.($m['role']==='user'?'Tú':'LandiCy').'</strong><time datetime="'.e($m['date']).'">'.e($m['date']).'</time></header><p>'.nl2br(e($m['text'])).'</p>';
            if(!empty($m['proposal'])){$p=AiWorkspace::proposal($storage,$siteId,$m['proposal']);$status=['proposed'=>'Pendiente de revisar','applied'=>'Aplicada al borrador','discarded'=>'Descartada','superseded'=>'Sustituida por una propuesta posterior'];echo '<div class="lcy-chat-proposal"><strong>'.e($p['status']==='proposed'&&$p['id']!==$chat['last_proposal']?'Propuesta anterior · hay ajustes posteriores':($status[$p['status']]??$p['status'])).'</strong><ul>';foreach(array_keys($p['changes']) as $name)echo '<li>'.e($name).'</li>';echo '</ul><a class="button primary" href="?action=ai&amp;id='.$siteId.'&amp;proposal='.e($p['id']).'" target="_blank" rel="noopener">Revisar diferencias y decidir ↗</a></div>';}
            echo '</article>';
        }
        echo '</div>';
        try {
            AiStore::grant($settings,$siteId,(int)$user['id']);$enabled=array_filter($settings['providers']??[],fn($p)=>!empty($p['enabled'])&&!empty($p['key']));
            if(!$enabled)throw new \RuntimeException('Falta habilitar un proveedor con API key en Configurar IA.');
            {echo '<form method="post" class="lcy-chat-compose" data-chat-compose>'.csrf_field().'<input type="hidden" name="operation" value="send"><input type="hidden" name="chat" value="'.e($id).'"><input type="hidden" name="version" value="'.(int)$composer['version'].'"><input type="hidden" name="start_token" value="'.e($startToken).'">'.($embedded?'<details class="lcy-chat-options"><summary>Proveedor y archivos</summary>':'').'<label>Proveedor<select name="provider">';foreach($enabled as $key=>$cfg)echo '<option value="'.e($key).'"'.($key===$composer['provider']?' selected':'').'>'.e(AiProvider::PROVIDERS[$key].' · '.$cfg['model']).'</option>';echo '</select></label><details class="lcy-chat-files"><summary>Archivos del sitio · '.count($composer['files']).' seleccionados</summary><p>La IA solo puede consultar y cambiar estos archivos. Máximo 8 / 180 KB. Al cambiar la selección, la siguiente propuesta incluye solo los archivos seleccionados.</p>';foreach($catalog as $name=>$value)echo '<label><input type="checkbox" name="files[]" value="'.e($name).'"'.(in_array($name,$composer['files'],true)?' checked':'').'> '.e($name).' <small>'.strlen($value).' bytes</small></label>';echo '</details>'.($embedded?'</details>':'').'<label>Tu mensaje<textarea name="prompt" rows="3" minlength="2" maxlength="6000" required placeholder="Hazlo más pequeño y conserva el modo oscuro"></textarea></label><label class="lcy-chat-consent"><input type="checkbox" name="consent" value="1" required> Autorizo enviar los mensajes recientes y estos archivos al proveedor. No contienen credenciales ni datos privados.</label><button class="primary" data-chat-send>Enviar mensaje</button><span role="status" data-chat-status></span></form>';}

        } catch(\RuntimeException $e){echo '<p class="notice">'.e($e->getMessage()).'</p>';if($user['role']==='superadmin')echo '<p><a class="button" href="?action=ai-settings"'.($embedded?' target="_blank" rel="noopener"':'').'>Configurar IA</a></p>';}
        echo '</div>';Views::end();exit;
    }
}
