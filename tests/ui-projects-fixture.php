<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$base=realpath($argv[2]??'');if(!$base||is_link($base))throw new RuntimeException('Use an existing private fixture directory');
spl_autoload_register(static function(string $name):void{if(str_starts_with($name,'LandiCy\\'))require __DIR__.'/../landicy-private/src/'.substr($name,8).'.php';});
foreach(['/storage','/web'] as $part)if(!is_dir($base.$part))mkdir($base.$part,0700);
$fixture=['storage'=>$base.'/storage','source_url'=>'https://example.test/source','publish_targets'=>['main'=>['site_id'=>0,'selectable'=>true,'domain'=>'example.test','root'=>$base.'/web','files'=>['index.html']]]];
function config():array{global $fixture;return $fixture;}
function e(mixed $value):string{return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function message(?string $value=null):?string{return null;}
function csrf_field():string{return '<input type="hidden" name="csrf" value="synthetic-token">';}
function query(string $sql,array $args=[]):object{if($sql!=='SELECT id,name FROM sites ORDER BY name,id')throw new RuntimeException('Unexpected fixture query');return new class{public function fetchAll():array{return [['id'=>1,'name'=>'Proyecto A'],['id'=>2,'name'=>'Proyecto B'],['id'=>3,'name'=>'Archivado']];}};}
if(!LandiCy\DraftTrash::contains($fixture['storage'],3))LandiCy\DraftTrash::change($fixture['storage'],3,1,false);
$user=['id'=>1,'name'=>'Administrador de prueba','role'=>'superadmin'];
if(($argv[1]??'')==='center')LandiCy\PublicationUI::center($user);
if(($argv[1]??'')==='settings')LandiCy\SiteIdentity::handle(['id'=>1,'name'=>'Comunidad <UX>'],$user,false);
throw new RuntimeException('Use center or settings');
