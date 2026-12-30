<?php
namespace APP\plugins\generic\citationReview;

/** Finds external citations using only public DOIs and work IDs. No OJS or database access. */
final class Discovery
{
    private array $references = [];
    private int $started;

    public function __construct(private ?\Closure $fixture = null, private array $issns = [], private string $apiKey = '')
    {
        $this->started = time();
    }

    private function fetch(string $url): array
    {
        if ($this->fixture) return ($this->fixture)($url);
        if (time()-$this->started > 900) throw new \RuntimeException('Scan time limit');
        foreach ([2,8,0] as $delay) {
            $curl = curl_init($url);
            $body = '';
            $retry = 0;
            curl_setopt_array($curl, [
                CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS, CURLOPT_FOLLOWLOCATION=>false,
                CURLOPT_CONNECTTIMEOUT=>8, CURLOPT_TIMEOUT=>30,
                CURLOPT_USERAGENT=>'OJS-CitationReview/1.0 (Open Journal Systems)',
                CURLOPT_HTTPHEADER=>['Accept: application/json'], CURLOPT_ENCODING=>'',
                CURLOPT_HEADERFUNCTION=>static function($c,$line) use (&$retry) {
                    if (preg_match('/^Retry-After:\s*(\d+)/i',$line,$m)) $retry=min(60,(int)$m[1]);
                    return strlen($line);
                },
                CURLOPT_WRITEFUNCTION=>static function($c,$part) use (&$body) {
                    if (strlen($body)+strlen($part)>32000000) return 0;
                    $body.=$part;
                    return strlen($part);
                },
            ]);
            $ok = curl_exec($curl);
            $status = curl_getinfo($curl,CURLINFO_RESPONSE_CODE);
            unset($curl);
            if ($ok && $status===200) return json_decode($body,true,128,JSON_THROW_ON_ERROR);
            if ($status===404 && str_starts_with($url,'https://api.crossref.org/')) return [];
            if (!$delay || !in_array($status,[0,429,500,502,503,504],true))
                throw new \RuntimeException('Index request failed', $status);
            sleep(max($retry,$delay));
        }
        throw new \RuntimeException('Index unavailable');
    }

    private function works(string $filter, array $ids, string $select): \Generator
    {
        foreach (array_chunk($ids,25) as $batch) {
            $cursor='*';
            $visited=[];
            while ($cursor) {
                if (isset($visited[$cursor]) || count($visited)>=100) throw new \RuntimeException('Pagination failed');
                $visited[$cursor]=true;
                $params=['filter'=>$filter.':'.implode('|',$batch),'select'=>$select,'per_page'=>100,'cursor'=>$cursor];
                if ($this->apiKey !== '') $params['api_key']=$this->apiKey;
                $page=$this->fetch('https://api.openalex.org/works?'.http_build_query($params,'','&',PHP_QUERY_RFC3986));
                if (!isset($page['meta']['count']) || !is_array($page['results']??null)) throw new \RuntimeException('Invalid result');
                if (!$page['results']) break;
                yield from $page['results'];
                $cursor=$page['meta']['next_cursor']??null;
                if (!$this->fixture) usleep(250000);
            }
        }
    }

    private static function workId(string $url): string
    {
        if (!preg_match('~(?:^|/)(W[0-9]{1,24})$~D',$url,$match)) throw new \RuntimeException('Invalid work identifier');
        return $match[1];
    }

    public static function validDoi(string $doi, int $limit=255): bool
    {
        return strlen($doi)<=$limit && preg_match('~^10\.\d{4,9}/[^\s?#<>"|]+$~uD',$doi)===1;
    }

    public static function doi(?string $text): string
    {
        return preg_replace('~^https?://(?:dx\.)?doi.org/~','',strtolower(trim($text??'')));
    }

    private static function plain(?string $value): string
    {
        return mb_substr(trim(preg_replace('/\s+/u',' ',html_entity_decode($value??'',ENT_QUOTES|ENT_HTML5,'UTF-8'))),0,1600);
    }

    private function evidence(string $target,string $doi): string
    {
        if ($doi) {
            if (!isset($this->references[$doi])) {
                if (!$this->fixture) {
                    if (time()-$this->started > 900) throw new \RuntimeException('Scan time limit');
                    usleep(1200000);
                }
                $this->references[$doi]=[];
                try {
                    $response=$this->fetch('https://api.crossref.org/works/'.str_replace('%2F','/',rawurlencode($doi)));
                    foreach ($response['message']['reference']??[] as $ref) {
                        if (!empty($ref['DOI'])) $this->references[$doi][self::doi($ref['DOI'])]=true;
                    }
                } catch (\RuntimeException|\JsonException $e) {
                    // Crossref adds evidence only. A missing reference list must never imply approval.
                }
            }
            if (isset($this->references[$doi][$target])) return 'DOI match. The Crossref reference list includes the exact target DOI.';
        }
        return 'OpenAlex match. Check the citing work’s bibliography for the target author and title.';
    }

    public function scan(array $publicDois, array $existing): array
    {
        $targets=array_fill_keys($publicDois,true);
        $known=$papers=$seen=$entries=[];
        $internal=$skipped=0;
        foreach ($existing as $row) {
            foreach ([$row->source_oa,$row->source_doi] as $alias) {
                if ($alias) $known[$row->target_doi][$alias]=true;
            }
        }
        foreach ($this->works('doi',$publicDois,'id,doi') as $w) {
            $doi=self::doi($w['doi']??null);
            if (isset($targets[$doi])) $papers[self::workId($w['id'])]=$doi;
        }
        if (!$papers) throw new \RuntimeException('No indexed records');
        $fields='id,doi,title,publication_year,authorships,primary_location,referenced_works';
        foreach ($this->works('cites',array_keys($papers),$fields) as $w) {
            $id=self::workId($w['id']);
            $doi=self::doi($w['doi']??null);
            $source=$w['primary_location']['source']??[];
            if (!is_array($w['referenced_works']??null)) throw new \RuntimeException('Missing references');
            foreach ($w['referenced_works'] as $ref) {
                $target=$papers[self::workId($ref)]??null;
                if (!$target || isset($seen[$target][$doi?:$id])) continue;
                $seen[$target][$doi?:$id]=true;
                if (isset($papers[$id]) || isset($targets[$doi]) || array_intersect($this->issns,(array)($source['issn']??[]))) {
                    ++$internal;
                    continue;
                }
                if (!self::validDoi($doi,512)) $doi='';
                if (!is_int($w['publication_year']??null) || $w['publication_year']<1000
                    || $w['publication_year']>9999 || self::plain($w['title']??'')==='') {
                    ++$skipped;
                    continue;
                }
                $authors=[];
                foreach ($w['authorships']??[] as $a) {
                    $name=self::plain($a['author']['display_name']??'');
                    if ($name!=='') $authors[]=$name;
                }
                $info=isset($known[$target][$doi]) || isset($known[$target][$id]) ?
                    'Already recorded' : $this->evidence($target,$doi);
                $entries[]=['target'=>$target,'oa'=>$id,'doi'=>$doi,'title'=>self::plain($w['title']??''),
                    'year'=>$w['publication_year']??null, 'evidence'=>$info,
                    'authors'=>count($authors)>2?$authors[0].' et al.':(implode(' & ',$authors)?:'Author unavailable'),
                    'venue'=>self::plain($source['display_name']??'')?:'Source unavailable'];
            }
        }
        return ['entries'=>$entries,'internal'=>$internal,'skipped'=>$skipped,'indexed'=>count(array_unique($papers))];
    }
}
