<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
namespace LandiCy;
use RuntimeException;
/** Exact-file deployments. No root-wide copies, deletion, PHP, SQL or server configuration. */
final class Deployment {
    public static function targets(array $config,int $site):array {
        $all=$config['publish_targets']??[];
        $extra=dirname(__DIR__).'/publish-targets.php';
        if(is_file($extra)&&!is_link($extra))$all=require $extra;
        $out=[];
        foreach(is_array($all)?$all:[] as $key=>$target){
            if(!is_string($key)||!preg_match('/^[a-z0-9-]{1,40}$/D',$key)||!is_array($target)||(int)($target['site_id']??0)!==$site)continue;
            $domain=strtolower((string)($target['domain']??''));
            if(!preg_match('/^(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,63}$/D',$domain))throw new RuntimeException('Dominio de publicación inválido.');
            $target['domain']=$domain;$target['root']=self::root((string)($target['root']??''));
            $files=$target['files']??[];if(!$files||!is_array($files)||count($files)>1000)throw new RuntimeException('Falta la lista de archivos exclusivos del destino.');
            foreach($files as $path)if(!is_string($path)||!self::safe($path))throw new RuntimeException('Archivo no publicable en el destino.');
            $target['files']=array_values(array_unique($files));sort($target['files']);$out[$key]=$target;
        }
        return $out;
    }
    private static function root(string $root):string {
        $root=rtrim(str_replace('\\','/',$root),'/');$real=realpath($root);
        if(!$real||str_replace('\\','/',$real)!==$root||is_link($root)||!is_dir($root))throw new RuntimeException('El destino debe ser una carpeta canónica verificada.');
        $cursor=$root;while(dirname($cursor)!==$cursor){if(is_link($cursor))throw new RuntimeException('Enlace simbólico en el destino.');$cursor=dirname($cursor);}
        return $root;
    }
    public static function safe(string $path):bool {
        return Importer::safePath($path)||in_array($path,['data/content.json','assets/LEEME.txt'],true);
    }
    private static function path(string $root,string $path):string {
        if(!self::safe($path))throw new RuntimeException('Ruta de publicación no admitida.');
        $current=self::root($root);$parts=explode('/',$path);
        foreach($parts as $i=>$part){$current.='/'.$part;if(is_link($current))throw new RuntimeException('Destino con enlace simbólico.');if(file_exists($current)&&($i<count($parts)-1?!is_dir($current):!is_file($current)))throw new RuntimeException('Tipo de archivo incompatible.');}
        return $current;
    }
    private static function hash(string $path):?string {if(!file_exists($path))return null;$hash=hash_file('sha256',$path);if($hash===false)throw new RuntimeException('No se pudo comprobar un archivo.');return $hash;}
    public static function inventory(string $folder):array {
        $folder=self::root($folder);$out=[];$bytes=0;
        foreach(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder,\FilesystemIterator::SKIP_DOTS)) as $file){
            if($file->isLink())throw new RuntimeException('Enlace en el paquete.');if(!$file->isFile())continue;
            $path=str_replace('\\','/',substr($file->getPathname(),strlen($folder)+1));
            if(!self::safe($path)||$file->getSize()>5242880)throw new RuntimeException('Recurso no publicable: '.$path);
            $bytes+=$file->getSize();if(count($out)>=1000||$bytes>62914560)throw new RuntimeException('Paquete demasiado grande.');
            $out[$path]=self::hash($file->getPathname());
        }
        ksort($out);if(!isset($out['index.html']))throw new RuntimeException('El paquete no contiene index.html.');return $out;
    }
    private static function base(string $storage):string {
        $storage=self::root($storage);$base=$storage.'/publications';
        if(is_link($base))throw new RuntimeException('Historial inseguro.');if(!is_dir($base)&&!mkdir($base,0700))throw new RuntimeException('No se pudo crear el historial.');return $base;
    }
    private static function folder(string $storage,string $token):string {
        if(!preg_match('/^[a-f0-9]{48}$/D',$token))throw new RuntimeException('Revisión de publicación inválida.');$path=self::base($storage).'/'.$token;
        if(!is_dir($path)||is_link($path))throw new RuntimeException('Revisión no disponible.');return $path;
    }
    private static function save(string $folder,array $plan):void {
        $temp=tempnam($folder,'.state-');if($temp===false)throw new RuntimeException('No se pudo guardar el estado.');
        try{$data=json_encode($plan,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);if(file_put_contents($temp,$data,LOCK_EX)!==strlen($data)||!rename($temp,$folder.'/plan.json'))throw new RuntimeException('Estado incompleto.');}finally{if(is_file($temp))unlink($temp);}
    }
    public static function read(string $storage,string $token,int $site,int $actor=0):array {
        $folder=self::folder($storage,$token);if(is_link($folder.'/plan.json'))throw new RuntimeException('Estado inseguro.');
        $plan=json_decode((string)file_get_contents($folder.'/plan.json'),true,64,JSON_THROW_ON_ERROR);
        if($plan['site']!==$site||($actor&&$plan['actor']!==$actor))throw new RuntimeException('Revisión ajena al usuario o proyecto.');return $plan;
    }
    public static function history(string $storage,int $site):array {
        $out=[];foreach(new \DirectoryIterator(self::base($storage)) as $entry){if(!$entry->isDir()||$entry->isLink()||!preg_match('/^[a-f0-9]{48}$/D',$entry->getFilename()))continue;
            $plan=json_decode((string)@file_get_contents($entry->getPathname().'/plan.json'),true);if(is_array($plan)&&($plan['site']??0)===$site&&($plan['status']??'')!=='review')$out[]=$plan;}
        usort($out,fn($a,$b)=>strcmp($b['created'],$a['created']));return array_slice($out,0,20);
    }
    public static function prepare(string $storage,int $site,int $actor,string $key,array $target,string $candidate,array $versions=[]):array {
        $files=self::inventory($candidate);$changes=[];
        foreach($files as $path=>$hash){if(!in_array($path,$target['files'],true))throw new RuntimeException('El destino no autoriza este archivo: '.$path.'. Requiere verificar su pertenencia antes de publicar.');
            $dest=self::path($target['root'],$path);$before=self::hash($dest);$changes[$path]=['before'=>$before,'after'=>$hash,'mode'=>is_file($dest)?(fileperms($dest)&0777):0644];}
        $token=bin2hex(random_bytes(24));$folder=self::base($storage).'/'.$token;if(!mkdir($folder,0700)||!mkdir($folder.'/candidate',0700)||!mkdir($folder.'/backup',0700))throw new RuntimeException('No se pudo preparar la revisión.');
        foreach($files as $path=>$hash){$dest=$folder.'/candidate/'.$path;if(!is_dir(dirname($dest)))mkdir(dirname($dest),0700,true);if(!copy($candidate.'/'.$path,$dest)||self::hash($dest)!==$hash)throw new RuntimeException('Copia de revisión incompleta.');}
        $plan=['token'=>$token,'site'=>$site,'actor'=>$actor,'target'=>$key,'target_hash'=>hash('sha256',json_encode($target,JSON_THROW_ON_ERROR)),'domain'=>$target['domain'],'created'=>gmdate('c'),'expires'=>time()+1800,'status'=>'review','versions'=>$versions,'changes'=>$changes];self::save($folder,$plan);return $plan;
    }
    public static function publishedExport(string $storage,int $site,array $versions):?string {
        $normalize=static function(array $items):array{$items=array_map('intval',$items);ksort($items);return $items;};
        foreach(self::history($storage,$site) as $plan)if($plan['status']==='published'&&$normalize($plan['versions']??[])===$normalize($versions))return self::folder($storage,$plan['token']).'/candidate';
        return null;
    }
    private static function validateTarget(array $target,array $plan):void {
        self::root($target['root']);if(hash('sha256',json_encode($target,JSON_THROW_ON_ERROR))!==$plan['target_hash'])throw new RuntimeException('El destino cambió: prepara otra revisión.');
        foreach($plan['changes'] as $path=>$change)if(!in_array($path,$target['files'],true))throw new RuntimeException('Archivo fuera del ámbito autorizado.');
    }
    private static function write(string $root,string $path,string $source,int $mode):void {
        $dest=self::path($root,$path);if(!is_dir(dirname($dest))&&!mkdir(dirname($dest),0755,true)&&!is_dir(dirname($dest)))throw new RuntimeException('No se pudo crear la carpeta de destino.');
        $temp=tempnam(dirname($dest),'.lcy-');if($temp===false)throw new RuntimeException('No se pudo preparar un archivo.');
        try{if(!copy($source,$temp)||!chmod($temp,$mode)||!rename($temp,$dest))throw new RuntimeException('No se pudo instalar un archivo.');}finally{if(is_file($temp))unlink($temp);}
    }
    public static function apply(string $storage,string $token,int $site,int $actor,array $target,string $domain,string $candidate):array {
        $folder=self::folder($storage,$token);$lock=fopen(self::base($storage).'/.deploy.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('Publicación ocupada.');
        try{$plan=self::read($storage,$token,$site,$actor);self::validateTarget($target,$plan);
            if($plan['status']!=='review'||$plan['expires']<time()||$domain!==$plan['domain'])throw new RuntimeException('Confirmación incorrecta o caducada. Revisa nuevamente.');
            if(self::inventory($candidate)!==array_map(fn($c)=>$c['after'],$plan['changes']))throw new RuntimeException('El borrador cambió: revisa los cambios otra vez.');
            foreach($plan['changes'] as $path=>$c){$dest=self::path($target['root'],$path);if(self::hash($dest)!==$c['before'])throw new RuntimeException('La web pública cambió: prepara otra revisión.');if(self::hash($folder.'/candidate/'.$path)!==$c['after'])throw new RuntimeException('Paquete de revisión alterado.');
                if($c['before']!==null){$backup=$folder.'/backup/'.$path;if(!is_dir(dirname($backup)))mkdir(dirname($backup),0700,true);if(!copy($dest,$backup)||self::hash($backup)!==$c['before'])throw new RuntimeException('No se pudo verificar el respaldo.');}}
            $plan['status']='applying';self::save($folder,$plan);
            try{foreach(self::ordered($plan['changes']) as $path=>$c){if($c['before']!==$c['after'])self::write($target['root'],$path,$folder.'/candidate/'.$path,0644);if(self::hash(self::path($target['root'],$path))!==$c['after'])throw new RuntimeException('Verificación de instalación fallida.');}
                $plan['status']='published';self::save($folder,$plan);return $plan;
            }catch(\Throwable $e){self::restore($folder,$target,$plan);throw new RuntimeException('Publicación fallida: se restauró la versión anterior.',0,$e);}
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    private static function ordered(array $changes):array {uksort($changes,fn($a,$b)=>(($a==='index.html')<=>($b==='index.html'))?:strcmp($a,$b));return $changes;}
    private static function restore(string $folder,array $target,array $plan):array {
        foreach($plan['changes'] as $path=>$c){$current=self::hash(self::path($target['root'],$path));if(!in_array($current,[$c['before'],$c['after']],true))throw new RuntimeException('Hay cambios posteriores: no se sobrescribirán. El respaldo sigue disponible.');if($c['before']!==null&&self::hash($folder.'/backup/'.$path)!==$c['before'])throw new RuntimeException('Respaldo incompleto: no se restauró.');}
        foreach(array_reverse(self::ordered($plan['changes']),true) as $path=>$c){$dest=self::path($target['root'],$path);if(self::hash($dest)===$c['before'])continue;if($c['before']===null){if(!unlink($dest))throw new RuntimeException('No se pudo retirar un archivo nuevo.');}else self::write($target['root'],$path,$folder.'/backup/'.$path,$c['mode']);if(self::hash($dest)!==$c['before'])throw new RuntimeException('No se pudo verificar la recuperación.');}
        $plan['status']='restored';self::save($folder,$plan);return $plan;
    }
    public static function rollback(string $storage,string $token,int $site,array $target,string $domain):array {
        $folder=self::folder($storage,$token);$lock=fopen(self::base($storage).'/.deploy.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('Publicación ocupada.');
        try{$plan=self::read($storage,$token,$site);self::validateTarget($target,$plan);if(!in_array($plan['status'],['published','applying'],true)||$domain!==$plan['domain'])throw new RuntimeException('Restauración no confirmada.');return self::restore($folder,$target,$plan);}finally{flock($lock,LOCK_UN);fclose($lock);}
    }
}
