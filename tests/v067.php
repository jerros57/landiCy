<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
require __DIR__.'/../landicy-private/src/bootstrap.php';
use LandiCy\SiteIdentity;use LandiCy\PublicationDestinations;use LandiCy\Deployment;use LandiCy\Access;
$n=0;function check067(bool $ok,string $label):void{global $n;if(!$ok)throw new RuntimeException($label);$n++;echo "PASS $label\n";}
function rejects067(callable $fn,string $label):void{try{$fn();}catch(RuntimeException|InvalidArgumentException $e){check067(true,$label);return;}throw new RuntimeException('Expected rejection: '.$label);}
check067(SiteIdentity::name('  herUX comunidad  ')==='herUX comunidad','Trim site name');
check067(SiteIdentity::name('Diseño inclusivo 🌷')==='Diseño inclusivo 🌷','Unicode site names');
foreach(['','x',str_repeat('a',121),"line\nbreak","\x00unsafe","\xFF"] as $value)rejects067(fn()=>SiteIdentity::name($value),'Invalid name rejected');
check067(strlen(SiteIdentity::name(str_repeat('a',120)))===120,'Name length boundary');
check067(e(SiteIdentity::name('<script>alert(1)</script>'))==='&lt;script&gt;alert(1)&lt;/script&gt;','Names remain escaped at output');
check067(SiteIdentity::token(['id'=>1,'name'=>'one'])!==SiteIdentity::token(['id'=>1,'name'=>'two']),'Rename token detects concurrent name changes');
check067(SiteIdentity::token(['id'=>1,'name'=>'one'])!==SiteIdentity::token(['id'=>2,'name'=>'one']),'Rename token bound to project');
foreach(['site-settings','publication-center'] as $a){check067(Access::allows($a,'superadmin'),'Superadmin '.$a);check067(!Access::allows($a,'admin')&&!Access::allows($a,'editor'),'Secondary roles denied '.$a);}
$root=realpath(sys_get_temp_dir()).'/landicy-global-067-'.bin2hex(random_bytes(6));foreach(['','/storage','/web','/web/imported','/web/temp','/candidate','/candidate/imported','/candidate/img'] as $d)mkdir($root.$d,0700);
try{
 file_put_contents($root.'/web/index.html','original');file_put_contents($root.'/web/temp/other.html','protected');
 $base=['site_id'=>3,'domain'=>'example.test','root'=>$root.'/web','files'=>['index.html']];
 $global=$base+['selectable'=>true,'allow_new_pages'=>true,'allow_new_media'=>true,'new_file_prefixes'=>['imported/']];$global['site_id']=0;
 $cfg=['publish_targets'=>['old'=>$base,'main'=>$global]];
 $all=PublicationDestinations::all($cfg);$choices=PublicationDestinations::choices($all);
 check067(array_keys($choices)===['main'],'Picker prefers verified global destination and removes duplicates');
 check067(isset($all['old'],$all['main']),'Old target keys retained for existing review and recovery');
 check067(Deployment::targets($cfg,99)===[]&&isset($choices['main']),'Any project can choose a verified destination without a project binding');
 file_put_contents($root.'/candidate/index.html','project 99');file_put_contents($root.'/candidate/blog.html','new page');file_put_contents($root.'/candidate/imported/design.css','body{}');$image='img/'.str_repeat('a',24).'.png';file_put_contents($root.'/candidate/'.$image,'synthetic png');
 $target=$choices['main'];$plan=Deployment::prepare($root.'/storage',99,1,'main',$target,$root.'/candidate');
 check067(count($plan['changes'])===4&&$plan['site']===99,'Review accepts another project and its new approved page/media/assets');
 check067(file_get_contents($root.'/web/index.html')==='original','Choosing another project does not publish it');
 mkdir($root.'/candidate/temp');file_put_contents($root.'/candidate/temp/other.html','unsafe');rejects067(fn()=>Deployment::prepare($root.'/storage',99,1,'main',$target,$root.'/candidate'),'Existing unrelated file cannot be overwritten');unlink($root.'/candidate/temp/other.html');
 file_put_contents($root.'/candidate/temp/new.html','unsafe');rejects067(fn()=>Deployment::prepare($root.'/storage',99,1,'main',$target,$root.'/candidate'),'Unverified new folders cannot be populated');unlink($root.'/candidate/temp/new.html');rmdir($root.'/candidate/temp');
 file_put_contents($root.'/web/imported/unknown.css','unrelated');file_put_contents($root.'/candidate/imported/unknown.css','unsafe');rejects067(fn()=>Deployment::prepare($root.'/storage',99,1,'main',$target,$root.'/candidate'),'New-file prefix cannot overwrite an existing unowned file');unlink($root.'/candidate/imported/unknown.css');
 file_put_contents($root.'/candidate/img/unverified.png','unsafe');rejects067(fn()=>Deployment::prepare($root.'/storage',99,1,'main',$target,$root.'/candidate'),'Unverified new image names rejected');unlink($root.'/candidate/img/unverified.png');
 Deployment::apply($root.'/storage',$plan['token'],99,1,$target,'example.test',$root.'/candidate');
 check067(file_get_contents($root.'/web/index.html')==='project 99','Confirmed chosen project published');
 check067(is_file($root.'/web/blog.html')&&is_file($root.'/web/'.$image),'New page and project media published');
 file_put_contents($root.'/candidate/blog.html','updated by project 100');file_put_contents($root.'/candidate/index.html','project 100');
 $next=Deployment::prepare($root.'/storage',100,1,'main',$target,$root.'/candidate');check067($next['changes']['blog.html']['before']!==null,'Previously published assets are recognized across selected projects');
 Deployment::apply($root.'/storage',$next['token'],100,1,$target,'example.test',$root.'/candidate');
 check067(file_get_contents($root.'/web/index.html')==='project 100','Superadmin can replace the primary project after a new review');
 Deployment::rollback($root.'/storage',$next['token'],100,$target,'example.test');check067(file_get_contents($root.'/web/index.html')==='project 99','Recovery restores previously chosen project');
 Deployment::rollback($root.'/storage',$plan['token'],99,$target,'example.test');check067(file_get_contents($root.'/web/index.html')==='original'&&!file_exists($root.'/web/blog.html')&&!file_exists($root.'/web/'.$image),'Original restored and only introduced resources removed');
 check067(file_get_contents($root.'/web/temp/other.html')==='protected'&&file_get_contents($root.'/web/imported/unknown.css')==='unrelated','Other sites and unowned resources unchanged');
 $changed=$target;$changed['root']=$root.'/candidate';rejects067(fn()=>Deployment::prepare($root.'/storage',100,1,'main',$changed,$root.'/candidate'),'Ownership records do not leak across roots');
 echo "$n global publication and identity checks PASS\n";
}finally{$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);foreach($it as $e){if($e->isFile()||$e->isLink())unlink($e->getPathname());else rmdir($e->getPathname());}rmdir($root);}
