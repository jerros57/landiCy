<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
namespace LandiCy;
final class IconAssets {
    public const FILES=['fa-solid-900.woff2','fa-regular-400.woff2','fa-brands-400.woff2','fa-v4compatibility.woff2'];
    private static function base():string{return dirname(__DIR__,2).'/public_html/landicy-admin/assets/vendor/fontawesome';}
    public static function available():bool{return is_file(self::base().'/all.min.css');}
    public static function css():string {
        $css=(string)file_get_contents(self::base().'/all.min.css');
        $css=preg_replace('~,url\([^)]*\.ttf\)\s*format\(["\']truetype["\']\)~','',$css)??'';
        return str_replace('../webfonts/','webfonts/',$css);
    }
    public static function inline():string {
        return preg_replace_callback('~url\(["\']?webfonts/([^"\')]+)["\']?\)~',static function($m){if(!in_array($m[1],self::FILES,true))return 'none';return 'url("data:font/woff2;base64,'.base64_encode((string)file_get_contents(self::base().'/webfonts/'.$m[1])).'")';},self::css())??'';
    }
    public static function publish(string $folder):void {
        $dir=$folder.'/imported/landicy-icons';if(!is_dir($dir.'/webfonts')&&!mkdir($dir.'/webfonts',0700,true))throw new \RuntimeException('No se pudieron incluir los iconos.');
        if(file_put_contents($dir.'/all.min.css',self::css())===false)throw new \RuntimeException('No se pudieron escribir los iconos.');
        foreach(self::FILES as $file)if(!copy(self::base().'/webfonts/'.$file,$dir.'/webfonts/'.$file))throw new \RuntimeException('Fuente de iconos incompleta.');
        file_put_contents($folder.'/assets/LEEME.txt',"\nFont Awesome Free 6.5.1 — Fonticons, Inc.\n".file_get_contents(self::base().'/LICENSE.txt'),FILE_APPEND);
    }
    public static function variants(\DOMDocument $doc,array $manifest,string $path):void {
        foreach($doc->getElementsByTagName('img') as $image){if($image->hasAttribute('data-lcy-light-src')&&$image->hasAttribute('data-lcy-dark-src'))continue;$src=$image->getAttribute('src');$resolved=Importer::resolve($path,$src);if(!$resolved||!preg_match('~logo[^/]*\.png$~i',$resolved))continue;
            $light=preg_replace('/-white(?=\.png$)/i','',$resolved);$dark=preg_replace('/\.png$/i','-white.png',$light);if(!in_array($light,$manifest['files'],true)||!in_array($dark,$manifest['files'],true))continue;
            $inFooter=(new \DOMXPath($doc))->query('ancestor::footer',$image)->length>0;if($inFooter&&str_contains($resolved,'-white.png'))$light=$dark;
            $image->setAttribute('data-lcy-light-src',ImportedCanvas::relative($path,$light));$image->setAttribute('data-lcy-dark-src',ImportedCanvas::relative($path,$dark));
        }
    }
    public static function link(\DOMDocument $doc):void {
        $link=$doc->createElement('link');$link->setAttribute('rel','stylesheet');$link->setAttribute('href','imported/landicy-icons/all.min.css');$link->setAttribute('data-lcy-system-icons','1');$doc->getElementsByTagName('head')->item(0)?->appendChild($link);
    }
}
