<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
namespace LandiCy;
use RuntimeException;use InvalidArgumentException;
final class AiWorkspace {
    public static function catalog(string $storage,int $site,array $pages):array {
        $out=[];$manifest=Importer::manifest($storage,$site);foreach($manifest['files']??[] as $path)if(preg_match('/\.(?:html?|css)$/i',$path)&&filesize(Importer::file($storage,$site,$path))<=120000)$out['imported/'.$path]=(string)file_get_contents(Importer::file($storage,$site,$path));
        foreach(DraftCode::read($storage,$site) as $path=>$contents)if(DraftCode::allowed($path,$pages))$out['code/'.$path]=$contents;
        foreach($pages as $page){$blocks=json_data($page['draft_json']);if(!(count($blocks)===1&&($blocks[0]['type']??'')==='imported'))$out['pages/'.$page['slug'].'.json']=json_encode($blocks,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);}
        ksort($out);return $out;
    }
    public static function snapshot(string $storage,array $site,array $pages):array {
        $state=['site'=>hash('sha256',json_encode([$site['id'],$site['name'],$site['theme_json']],JSON_THROW_ON_ERROR))];foreach($pages as $p)$state['page:'.$p['id']]=hash('sha256',json_encode([$p['slug'],$p['title'],$p['draft_version'],$p['draft_json']],JSON_THROW_ON_ERROR));foreach(Importer::manifest($storage,(int)$site['id'])['files']??[] as $n)$state['imported/'.$n]=hash_file('sha256',Importer::file($storage,(int)$site['id'],$n));$state['code']=CanvasUI::codeHash($storage,(int)$site['id']);$media=$storage.'/media/'.(int)$site['id'];foreach(glob($media.'/*')?:[] as $f)if(is_file($f)&&!is_link($f))$state['media/'.basename($f)]=hash_file('sha256',$f);ksort($state);return $state;
    }
    public static function fingerprint(array $state):string {ksort($state);return hash('sha256',json_encode($state,JSON_THROW_ON_ERROR));}
    public static function javascript(string $contents):void {
        if(!extension_loaded('mbstring'))throw new RuntimeException('El validador JavaScript requiere mbstring.');
        try{\Peast\Peast::latest($contents,['sourceType'=>'script'])->parse();}catch(\Throwable){throw new InvalidArgumentException('La propuesta contiene JavaScript con errores de sintaxis.');}
    }
    public static function normalize(string $name,string $contents,array $pages):string {
        if(strlen($contents)>120000||str_contains($contents,'<?')||str_contains($contents,"\0"))throw new InvalidArgumentException('Contenido demasiado grande o código de servidor no permitido.');
        if(str_starts_with($name,'imported/')){$path=substr($name,9);if(preg_match('/\.html?$/i',$path))return Importer::constrain(Importer::html($contents),$path);if(str_ends_with($path,'.css')){self::css($contents);return Importer::constrain(Importer::css($contents),$path);}throw new InvalidArgumentException('Solo HTML y CSS de la copia adjunta.');}
        if(str_starts_with($name,'code/')){$file=substr($name,5);if(!DraftCode::allowed($file,$pages))throw new InvalidArgumentException('Código fuera del sitio.');if($file==='js/custom.js')self::javascript($contents);if($file==='css/custom.css')self::css($contents);return DraftCode::normalize($file,$contents);}
        if(preg_match('~^pages/([a-z0-9-]+)\.json$~D',$name,$m)&&in_array($m[1],array_column($pages,'slug'),true))return json_encode(Builder::normalize(json_data($contents)),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        throw new InvalidArgumentException('Archivo fuera de la propuesta.');
    }
    private static function css(string $contents):void {$plain=preg_replace('~/\*.*?\*/|"(?:\\\\.|[^"\\\\])*"|\x27(?:\\\\.|[^\x27\\\\])*\x27~s','',$contents);$depth=0;foreach(str_split($plain??'') as $c){if($c==='{')$depth++;if($c==='}'&&--$depth<0)throw new InvalidArgumentException('CSS con llaves desbalanceadas.');}if($depth!==0)throw new InvalidArgumentException('CSS con llaves desbalanceadas.');}
    public static function checked(array $data,array $context,array $pages):array {
        if(!is_array($data['changes']??null)||!array_is_list($data['changes'])||count($data['changes'])<1||count($data['changes'])>8)throw new InvalidArgumentException('La propuesta debe modificar entre 1 y 8 archivos.');$changes=[];$bytes=0;foreach($data['changes'] as $change){$name=$change['path']??null;$value=$change['content']??null;if(!is_string($name)||!array_key_exists($name,$context)||!is_string($value)||isset($changes[$name]))throw new InvalidArgumentException('La IA intentó modificar un archivo fuera de los seleccionados.');$normalized=self::normalize($name,$value,$pages);$bytes+=strlen($normalized);if($bytes>350000)throw new InvalidArgumentException('Propuesta demasiado grande.');if($normalized!==$context[$name])$changes[$name]=['before'=>$context[$name],'after'=>$normalized];}if(!$changes)throw new InvalidArgumentException('La propuesta no contiene cambios.');return $changes;
    }
    public static function proposal(string $storage,int $site,string $id):array {if(!preg_match('/^[a-f0-9]{32}$/D',$id))throw new InvalidArgumentException('Propuesta inválida.');$p=AiStore::read($storage,'proposal-'.$id.'.json');if(($p['site']??0)!==$site)throw new InvalidArgumentException('Propuesta ajena al sitio.');return $p;}
    public static function proposals(string $storage,int $site):array {$out=[];foreach(glob(AiStore::root($storage).'/proposal-*.json')?:[] as $f){if(is_link($f))continue;$p=AiStore::read($storage,basename($f));if(($p['site']??0)===$site)$out[]=$p;}usort($out,fn($a,$b)=>strcmp($b['date'],$a['date']));return $out;}
    public static function apply(string $storage,array $site,array $pages,array $user,string $id):void {
        $siteId=(int)$site['id'];$p=self::proposal($storage,$siteId,$id);if($p['status']!=='proposed')throw new RuntimeException('Propuesta ya procesada.');if((int)$p['user']!==(int)$user['id']&&$user['role']!=='superadmin')throw new RuntimeException('Solo el autor o superadministrador puede aplicar esta propuesta.');if(!hash_equals($p['base'],self::fingerprint(self::snapshot($storage,$site,$pages))))throw new RuntimeException('El borrador cambió. Genera una nueva propuesta para conservar los cambios recientes.');$catalog=self::catalog($storage,$siteId,$pages);foreach($p['changes'] as $n=>$v)if(!isset($catalog[$n])||$catalog[$n]!==$v['before'])throw new RuntimeException('Propuesta alterada o incompatible.');
        $canvas=null;$importRoot=$storage.'/imported/'.$siteId;if(is_dir($importRoot)){$canvas=fopen($importRoot.'/.canvas.lock','c');if(!$canvas||!flock($canvas,LOCK_EX|LOCK_NB))throw new RuntimeException('Lienzo ocupado.');}if(!hash_equals($p['base'],self::fingerprint(self::snapshot($storage,$site,$pages))))throw new RuntimeException('El borrador cambió.');
        $original=[];$codeFile=DraftCode::path($storage,$siteId);$codeBefore=is_file($codeFile)?file_get_contents($codeFile):null;
        ReviewWorkflow::requireReview($storage,$siteId);
        AiStore::audit($storage,$siteId,$user,'ai.apply.started',['proposal'=>$id,'files'=>array_keys($p['changes'])]);
        try{db()->beginTransaction();foreach($p['changes'] as $n=>$v){if(str_starts_with($n,'imported/')){$path=substr($n,9);$file=Importer::file($storage,$siteId,$path);$original[$file]=file_get_contents($file);self::write($file,$v['after']);}elseif(str_starts_with($n,'code/'))self::code($storage,$siteId,substr($n,5),$v['after']);else{foreach($pages as $page)if($n==='pages/'.$page['slug'].'.json'){$stmt=query('UPDATE pages SET draft_json=?,draft_version=draft_version+1,edited_by=? WHERE id=? AND site_id=? AND draft_version=?',[$v['after'],$user['id'],$page['id'],$siteId,$page['draft_version']]);if($stmt->rowCount()!==1)throw new RuntimeException('Edición simultánea.');query('INSERT INTO revisions(page_id,version,blocks_json,author_id) VALUES(?,?,?,?)',[$page['id'],(int)$page['draft_version']+1,$v['after'],$user['id']]);}}}db()->commit();}
        catch(\Throwable $e){if(db()->inTransaction())db()->rollBack();foreach($original as $file=>$value)self::write($file,$value);if($codeBefore!==null)self::write($codeFile,$codeBefore);elseif(is_file($codeFile))unlink($codeFile);AiStore::audit($storage,$siteId,$user,'ai.apply.failed',['proposal'=>$id]);throw $e;}
        $p['status']='applied';$p['applied']=gmdate('c');AiStore::save($storage,'proposal-'.$id.'.json',$p);ReviewWorkflow::requireReview($storage,$siteId);AiStore::audit($storage,$siteId,$user,'ai.applied',['proposal'=>$id,'provider'=>$p['provider'],'model'=>$p['model'],'files'=>array_keys($p['changes'])]);
    }
    private static function code(string $storage,int $site,string $name,string $contents):void {
        $file=DraftCode::path($storage,$site);if(!is_dir(dirname($file)))mkdir(dirname($file),0700,true);$all=DraftCode::read($storage,$site);if(is_file($file)){$history=dirname($file).'/history/'.$site;if(!is_dir($history))mkdir($history,0700,true);if(!copy($file,$history.'/'.gmdate('YmdHis').'-'.bin2hex(random_bytes(6)).'.json'))throw new RuntimeException('No se pudo respaldar código.');}$all[$name]=$contents;self::write($file,json_encode($all,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
    }
    public static function write(string $file,string $contents):void {if(is_link($file))throw new RuntimeException('Archivo inseguro.');$t=tempnam(dirname($file),'.ai-');try{if(file_put_contents($t,$contents)!==strlen($contents)||!chmod($t,0600)||!rename($t,$file))throw new RuntimeException('Error guardando borrador.');}finally{if(is_file($t))unlink($t);}}
}
