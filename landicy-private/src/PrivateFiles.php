<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
namespace LandiCy;
/** Resolve private paths without following a symlink at any component. */
final class PrivateFiles {
    public static function path(string $storage,string $relative):string {
        $given=preg_replace('~/+~','/',str_replace('\\','/',rtrim($storage,'/\\')));
        if(!preg_match('~^(?:/|[A-Za-z]:/)~',$given)||preg_match('~(?:^|/)\\.\\.?(?:/|$)~',$given))throw new \RuntimeException('Almacenamiento privado no canónico.');
        $probe=$given;
        while(!file_exists($probe)&&!is_link($probe)){ $parent=dirname($probe);if($parent===$probe)throw new \RuntimeException('Almacenamiento privado inaccesible.');$probe=$parent; }
        $canonical=str_replace('\\','/',(string)realpath($probe));$expected=$probe;
        if(PHP_OS_FAMILY==='Windows'){$expected=strtolower($expected);$canonical=strtolower($canonical);}
        if(!is_dir($probe)||is_link($probe)||$canonical!==$expected)throw new \RuntimeException('Almacenamiento privado no canónico.');
        $root=$given;
        if($relative===''||str_contains($relative,'\\')||str_contains($relative,"\0")||str_starts_with($relative,'/'))throw new \InvalidArgumentException('Ruta privada inválida.');
        $path=$root;
        foreach(explode('/',$relative) as $part){
            if($part===''||$part==='.'||$part==='..'||str_contains($part,':'))throw new \InvalidArgumentException('Ruta privada inválida.');
            $path.='/'.$part;clearstatcache(true,$path);
            if(is_link($path))throw new \RuntimeException('Enlace simbólico en almacenamiento privado.');
        }
        return $path;
    }
}
