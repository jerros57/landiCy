<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
namespace LandiCy;
use RuntimeException;
final class AiProvider {
    public const PROVIDERS=['openai'=>'OpenAI','anthropic'=>'Claude','gemini'=>'Gemini'];
    public static function request(string $provider,array $cfg,string $system,string $input):array {
        $model=(string)($cfg['model']??'');if(!isset(self::PROVIDERS[$provider])||!preg_match('~^[A-Za-z0-9._-]{1,100}$~D',$model))throw new RuntimeException('Proveedor o modelo inválido.');$key=(string)($cfg['key']??'');if($key===''||preg_match('/[\r\n]/',$key))throw new RuntimeException('Falta una API key válida.');$limit=max(512,min(16000,(int)($cfg['tokens']??6000)));$headers=['Content-Type: application/json'];
        if($provider==='openai'){$url='https://api.openai.com/v1/responses';$headers[]='Authorization: Bearer '.$key;$body=['model'=>$model,'instructions'=>$system,'input'=>$input,'max_output_tokens'=>$limit,'store'=>false,'text'=>['format'=>['type'=>'json_object']]];}
        elseif($provider==='anthropic'){$url='https://api.anthropic.com/v1/messages';$headers[]='x-api-key: '.$key;$headers[]='anthropic-version: 2023-06-01';$body=['model'=>$model,'max_tokens'=>$limit,'system'=>$system,'messages'=>[['role'=>'user','content'=>$input]]];}
        else{$url='https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode($model).':generateContent';$headers[]='x-goog-api-key: '.$key;$body=['systemInstruction'=>['parts'=>[['text'=>$system]]],'contents'=>[['role'=>'user','parts'=>[['text'=>$input]]]],'generationConfig'=>['maxOutputTokens'=>$limit,'responseMimeType'=>'application/json']];}
        return [$url,$headers,$body];
    }
    public static function decode(string $provider,array $response):array {
        $text='';if($provider==='openai'){if(($response['status']??'completed')!=='completed')throw new RuntimeException('Respuesta IA incompleta.');foreach($response['output']??[] as $o)foreach($o['content']??[] as $c)if(($c['type']??'')==='output_text')$text.=$c['text'];$usage=$response['usage']??[];}
        elseif($provider==='anthropic'){if(($response['stop_reason']??'end_turn')!=='end_turn')throw new RuntimeException('Respuesta IA incompleta.');foreach($response['content']??[] as $c)if(($c['type']??'')==='text')$text.=$c['text'];$usage=$response['usage']??[];}
        else{if(($response['candidates'][0]['finishReason']??'STOP')!=='STOP')throw new RuntimeException('Respuesta IA incompleta.');foreach($response['candidates'][0]['content']['parts']??[] as $c)$text.=$c['text']??'';$usage=$response['usageMetadata']??[];}
        $text=preg_replace('~^```(?:json)?\s*|\s*```$~','',trim($text));try{$data=json_decode($text,true,32,JSON_THROW_ON_ERROR);}catch(\Throwable){throw new RuntimeException('El proveedor no devolvió una propuesta JSON válida.');}if(!is_array($data)||!is_array($data['changes']??null))throw new RuntimeException('Propuesta IA inválida.');return ['proposal'=>$data,'usage'=>array_filter($usage,'is_int')];
    }
    public static function generate(string $provider,array $cfg,string $system,string $input):array {
        if(!function_exists('curl_init'))throw new RuntimeException('IA requiere extensión cURL.');[$url,$headers,$body]=self::request($provider,$cfg,$system,$input);$buffer='';$curl=curl_init($url);curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_HTTPHEADER=>$headers,CURLOPT_POSTFIELDS=>json_encode($body,JSON_THROW_ON_ERROR),CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>90,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_WRITEFUNCTION=>static function($c,string $chunk)use(&$buffer):int{if(strlen($buffer)+strlen($chunk)>1048576)return 0;$buffer.=$chunk;return strlen($chunk);}]);$ok=curl_exec($curl);$status=curl_getinfo($curl,CURLINFO_HTTP_CODE);curl_close($curl);if($ok===false||$status<200||$status>=300)throw new RuntimeException('El proveedor IA no completó la solicitud (HTTP '.$status.'). Comprueba modelo, saldo y permisos en su panel.');try{$json=json_decode($buffer,true,64,JSON_THROW_ON_ERROR);}catch(\Throwable){throw new RuntimeException('Respuesta de proveedor inválida.');}return self::decode($provider,$json);
    }
}
