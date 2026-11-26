<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);require __DIR__.'/../landicy-private/src/bootstrap.php';
use LandiCy\AiChat;
$n=0;function widgetCheck(bool $x,string $s):void{global $n;if(!$x)throw new RuntimeException($s);$n++;echo "PASS $s\n";}
$user=['id'=>2,'role'=>'editor'];$good=['providers'=>['openai'=>['enabled'=>true,'key'=>'synthetic-key','model'=>'test-model']],'grants'=>[1=>['enabled'=>true,'users'=>[2]]]];
widgetCheck(AiChat::allowed($good,1,$user,true),'Approved user and site with active key allowed');
foreach(['missing-key','disabled-provider','missing-model','disabled-site','unapproved-user','unknown-provider'] as $case){$s=$good;switch($case){case 'missing-key':$s['providers']['openai']['key']='';break;case 'disabled-provider':$s['providers']['openai']['enabled']=false;break;case 'missing-model':$s['providers']['openai']['model']='';break;case 'disabled-site':$s['grants'][1]['enabled']=false;break;case 'unapproved-user':$s['grants'][1]['users']=[];break;case 'unknown-provider':$s['providers']=['other'=>$s['providers']['openai']];break;}widgetCheck(!AiChat::allowed($s,1,$user,true),'Widget denied: '.$case);}
widgetCheck(!AiChat::allowed($good,1,$user,false),'Unassigned editor denied');widgetCheck(!AiChat::allowed($good,2,$user,true),'Other site requires its own approval');widgetCheck(!AiChat::allowed($good,1,['id'=>2,'role'=>'guest'],true),'Unknown role denied');widgetCheck(!AiChat::allowed($good,1,['id'=>1,'role'=>'superadmin'],true),'Superadmin also requires explicit AI grant');widgetCheck(!AiChat::allowed([],1,$user,true),'Fresh installation hides widget');echo "$n widget authorization checks PASS\n";
