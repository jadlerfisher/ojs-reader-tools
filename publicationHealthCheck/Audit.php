<?php
namespace APP\plugins\generic\publicationHealthCheck;

use APP\facades\Repo;
use Illuminate\Support\Facades\DB;

final class Audit
{
    public static function published(int $id)
    {
        return DB::table('submissions as s')
            ->join('publications as p','p.publication_id','=','s.current_publication_id')
            ->join('issues as i','i.issue_id','=','p.issue_id')
            ->where('s.context_id',$id)->where('i.journal_id',$id)->where('i.published',1)
            ->where('s.status',3)->where('p.status',3)
            ->where(fn($q)=>$q->whereNull('p.date_published')->orWhere('p.date_published','<=',date('Y-m-d H:i:s')))
            ->orderByDesc('p.date_published')->orderByDesc('s.submission_id');
    }

    public static function text(?string $s): string
    {
        return trim(preg_replace('/[\s\p{Z}]+/u',' ',html_entity_decode(strip_tags($s ?? ''),ENT_QUOTES|ENT_HTML5)));
    }

    public static function compare(string $title, array $record, string $url): array
    {
        $flags = [];
        $same = static fn($a,$b)=>rtrim($a,'/') === rtrim($b,'/');
        if (!empty($record['error'])) $flags[] = $record['error'];
        if (isset($record['title']) && mb_strtolower(self::text($record['title'])) !== mb_strtolower(self::text($title))) {
            $flags[] = __('plugins.generic.publicationHealthCheck.compareTheCrossrefTitle');
        }
        if (!empty($record['url']) && !$same($record['url'],$url)) $flags[] = __('plugins.generic.publicationHealthCheck.compareTheCrossrefResourceUrl');
        if (isset($record['location']) && !$same($record['location'],$url)) $flags[] = __('plugins.generic.publicationHealthCheck.reviewTheDoiRedirectDestination');
        return $flags;
    }

    public static function row(int $id, int $sid, $request): ?array
    {
        $article = Repo::submission()->get($sid);
        $p = $article?->getCurrentPublication();
        if (!$p || $article->getData('contextId') != $id || $p->getData('status') != 3) return null;
        $title = self::text($p->getLocalizedFullTitle());
        $doi = Crossref::doi($p->getDoi());
        $url = $request->url(null,'article','view',[$article->getBestId()]);
        $flags = [];
        if (!$title) $flags[] = __('plugins.generic.publicationHealthCheck.missingTitle');
        if (!count($p->getData('authors') ?? [])) $flags[] = __('plugins.generic.publicationHealthCheck.checkMissingAuthors');
        if (self::text($p->getLocalizedData('abstract')) === '') $flags[] = __('plugins.generic.publicationHealthCheck.checkMissingAbstract');
        if (!$p->getData('datePublished')) $flags[] = __('plugins.generic.publicationHealthCheck.missingPublicationDate');
        if (!$doi) $flags[] = __('plugins.generic.publicationHealthCheck.missingOrUnrecognizedDoi');
        $labels = [];
        foreach ($p->getData('galleys') ?? [] as $galley) {
            if ($galley->getData('urlRemote')) {
                $labels[] = __('plugins.generic.publicationHealthCheck.remote');
                continue;
            }
            $file = $galley->getData('submissionFileId') ? Repo::submissionFile()->get($galley->getData('submissionFileId')) : null;
            if (!$file || $file->getData('submissionId') != $sid) {
                $flags[] = __('plugins.generic.publicationHealthCheck.missingOrMismatchedGalleyFileRecord');
                continue;
            }
            $labels[] = match ($file->getData('mimetype')) {
                'application/pdf'=>'PDF', 'text/html','application/xhtml+xml'=>'HTML', default=>__('plugins.generic.publicationHealthCheck.otherFile'),
            };
        }
        if (!$labels) $flags[] = __('plugins.generic.publicationHealthCheck.noUsableGalleyRecord');
        $record = $doi ? Crossref::read($id,$doi) : [];
        return ['id'=>$sid, 'url'=>$url, 'title'=>$title ?: __('plugins.generic.publicationHealthCheck.untitledArticle'), 'doi'=>$doi,
            'files'=>implode(', ',array_unique($labels)) ?: __('plugins.generic.publicationHealthCheck.noFiles'),
            'checked'=>$record ? gmdate('Y-m-d H:i',$record['time']).' UTC' : __('plugins.generic.publicationHealthCheck.notChecked'),
            'flags'=>array_unique(array_merge($flags,self::compare($title,$record,$url)))];
    }

    public static function csvCell(string $text): string
    {
        return preg_match('/^\s*[=+@-]|^[\t\r\n]/u',$text) ? "'".$text : $text;
    }
}
