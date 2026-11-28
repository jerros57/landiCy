<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
require __DIR__.'/../landicy-private/src/bootstrap.php';
use LandiCy\LoginThrottle;use LandiCy\PrivateFiles;use LandiCy\Importer;use LandiCy\Media;use LandiCy\DraftCode;
$n=0;$skips=0;function securityCheck(bool $v,string $label):void{global $n;if(!$v)throw new RuntimeException('FAIL '.$label);$n++;echo "PASS $label\n";}
function securityReject(callable $fn,string $label):void{try{$fn();}catch(Throwable){securityCheck(true,$label);return;}throw new RuntimeException('FAIL accepted '.$label);}
$root=sys_get_temp_dir().'/landicy-security-'.bin2hex(random_bytes(8));mkdir($root,0700);$root=realpath($root);$storage=$root.'/storage';mkdir($storage,0700);
try {
 for($i=0;$i<8;$i++)securityCheck(LoginThrottle::reserve($storage,'192.0.2.1','TEST@example.test',1000),'allowed login budget '.($i+1));
 securityCheck(!LoginThrottle::reserve($storage,'192.0.2.1',' test@example.test ',1001),'account normalization prevents bypass');
 securityCheck(LoginThrottle::reserve($storage,'192.0.2.2','test@example.test',1001),'separate address has own pair budget');
 securityCheck(LoginThrottle::reserve($storage,'192.0.2.1','test@example.test',1901),'window expires');
 for($i=0;$i<39;$i++)LoginThrottle::reserve($storage,'192.0.2.1','different-'.$i.'@example.test',1902);
 securityCheck(!LoginThrottle::reserve($storage,'192.0.2.1','new@example.test',1902),'IP budget blocks changing accounts');
 $raw=file_get_contents($storage.'/login-security/attempts.json');securityCheck(!str_contains($raw,'example.test')&&!str_contains($raw,'192.0.2.'),'counters contain no raw emails or addresses');
 foreach(['../secret','/absolute','a/../secret','a//b','a\\b',"a\0b",'a:b'] as $p)securityReject(fn()=>PrivateFiles::path($storage,$p),'private traversal rejected '.bin2hex($p));
 $source=$root.'/input';mkdir($source);mkdir($source.'/nested');file_put_contents($source.'/index.html','<html><body><p>Safe</p></body></html>');file_put_contents($source.'/nested/page.html','<p>Nested</p>');
 $m=Importer::prepareDirectory($storage,1,$source,'');Importer::attach($storage,$m['token'],1,1);
 securityCheck(str_contains(file_get_contents(Importer::file($storage,1,'nested/page.html')),'Nested'),'ordinary nested import readable');
 securityReject(fn()=>Importer::file($storage,1,'../secret.html'),'import traversal rejected');
 securityReject(fn()=>Importer::pending($storage,$m['token'],2),'pending import rejects other owner');
 DraftCode::write($storage,1,'css/custom.css','p{color:red}',[]);securityCheck(DraftCode::read($storage,1)['css/custom.css']==='p{color:red}','ordinary draft code readable');
 if(PHP_OS_FAMILY==='Windows'){$skips++;echo "SKIP symlink fixtures require Linux\n";}else{
  securityCheck((fileperms($storage.'/login-security/attempts.json')&0777)===0600,'throttle file private');
  $external=$root.'/external';mkdir($external);file_put_contents($external.'/page.html','PRIVATE');
  $nested=$storage.'/imported/1/files/nested';rename($nested,$nested.'-saved');symlink($external,$nested);
  securityReject(fn()=>Importer::file($storage,1,'nested/page.html'),'import rejects intermediate symlink');unlink($nested);rename($nested.'-saved',$nested);
  $manifest=$storage.'/imported/1/manifest.json';rename($manifest,$manifest.'.saved');symlink($manifest.'.saved',$manifest);securityReject(fn()=>Importer::manifest($storage,1),'manifest symlink rejected');unlink($manifest);rename($manifest.'.saved',$manifest);
  mkdir($storage.'/media');$name=str_repeat('a',24).'.png';file_put_contents($external.'/'.$name,'PRIVATE');symlink($external,$storage.'/media/1');securityReject(fn()=>Media::read($storage,1,$name),'media rejects intermediate symlink');securityReject(fn()=>Media::list($storage,1),'media listing rejects linked folder');unlink($storage.'/media/1');
  $draft=$storage.'/draft-code/1.json';rename($draft,$draft.'.saved');symlink($draft.'.saved',$draft);securityReject(fn()=>DraftCode::read($storage,1),'draft code symlink rejected');unlink($draft);rename($draft.'.saved',$draft);
  rename($storage.'/login-security',$storage.'/login-security-saved');symlink($external,$storage.'/login-security');securityReject(fn()=>LoginThrottle::reserve($storage,'192.0.2.9','a@example.test'),'login storage symlink rejected');unlink($storage.'/login-security');rename($storage.'/login-security-saved',$storage.'/login-security');
 }
 echo "$n security checks PASS; $skips skipped\n";
}finally{Importer::remove($root);}
