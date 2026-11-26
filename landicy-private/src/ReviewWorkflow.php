<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
namespace LandiCy;
use RuntimeException;
final class ReviewWorkflow {
    public static function requireReview(string $storage,int $site):void {AiStore::save($storage,'review-'.$site.'.json',['required'=>true,'status'=>'editing']);}
    public static function change(string $storage,array $site,array $pages,array $user,string $operation,string $note=''):void {
        $id=(int)$site['id'];$row=AiStore::read($storage,'review-'.$id.'.json');$hash=AiWorkspace::fingerprint(AiWorkspace::snapshot($storage,$site,$pages));
        if($operation==='submit'){$row=['required'=>true,'status'=>'submitted','hash'=>$hash,'submitted_by'=>(int)$user['id'],'submitted_name'=>$user['name'],'date'=>gmdate('c')];}
        elseif(in_array($operation,['approve','reject'],true)){if($user['role']!=='superadmin')throw new RuntimeException('Solo el superadministrador aprueba o rechaza.');if(($row['status']??'')!=='submitted'||!hash_equals($row['hash'],$hash))throw new RuntimeException('El borrador cambió o no está enviado a revisión. Solicita otra revisión.');$row['status']=$operation==='approve'?'approved':'rejected';$row['reviewed_by']=(int)$user['id'];$row['reviewed_name']=$user['name'];$row['reviewed_at']=gmdate('c');$row['note']=substr($note,0,1000);}
        else throw new RuntimeException('Operación de revisión inválida.');AiStore::audit($storage,$id,$user,'review.'.$operation,['hash'=>$hash,'note'=>substr($note,0,1000)]);AiStore::save($storage,'review-'.$id.'.json',$row);
    }
    public static function assertPublishable(string $storage,array $site,array $pages):void {$r=AiStore::read($storage,'review-'.(int)$site['id'].'.json');if(!$r||empty($r['required']))return;if(($r['status']??'')!=='approved'||!hash_equals($r['hash'],AiWorkspace::fingerprint(AiWorkspace::snapshot($storage,$site,$pages))))throw new RuntimeException('Este borrador necesita revisión y aprobación de su versión actual antes de publicar. Abre IA y revisión.');}
    public static function watch(string $storage,array $site,array $pages,array $user,string $action):void {
        $before=AiWorkspace::snapshot($storage,$site,$pages);$request=bin2hex(random_bytes(8));AiStore::audit($storage,(int)$site['id'],$user,'edit.started',['action'=>$action,'request'=>$request]);
        register_shutdown_function(static function()use($storage,$site,$user,$action,$before,$request):void{try{$now=query('SELECT * FROM sites WHERE id=?',[$site['id']])->fetch();$pages=query('SELECT * FROM pages WHERE site_id=? ORDER BY id',[$site['id']])->fetchAll();$after=AiWorkspace::snapshot($storage,$now?:$site,$pages);$changes=[];foreach(array_unique(array_merge(array_keys($before),array_keys($after))) as $n)if(($before[$n]??null)!==($after[$n]??null))$changes[$n]=['before'=>$before[$n]??null,'after'=>$after[$n]??null];AiStore::audit($storage,(int)$site['id'],$user,$changes?'edit.changed':'edit.completed',['action'=>$action,'request'=>$request,'status'=>http_response_code()?:200,'changes'=>$changes]);}catch(\Throwable){error_log('LandiCy: no se pudo completar la auditoría de una operación; revisar registro privado.');}});
    }
}
