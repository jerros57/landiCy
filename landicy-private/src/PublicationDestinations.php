<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
namespace LandiCy;
use RuntimeException;
/** The operator verifies destinations; the superadmin chooses a project, never a raw path. */
final class PublicationDestinations {
    public static function all(array $config):array {
        $raw=$config['publish_targets']??[];$extra=dirname(__DIR__).'/publish-targets.php';
        if(is_file($extra)&&!is_link($extra))$raw=require $extra;
        $ids=[];foreach(is_array($raw)?$raw:[] as $entry)if(is_array($entry)&&isset($entry['site_id'])&&(int)$entry['site_id']>=0)$ids[(int)$entry['site_id']]=true;
        $all=[];foreach(array_keys($ids) as $id)$all+=Deployment::targets($config,$id);return $all;
    }
    public static function choices(array $all):array {
        $explicit=array_filter($all,fn($t)=>!empty($t['selectable']));$candidates=$explicit?:$all;$seen=[];$out=[];
        foreach($candidates as $key=>$target){$identity=$target['domain']."\n".$target['root'];if(isset($seen[$identity]))continue;$seen[$identity]=true;$out[$key]=$target;}return $out;
    }
    private static function file(string $storage,array $target,bool $create=false):string {
        $base=realpath($storage);if(!$base||is_link($storage))throw new RuntimeException('Almacenamiento inseguro.');$folder=$base.'/publication-ownership';
        if(is_link($folder))throw new RuntimeException('Registro de propiedad inseguro.');
        if($create&&!is_dir($folder)&&!mkdir($folder,0700)&&!is_dir($folder))throw new RuntimeException('No se pudo registrar la publicación.');
        $file=$folder.'/'.hash('sha256',$target['domain']."\n".$target['root']).'.json';if(is_link($file))throw new RuntimeException('Registro inseguro.');return $file;
    }
    private static function owned(string $storage,array $target):array {
        $file=self::file($storage,$target);if(!is_file($file))return [];
        $data=json_decode((string)file_get_contents($file),true,32,JSON_THROW_ON_ERROR);
        if(($data['domain']??'')!==$target['domain']||($data['root']??'')!==$target['root']||!is_array($data['files']??null)||count($data['files'])>10000)throw new RuntimeException('Registro de propiedad inválido.');
        foreach($data['files'] as $path)if(!is_string($path)||!Deployment::safe($path))throw new RuntimeException('Ruta de propiedad inválida.');return $data['files'];
    }
    public static function assertAllowed(string $storage,array $target,string $path,?string $before):void {
        if(!Deployment::safe($path))throw new RuntimeException('Archivo no publicable.');
        if(in_array($path,$target['files'],true)||in_array($path,self::owned($storage,$target),true))return;
        if($before===null){
            foreach($target['new_file_prefixes']??[] as $prefix)if(is_string($prefix)&&preg_match('~^(?:[a-zA-Z0-9_-]+/)+$~D',$prefix)&&Importer::safePath($prefix.'resource.html')&&str_starts_with($path,$prefix))return;
            if(!empty($target['allow_new_pages'])&&preg_match('/^[a-z0-9](?:[a-z0-9-]{0,97}[a-z0-9])?\.html$/D',$path))return;
            if(!empty($target['allow_new_media'])&&preg_match('~^img/[a-f0-9]{24}\.(?:jpg|png|webp|gif)$~D',$path))return;
        }
        throw new RuntimeException('El archivo '.$path.' ya existe fuera del ámbito verificado o su nueva carpeta no está autorizada. Se conservó la web actual.');
    }
    /** Called only under Deployment's global lock after a confirmed successful write. */
    public static function record(string $storage,array $target,array $paths):void {
        $files=array_values(array_unique(array_merge(self::owned($storage,$target),$paths)));sort($files);if(count($files)>10000)throw new RuntimeException('Registro de propiedad demasiado grande.');
        foreach($files as $path)if(!Deployment::safe($path))throw new RuntimeException('Ruta no publicable.');
        $file=self::file($storage,$target,true);$temp=tempnam(dirname($file),'.ownership-');if(!$temp)throw new RuntimeException('No se pudo guardar la propiedad.');
        try{$bytes=json_encode(['domain'=>$target['domain'],'root'=>$target['root'],'files'=>$files],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);if(file_put_contents($temp,$bytes,LOCK_EX)!==strlen($bytes)||!chmod($temp,0600)||!rename($temp,$file))throw new RuntimeException('Registro de publicación incompleto.');}finally{if(is_file($temp))unlink($temp);}
    }
}
