<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
require __DIR__.'/../landicy-private/src/bootstrap.php';
use LandiCy\Deployment;
use LandiCy\Access;
$count=0;
function check065(bool $ok,string $label):void {global $count;if(!$ok)throw new RuntimeException($label);$count++;echo "PASS $label\n";}
function rejects065(callable $fn,string $label):void {try{$fn();}catch(RuntimeException|InvalidArgumentException $e){check065(true,$label);return;}throw new RuntimeException('Expected rejection: '.$label);}
$root=realpath(sys_get_temp_dir()).'/landicy-deploy-065-'.bin2hex(random_bytes(6));
foreach(['','/storage','/web','/web/css','/candidate','/candidate/css','/other'] as $part)mkdir($root.$part,0700);
try{
    file_put_contents($root.'/web/index.html','OLD HOME');file_put_contents($root.'/web/css/site.css','old css');file_put_contents($root.'/web/other-site.html','DO NOT TOUCH');
    file_put_contents($root.'/candidate/index.html','NEW HOME');file_put_contents($root.'/candidate/css/site.css','new css');file_put_contents($root.'/candidate/about.html','NEW PAGE');
    $config=['publish_targets'=>['main'=>['site_id'=>7,'domain'=>'example.test','root'=>$root.'/web','files'=>['index.html','css/site.css','about.html']]]];
    $target=Deployment::targets($config,7)['main'];
    check065(Deployment::targets($config,8)===[],'Target bound to one project');
    foreach(['live-copy','publish-review','live-site','deploy-confirm','deploy-rollback'] as $action){check065(Access::allows($action,'superadmin'),'Superadmin '.$action);check065(!Access::allows($action,'admin')&&!Access::allows($action,'editor'),'Secondary roles blocked '.$action);}
    foreach(['../index.html','landicy-admin/index.html','.htaccess','config.php','a.php','ux day/index.html'] as $path)check065(!Deployment::safe($path),'Reject unsafe path '.$path);
    $plan=Deployment::prepare($root.'/storage',7,10,'main',$target,$root.'/candidate');
    check065(file_get_contents($root.'/web/index.html')==='OLD HOME'&&!file_exists($root.'/web/about.html'),'Review writes no public files');
    check065($plan['changes']['about.html']['before']===null&&count($plan['changes'])===3,'Review identifies additions and replacements');
    rejects065(fn()=>Deployment::read($root.'/storage',$plan['token'],7,11),'Review belongs to its actor');
    rejects065(fn()=>Deployment::apply($root.'/storage',$plan['token'],7,10,$target,'wrong.test',$root.'/candidate'),'Exact domain confirmation required');
    file_put_contents($root.'/candidate/index.html','CHANGED DRAFT');
    rejects065(fn()=>Deployment::apply($root.'/storage',$plan['token'],7,10,$target,'example.test',$root.'/candidate'),'Reject changed draft after review');file_put_contents($root.'/candidate/index.html','NEW HOME');
    file_put_contents($root.'/web/index.html','EXTERNAL CHANGE');
    rejects065(fn()=>Deployment::apply($root.'/storage',$plan['token'],7,10,$target,'example.test',$root.'/candidate'),'Reject changed public file');file_put_contents($root.'/web/index.html','OLD HOME');
    $modified=$target;$modified['domain']='other.test';rejects065(fn()=>Deployment::apply($root.'/storage',$plan['token'],7,10,$modified,'other.test',$root.'/candidate'),'Reject changed target configuration');
    $bad=$target;$bad['files']=['index.html'];rejects065(fn()=>Deployment::prepare($root.'/storage',7,10,'main',$bad,$root.'/candidate'),'Every output path requires explicit ownership');
    $p=Deployment::apply($root.'/storage',$plan['token'],7,10,$target,'example.test',$root.'/candidate');
    check065($p['status']==='published'&&file_get_contents($root.'/web/index.html')==='NEW HOME','Publish reviewed candidate');
    check065(file_get_contents($root.'/web/about.html')==='NEW PAGE'&&file_get_contents($root.'/web/css/site.css')==='new css','Install new and nested files');
    check065(file_get_contents($root.'/web/other-site.html')==='DO NOT TOUCH','Unrelated files unchanged');
    check065(file_get_contents($root.'/storage/publications/'.$plan['token'].'/backup/index.html')==='OLD HOME','Verified private recovery copy');
    rejects065(fn()=>Deployment::apply($root.'/storage',$plan['token'],7,10,$target,'example.test',$root.'/candidate'),'Cannot replay approved plan');
    file_put_contents($root.'/web/index.html','LATER CHANGE');
    rejects065(fn()=>Deployment::rollback($root.'/storage',$plan['token'],7,$target,'example.test'),'Recovery preserves later changes');file_put_contents($root.'/web/index.html','NEW HOME');
    $p=Deployment::rollback($root.'/storage',$plan['token'],7,$target,'example.test');
    check065($p['status']==='restored'&&file_get_contents($root.'/web/index.html')==='OLD HOME','Restore previous homepage');
    check065(!file_exists($root.'/web/about.html')&&file_get_contents($root.'/web/css/site.css')==='old css','Remove only introduced file and restore nested resource');
    check065(file_get_contents($root.'/web/other-site.html')==='DO NOT TOUCH','Recovery leaves unrelated web intact');
    check065(count(Deployment::history($root.'/storage',7))===1&&Deployment::history($root.'/storage',8)===[],'History isolated by project');
    $plan=Deployment::prepare($root.'/storage',7,10,'main',$target,$root.'/candidate');$state=$root.'/storage/publications/'.$plan['token'].'/plan.json';$expired=$plan;$expired['expires']=time()-1;file_put_contents($state,json_encode($expired));
    rejects065(fn()=>Deployment::apply($root.'/storage',$plan['token'],7,10,$target,'example.test',$root.'/candidate'),'Expired review blocked');
    if(function_exists('symlink')&&@symlink($root.'/other',$root.'/web/linked')){file_put_contents($root.'/candidate/linked.html','x');$sy=$target;$sy['files'][]='linked/home.html';mkdir($root.'/candidate/linked');file_put_contents($root.'/candidate/linked/home.html','x');unlink($root.'/candidate/linked.html');rejects065(fn()=>Deployment::prepare($root.'/storage',7,10,'main',$sy,$root.'/candidate'),'Reject linked target directory');unlink($root.'/web/linked');}
    $copy=\LandiCy\Importer::prepareSelectedDirectory($root.'/storage',10,$root.'/web',['index.html','css/site.css']);
    check065(count($copy['files'])===2&&!in_array('other-site.html',$copy['files'],true),'Live copy includes only explicit public files');
    rejects065(fn()=>\LandiCy\Importer::prepareSelectedDirectory($root.'/storage',10,$root.'/web',['../index.html']),'Live copy rejects traversal');
    rejects065(fn()=>\LandiCy\Importer::prepareSelectedDirectory($root.'/storage',10,$root.'/web',['config.php']),'Live copy rejects credentials and PHP');
    check065(!str_contains(file_get_contents(__DIR__.'/../landicy-private/src/Deployment.php'),'public_html'),'No assumed hosting root in deployment engine');
    echo "$count publication checks PASS\n";
}finally{
    $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);foreach($it as $entry){if($entry->isLink()||$entry->isFile())unlink($entry->getPathname());else rmdir($entry->getPathname());}rmdir($root);
}
