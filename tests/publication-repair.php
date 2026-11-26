<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
require __DIR__.'/../landicy-private/src/bootstrap.php';
use LandiCy\Importer;use LandiCy\PublicForms;use LandiCy\IconAssets;use LandiCy\ImportedCanvas;use LandiCy\Builder;
$n=0;function repairCheck(bool $ok,string $label):void{global $n;if(!$ok)throw new RuntimeException($label);$n++;echo "PASS $label\n";}
$root=realpath(sys_get_temp_dir()).'/landicy-publish-repair-'.bin2hex(random_bytes(6));mkdir($root.'/source',0700,true);mkdir($root.'/storage',0700);
try{
 $input='<html><head><title>Contact</title></head><body><i class="fa-brands fa-youtube"></i><div class="contact-form-card"><div id="form-feedback"></div><form id="contact-form" action="https://formsubmit.co/ajax/hello@example.test" method="post" onsubmit="evil()"><label>Nombre<input id="nombre" name="nombre" required value="private text"></label><input type="email" name="correo" required><textarea name="mensaje" required>Private message</textarea><input type="hidden" name="token" value="secret"><input type="password"><button type="submit">Enviar</button></form></div><script>evil()</script></body></html>';
 $clean=Importer::html($input);repairCheck(!str_contains($clean,'<form')&&str_contains($clean,'data-lcy-form="contact"'),'Forms preserved inert in editor');
 repairCheck(str_contains($clean,'name="nombre"')&&preg_match('/<input\b[^>]*\bdisabled\b/',$clean),'Visible fields preserved but disabled');
 repairCheck(!str_contains($clean,'private text')&&!str_contains($clean,'Private message')&&!str_contains($clean,'secret')&&!str_contains($clean,'password'),'Defaults and sensitive field types removed');
 repairCheck(!str_contains($clean,'<script')&&!str_contains($clean,'onsubmit'),'Scripts and event handlers blocked');
 repairCheck(PublicForms::endpoint('https://evil.test/form')===''&&PublicForms::endpoint('https://formsubmit.co.evil.test/ajax/a@example.test')==='','Only supported endpoint accepted');
 repairCheck(str_contains(Importer::html($clean),'data-lcy-form-endpoint="https://formsubmit.co/ajax/hello@example.test"'),'Form survives repeated sanitization');
 file_put_contents($root.'/source/index.html',$input);$m=Importer::prepareDirectory($root.'/storage',1,$root.'/source','');Importer::attach($root.'/storage',$m['token'],1,1);
 $html=ImportedCanvas::exportPage($root.'/storage',1,'index.html',[['slug'=>'index','title'=>'Contact']]);
 repairCheck(str_contains($html,'<form')&&str_contains($html,'data-lcy-form-endpoint="https://formsubmit.co/ajax/hello@example.test"'),'Approved public contact form activated');
 repairCheck(!preg_match('/<(?:input|textarea|select|button)\b[^>]*\bdisabled\b/',$html)&&str_contains($html,'name="mensaje"'),'Public controls enabled');
 repairCheck(str_contains($html,'action="https://formsubmit.co/hello@example.test"'),'Native fallback uses original provider');
 repairCheck(str_contains($html,'imported/landicy-icons/all.min.css')&&!str_contains($html,'font-family:system-ui!important'),'Export uses real local icons');
 $site=['id'=>1,'slug'=>'repair','name'=>'Repair','theme_json'=>'{}'];$folder=Builder::publishPages($site,[['id'=>1,'slug'=>'index','title'=>'Contact','draft_json'=>json_encode([['type'=>'imported','path'=>'index.html']])]],$root.'/storage');
 repairCheck(is_file($folder.'/imported/landicy-icons/webfonts/fa-brands-400.woff2'),'Brand font packaged');
 repairCheck(str_contains(file_get_contents($folder.'/assets/LEEME.txt'),'Font Awesome Free License'),'Vendor license packaged');
 $css=IconAssets::inline();repairCheck(str_contains($css,'data:font/woff2;base64,')&&str_contains($css,'.fa-youtube:before'),'Complete brand icons embedded locally');
 repairCheck(!preg_match('~url\(["\']?(?:https?:|webfonts/)~',$css),'Preview has no unresolved font URL');
 $d=new DOMDocument();$d->loadHTML('<html><body><img src="img/logo.png"><footer><img src="img/logo-white.png"></footer></body></html>');IconAssets::variants($d,['files'=>['img/logo.png','img/logo-white.png']],'index.html');$images=$d->getElementsByTagName('img');
 repairCheck($images->item(0)->getAttribute('data-lcy-dark-src')==='img/logo-white.png','Header dark logo resolved');
 repairCheck($images->item(1)->getAttribute('data-lcy-light-src')==='img/logo-white.png','White footer logo preserved');
 echo "$n publication repair checks PASS\n";
}finally{$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);foreach($it as $e){if($e->isDir()&&!$e->isLink())rmdir($e->getPathname());else unlink($e->getPathname());}rmdir($root);}
