<?php

namespace App\Services;

/** Public rich text contains formatting only, never editor scripts/attributes. */
class ProductDescription
{
    private const TAGS=['p','h2','h3','h4','h5','h6','br','ul','ol','li','strong','b','em','i','u','s','blockquote','table','thead','tbody','tfoot','tr','th','td','caption','a','img','hr'];
    private const DROP=['script','style','iframe','object','embed','svg','math','form','input','button','textarea','select','template','noscript','head'];

    public function html(string $source): string
    {
        if (trim($source)==='') return '';
        if (!preg_match('/<[a-z][\s\S]*>/i',$source)) return '<p>'.nl2br(e($source)).'</p>';
        $dom=new \DOMDocument();$previous=libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><html><body>'.$source.'</body></html>',LIBXML_NONET);
        libxml_clear_errors();libxml_use_internal_errors($previous);
        $body=$dom->getElementsByTagName('body')->item(0);
        return $body ? $this->children($body) : '';
    }

    public function text(string $safeHtml): string
    {
        return trim(html_entity_decode(strip_tags(preg_replace('~</(?:p|h[2-6]|li|tr)>|<br\s*/?>~i',"\n",$safeHtml)),ENT_QUOTES|ENT_HTML5,'UTF-8'));
    }

    private function children(\DOMNode $node): string
    {
        $html='';foreach($node->childNodes as $child)$html.=$this->node($child);return $html;
    }

    private function node(\DOMNode $node): string
    {
        if ($node instanceof \DOMText) return e($node->textContent);
        if (!$node instanceof \DOMElement) return '';
        $tag=strtolower($node->tagName);
        if(in_array($tag,self::DROP,true)) return '';
        if(!in_array($tag,self::TAGS,true)) return $this->children($node);
        $attributes='';
        foreach(['title','alt'] as $key)if($node->hasAttribute($key))$attributes.=' '.$key.'="'.e($node->getAttribute($key)).'"';
        if($tag==='a' && $this->url($node->getAttribute('href')))$attributes.=' href="'.e(trim($node->getAttribute('href'))).'" rel="noopener noreferrer"';
        if($tag==='img') {
            if(!$this->url($node->getAttribute('src'),true))return '';
            $attributes.=' src="'.e(trim($node->getAttribute('src'))).'" loading="lazy"';
        }
        if(in_array($tag,['td','th'],true))foreach(['colspan','rowspan'] as $key){$value=$node->getAttribute($key);if(ctype_digit($value)&&(int)$value>0&&(int)$value<=20)$attributes.=' '.$key.'="'.$value.'"';}
        if(in_array($tag,['br','img','hr'],true))return '<'.$tag.$attributes.'>';
        return '<'.$tag.$attributes.'>'.$this->children($node).'</'.$tag.'>';
    }

    private function url(string $url,bool $image=false): bool
    {
        $url=trim($url);
        if(preg_match('/[\x00-\x20\x7f\\\\]/',$url))return false;
        return preg_match($image?'~^(?:https?://[^/]+|/(?!/))~i':'~^(?:https?://[^/]+|/(?!/)|#|mailto:|tel:)~i',$url)===1;
    }
}
