<?php
namespace APP\plugins\generic\publicationHealthCheck;

use PKP\config\Config;

/** Only refresh.php contacts a provider. Public views read a journal-specific snapshot. */
final class Crossref
{
    public static function doi(?string $text): string
    {
        $s = preg_replace('~^https?://(?:dx\.)?doi.org/~','',strtolower(trim($text ?? '')));
        return strlen($s) <= 255 && preg_match('~^10\.\d{4,9}/[^\s?#<>"|]+$~uD',$s) === 1 ? $s : '';
    }

    private static function path(int $id, string $doi): string
    {
        $root = rtrim((string) Config::getVar('files','files_dir'),'/');
        if (!$root) throw new \RuntimeException('Missing OJS files directory');
        return $root.'/publicationHealthCheck/'.$id.'/'.hash('sha256',$doi).'.json';
    }

    public static function read(int $id, string $doi): array
    {
        $path = self::path($id,$doi);
        if (!is_readable($path)) return [];
        $data = json_decode((string)@file_get_contents($path),true);
        return is_array($data) && isset($data['time']) ? $data : [];
    }

    public static function store(int $id, string $doi, array $row): void
    {
        $file = self::path($id,$doi);
        $dir = dirname($file);
        if (!is_dir($dir) && !@mkdir($dir,0700,true) && !is_dir($dir)) throw new \RuntimeException('Cannot create cache');
        $temp = $file.'.'.bin2hex(random_bytes(8));
        try {
            if (!file_put_contents($temp,json_encode(['time'=>time()] + $row,JSON_THROW_ON_ERROR)) || !rename($temp,$file)) {
                throw new \RuntimeException('Cannot save provider response');
            }
        } finally {
            if (is_file($temp)) unlink($temp);
        }
    }

    /** Fixed hosts only. Never follow the DOI redirect or fetch an article-supplied URL. */
    private static function fetch(string $url, bool $head=false): array
    {
        $ch = curl_init($url);
        $body = '';
        $location = '';
        curl_setopt_array($ch,[
            CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS, CURLOPT_FOLLOWLOCATION=>false, CURLOPT_NOBODY=>$head,
            CURLOPT_CONNECTTIMEOUT=>5, CURLOPT_TIMEOUT=>18, CURLOPT_USERAGENT=>'OJS-publicationHealthCheck/1.0',
            CURLOPT_HTTPHEADER=>['Accept: '.($head ? 'text/html' : 'application/json')],
            CURLOPT_HEADERFUNCTION=>static function($ch,$line) use (&$location) {
                if (stripos($line,'Location:')===0) $location = trim(substr($line,9));
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION=>static function($ch,$part) use (&$body) {
                if (strlen($body)+strlen($part)>4000000) return 0;
                $body .= $part;
                return strlen($part);
            },
        ]);
        $ok = curl_exec($ch);
        $code = (int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
        if (!$ok || $code === 429 || $code >= 500) throw new \RuntimeException('Provider unavailable or rate limited. Retry later.');
        return [$code,$body,$location];
    }

    public static function lookup(string $doi): array
    {
        $key = str_replace('%2F','/',rawurlencode($doi));
        [$code,$body] = self::fetch('https://api.crossref.org/works/'.$key);
        $item = json_decode($body,true)['message'] ?? null;
        $data = [];
        if ($code===404) {
            $data['error'] = 'No matching Crossref record. Check the registration agency.';
        } elseif ($code!==200 || !is_array($item) || self::doi($item['DOI'] ?? '')!==$doi) {
            throw new \RuntimeException('Unexpected Crossref response');
        } else {
            $data['title'] = mb_substr($item['title'][0] ?? '',0,2000);
            $data['url'] = mb_substr($item['resource']['primary']['URL'] ?? '',0,2000);
        }
        [$status,,$location] = self::fetch('https://doi.org/'.$key,true);
        if ($status>=300 && $status<400 && $location) $data['location'] = $location;
        else $data['error'] = trim(($data['error'] ?? '').' Check DOI resolution (HTTP '.$status.').');
        return $data;
    }
}
