<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
namespace LandiCy;
use InvalidArgumentException;
use RuntimeException;
final class SiteIdentity {
    public const UPDATE_SQL='UPDATE sites SET name=? WHERE id=? AND BINARY CONVERT(name USING utf8mb4) = BINARY CONVERT(? USING utf8mb4)';
    public static function name(string $name):string {
        if(preg_match('//u',$name)!==1||preg_match('/[\x00-\x1f\x7f]/u',$name))throw new InvalidArgumentException('El nombre debe ser texto válido, sin saltos de línea ni caracteres de control.');$name=trim($name);if(strlen($name)>480)throw new InvalidArgumentException('Nombre: máximo 120 caracteres.');
        $length=function_exists('mb_strlen')?mb_strlen($name,'UTF-8'):preg_match_all('/./us',$name);
        if($length<2||$length>120)throw new InvalidArgumentException('Nombre: entre 2 y 120 caracteres.');return $name;
    }
    public static function token(array $site):string {return hash('sha256',json_encode([(int)$site['id'],(string)$site['name']],JSON_THROW_ON_ERROR));}
    public static function handle(array $site,array $user,bool $post):never {
        if($user['role']!=='superadmin'){http_response_code(403);exit('Solo el superadministrador puede cambiar el nombre.');}
        $id=(int)$site['id'];
        if($post){$lock=DraftTrash::projectLock(\config()['storage'],$id);$site=\site_or_404($id,$user);if(DraftTrash::contains(\config()['storage'],$id))throw new RuntimeException('Restaura el proyecto antes de cambiar su nombre.');
            if(!hash_equals(self::token($site),(string)($_POST['name_token']??'')))throw new RuntimeException('El nombre cambió en otra pestaña. Recarga antes de guardar.');
            $name=self::name((string)($_POST['site_name']??''));if($name!==$site['name']){$stmt=\query(self::UPDATE_SQL,[$name,$id,$site['name']]);if($stmt->rowCount()!==1)throw new RuntimeException('Otro usuario modificó el nombre. Recarga y revisa.');}
            \message('Nombre del sitio actualizado.');\go('site',['id'=>$id]);
        }
        Views::start('Cambiar nombre del sitio',$user);echo '<p><a href="?action=site&amp;id='.$id.'">← Proyecto</a></p><section class="card narrow"><h2>Nombre del sitio</h2><p>Identifica el proyecto en el panel y en la revisión de publicación. La cabecera y los títulos de la página se personalizan desde el editor.</p><form method="post">'.\csrf_field().'<input type="hidden" name="name_token" value="'.\e(self::token($site)).'"><label>Nombre del sitio<input name="site_name" value="'.\e($site['name']).'" minlength="2" maxlength="120" required></label><button class="primary">Guardar nombre</button></form></section>';Views::end();exit;
    }
}
