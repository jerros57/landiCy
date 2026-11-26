<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
namespace LandiCy;
/** Forms are inert in editor documents; only explicitly supported endpoints activate on export. */
final class PublicForms {
    public static function endpoint(string $value):string {
        if(!preg_match('~^https://formsubmit\.co/(?:ajax/)?([a-zA-Z0-9._+-]+@[a-zA-Z0-9.-]+)$~D',$value,$m)||!filter_var($m[1],FILTER_VALIDATE_EMAIL))return '';
        return 'https://formsubmit.co/ajax/'.$m[1];
    }
    public static function inert(\DOMDocument $doc):void {
        $x=new \DOMXPath($doc);
        foreach(iterator_to_array($x->query('//form | //*[@data-lcy-form]')) as $form){
            $endpoint=self::endpoint($form->getAttribute('data-lcy-form-endpoint')?:$form->getAttribute('action'));
            if($form->tagName==='form'){$div=$doc->createElement('div');foreach(iterator_to_array($form->attributes) as $a)if(in_array($a->name,['id','class','style','aria-label'],true))$div->setAttribute($a->name,$a->value);while($form->firstChild)$div->appendChild($form->firstChild);$form->parentNode?->replaceChild($div,$form);$form=$div;}
            $form->setAttribute('data-lcy-form','contact');$form->setAttribute('data-lcy-form-endpoint',$endpoint);$form->removeAttribute('action');$form->removeAttribute('method');
            foreach(iterator_to_array($form->getElementsByTagName('*')) as $control){if(!in_array($control->tagName,['input','textarea','select','button'],true))continue;
                $type=strtolower($control->getAttribute('type'));if($control->tagName==='input'&&!in_array($type,['','text','email','tel','url','number','checkbox','radio'],true)){$control->parentNode?->removeChild($control);continue;}
                foreach(['value','form','formaction','formmethod','formenctype','formtarget','autofocus'] as $attr)$control->removeAttribute($attr);
                if($control->tagName==='textarea')$control->textContent='';
                $control->setAttribute('data-lcy-form-control','1');$control->setAttribute('disabled','disabled');
            }
        }
        foreach(iterator_to_array($x->query('//input | //textarea | //select')) as $n)if(!$n->hasAttribute('data-lcy-form-control')||!$x->query('ancestor::*[@data-lcy-form]',$n)->length)$n->parentNode?->removeChild($n);
    }
    public static function activate(\DOMDocument $doc):void {
        $x=new \DOMXPath($doc);
        foreach(iterator_to_array($x->query('//*[@data-lcy-form]')) as $node){$endpoint=self::endpoint($node->getAttribute('data-lcy-form-endpoint'));if($endpoint==='')continue;
            $form=$doc->createElement('form');foreach(iterator_to_array($node->attributes) as $attr)$form->setAttribute($attr->name,$attr->value);
            $form->setAttribute('method','post');$form->setAttribute('action',str_replace('/ajax/','/',$endpoint));while($node->firstChild)$form->appendChild($node->firstChild);$node->parentNode?->replaceChild($form,$node);
            foreach($x->query('.//*[@data-lcy-form-control]',$form) as $control){$control->removeAttribute('disabled');$control->removeAttribute('data-lcy-form-control');if($control->tagName==='input')$control->setAttribute('maxlength',$control->getAttribute('type')==='email'?'254':'160');if($control->tagName==='textarea')$control->setAttribute('maxlength','5000');}
        }
    }
}
