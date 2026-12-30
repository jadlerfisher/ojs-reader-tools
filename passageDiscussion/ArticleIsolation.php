<?php
namespace APP\plugins\generic\passageDiscussion;

/** Keep the published text and HTML structure while isolating active media.
 * The downloadable original is separate from the embedded reading view. */
final class ArticleIsolation
{
    private const TAGS='main header footer article section div figure figcaption p a img span em b i strong u small sub sup br hr blockquote h1 h2 h3 h4 h5 h6 table caption thead tbody tfoot tr th td ul li ol dl dt dd center pre code video source track audio time cite q abbr';
    public static function clean(string $source): string
    {
        $doc=new \DOMDocument();
        $doc->loadHTML('<meta charset="utf-8"><body>'.$source.'</body>',LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
        $body=$doc->getElementsByTagName('body')->item(0);
        if (!$body) return '';
        // Older Word exports use named anchors. Keep only unambiguous, cited
        // bookmarks and never allow arbitrary name attributes into the reader.
        $ids=$names=$referenced=[];
        foreach($body->getElementsByTagName('*') as $node) {
            if($node->hasAttribute('id')) $ids[$node->getAttribute('id')]=true;
            if($node->tagName!=='a') continue;
            $name=$node->getAttribute('name');
            if(preg_match('/^_bookmark[0-9]+$/D',$name)) $names[$name]=($names[$name]??0)+1;
            $href=$node->getAttribute('href');
            if(preg_match('/^#_bookmark[0-9]+$/D',$href)) $referenced[substr($href,1)]=true;
        }
        foreach($body->getElementsByTagName('a') as $a) {
            $key=$a->getAttribute('name');
            if(isset($referenced[$key]) && ($names[$key]??0)===1 && !isset($ids[$key]) && !$a->hasAttribute('id')) {
                $a->setAttribute('id',$key);
            }
        }
        $tags=explode(' ',self::TAGS);
        foreach (iterator_to_array($body->getElementsByTagName('*')) as $node) {
            $tag=strtolower($node->tagName);
            if (!in_array($tag,$tags,true)) { $node->parentNode?->removeChild($node);continue; }
            foreach (iterator_to_array($node->attributes) as $attr) {
                $name=strtolower($attr->name);
                $value=trim($attr->value);
                if (in_array($name,['id','class','lang','title','alt','width','height','scope','colspan','rowspan','start','controls','preload','type','dir','aria-label','aria-hidden','role','loading','datetime'],true)) continue;
                if (in_array($name,['href','src','poster'],true) && !preg_match('/[\x00-\x1f\\\\]/',$value)
                    && preg_match('~^(?:https?://|/(?!/)|[.]{1,2}/|#|mailto:|[\w-]+(?:[./]|$))~i',$value) &&
                    (!preg_match('/^[^?#\/]*:/',$value)||preg_match('~^(?:https?://|mailto:)~i',$value))) continue;
                $node->removeAttributeNode($attr);
            }
        }
        $safe='';
        foreach($body->childNodes as $child) $safe.=$doc->saveHTML($child);
        return $safe;
    }
}
