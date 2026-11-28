<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
namespace LandiCy;
/** Shared, locked counters: replacing cookies cannot reset the login budget. */
final class LoginThrottle {
    public static function reserve(string $storage,string $address,string $email,?int $now=null):bool {
        $now??=time();$folder=PrivateFiles::path($storage,'login-security');
        if(!is_dir($folder)&&!mkdir($folder,0700)&&!is_dir($folder))throw new \RuntimeException('No se pudo proteger el acceso.');
        $path=PrivateFiles::path($storage,'login-security/attempts.json');
        $lockPath=PrivateFiles::path($storage,'login-security/attempts.lock');
        $lock=fopen($lockPath,'c');if(!$lock||!flock($lock,LOCK_EX))throw new \RuntimeException('Control de acceso ocupado.');
        try {
            chmod($lockPath,0600);
            $rows=is_file($path)?json_decode((string)file_get_contents($path),true,8,JSON_THROW_ON_ERROR):[];
            if(!is_array($rows))throw new \RuntimeException('Control de acceso inválido.');
            foreach($rows as $key=>$row)if(!is_array($row)||($row['until']??0)<=$now)unset($rows[$key]);
            $ip=filter_var($address,FILTER_VALIDATE_IP)?inet_ntop(inet_pton($address)):'unknown';
            $email=strtolower(trim($email));
            $limits=[hash('sha256','ip:'.$ip)=>40,hash('sha256','pair:'.$ip.'|'.$email)=>8,hash('sha256','account:'.$email)=>50];
            foreach($limits as $key=>$limit)if(($rows[$key]['count']??0)>=$limit)return false;
            $new=count(array_diff_key($limits,$rows));if(count($rows)+$new>4096)return false;
            foreach($limits as $key=>$limit){$rows[$key]??=['until'=>$now+900,'count'=>0];$rows[$key]['count']++;}
            $temp=tempnam($folder,'.login-');if($temp===false)throw new \RuntimeException('No se pudo proteger el acceso.');
            try{$json=json_encode($rows,JSON_THROW_ON_ERROR);if(file_put_contents($temp,$json)!==strlen($json)||!chmod($temp,0600)||!rename($temp,$path))throw new \RuntimeException('No se pudo proteger el acceso.');}finally{if(is_file($temp))unlink($temp);}
            return true;
        } finally {flock($lock,LOCK_UN);fclose($lock);}
    }
}
