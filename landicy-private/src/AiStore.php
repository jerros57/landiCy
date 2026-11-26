<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
namespace LandiCy;
use RuntimeException;
final class AiStore {
    public static function root(string $storage):string {
        $base=realpath($storage);if(!$base||is_link($storage))throw new RuntimeException('Almacenamiento IA inválido.');$p=$base.'/ai';if(is_link($p))throw new RuntimeException('Almacenamiento IA inválido.');if(!is_dir($p)&&!mkdir($p,0700))throw new RuntimeException('No se pudo crear almacenamiento IA.');return $p;
    }
    public static function path(string $storage,string $name):string {if(!preg_match('~^[a-z0-9][a-z0-9.-]{0,100}$~D',$name))throw new RuntimeException('Registro IA inválido.');$p=self::root($storage).'/'.$name;if(is_link($p))throw new RuntimeException('Registro IA inseguro.');return $p;}
    public static function lock(string $storage,string $name):mixed {$f=fopen(self::path($storage,$name.'.lock'),'c');if(!$f||!flock($f,LOCK_EX))throw new RuntimeException('Registro IA ocupado.');chmod(self::path($storage,$name.'.lock'),0600);return $f;}
    public static function save(string $storage,string $name,array $data):void {self::raw($storage,$name,json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));}
    public static function raw(string $storage,string $name,string $data):void {$path=self::path($storage,$name);$temp=tempnam(dirname($path),'.ai-');try{if(file_put_contents($temp,$data)!==strlen($data)||!chmod($temp,0600)||!rename($temp,$path))throw new RuntimeException('No se pudo guardar registro IA.');}finally{if(is_file($temp))unlink($temp);}}
    public static function read(string $storage,string $name):array {$p=self::path($storage,$name);return is_file($p)?json_decode((string)file_get_contents($p),true,64,JSON_THROW_ON_ERROR):[];}
    private static function key(string $storage):string {$lock=self::lock($storage,'vault');$p=self::path($storage,'vault.key');if(!is_file($p))self::raw($storage,'vault.key',random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES));$key=file_get_contents($p);if(strlen($key)!==SODIUM_CRYPTO_SECRETBOX_KEYBYTES)throw new RuntimeException('Clave de cifrado inválida.');return $key;}
    public static function settings(string $storage):array {
        $p=self::path($storage,'settings.enc');if(!is_file($p))return ['providers'=>[],'grants'=>[]];if(!function_exists('sodium_crypto_secretbox_open'))throw new RuntimeException('IA requiere extensión sodium.');$raw=file_get_contents($p);$plain=sodium_crypto_secretbox_open(substr($raw,SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),substr($raw,0,SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),self::key($storage));if($plain===false)throw new RuntimeException('Configuración IA no recuperable.');return json_decode($plain,true,32,JSON_THROW_ON_ERROR);
    }
    public static function configure(string $storage,array $data):void {if(!function_exists('sodium_crypto_secretbox'))throw new RuntimeException('IA requiere extensión sodium.');$nonce=random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);self::raw($storage,'settings.enc',$nonce.sodium_crypto_secretbox(json_encode($data,JSON_THROW_ON_ERROR),$nonce,self::key($storage)));}
    public static function grant(array $settings,int $site,int $user):array {$grant=$settings['grants'][$site]??[];if(empty($grant['enabled'])||(!in_array($user,array_map('intval',$grant['users']??[]),true)))throw new RuntimeException('El superadministrador debe habilitar IA para tu usuario y sitio.');return $grant;}
    public static function reserve(string $storage,int $site,int $user,int $daily):void {$lock=self::lock($storage,'quota');$name='quota-'.gmdate('Y-m-d').'.json';$all=self::read($storage,$name);$key=$site.'-'.$user;$n=(int)($all[$key]??0);if($n>=max(1,min(100,$daily)))throw new RuntimeException('Límite diario de solicitudes IA alcanzado.');$all[$key]=$n+1;self::save($storage,$name,$all);}
    public static function audit(string $storage,int $site,array $user,string $event,array $detail=[]):void {
        $lock=self::lock($storage,'audit');$rows=self::read($storage,'audit.json');$last=$rows?end($rows)['hash']:str_repeat('0',64);$row=['date'=>gmdate('c'),'site'=>$site,'user'=>(int)$user['id'],'name'=>(string)$user['name'],'role'=>(string)$user['role'],'event'=>$event,'detail'=>$detail,'previous'=>$last];$row['hash']=hash_hmac('sha256',json_encode($row,JSON_THROW_ON_ERROR),self::key($storage));$rows[]=$row;self::save($storage,'audit.json',$rows);
    }
    public static function audits(string $storage,int $site):array {$rows=self::read($storage,'audit.json');$last=str_repeat('0',64);foreach($rows as $row){$hash=$row['hash'];unset($row['hash']);if($row['previous']!==$last||!hash_equals($hash,hash_hmac('sha256',json_encode($row,JSON_THROW_ON_ERROR),self::key($storage))))throw new RuntimeException('Auditoría inconsistente; revisar recuperación.');$last=$hash;}return array_values(array_filter($rows,fn($r)=>$r['site']===$site));}
}
