<?php
namespace APP\plugins\generic\mostReadArticles;

use APP\core\Application;
use APP\facades\Repo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PKP\db\DAORegistry;

final class Ranking
{
    public static function top(int $id)
    {
        // Article landing-page views only. A file request is a separate OJS event.
        return DB::table('metrics_submission as m')
            ->join('submissions as s','s.submission_id','=','m.submission_id')
            ->join('publications as p','p.publication_id','=','s.current_publication_id')
            ->join('issues as i','i.issue_id','=','p.issue_id')
            ->where('m.context_id',$id)->where('s.context_id',$id)->where('i.journal_id',$id)
            ->where('s.status',3)->where('p.status',3)->where('i.published',1)
            ->where('p.date_published','<=',date('Y-m-d H:i:s'))
            ->where('m.assoc_type',Application::ASSOC_TYPE_SUBMISSION)
            ->selectRaw('m.submission_id, SUM(m.metric) AS views')
            ->groupBy('m.submission_id')->havingRaw('SUM(m.metric) > 0')
            ->orderByDesc('views')->orderBy('m.submission_id')->limit(6)->get();
    }

    public static function items(int $id): array
    {
        $rows = [];
        $stats = self::top($id);
        if ($stats->isEmpty()) return [];
        $dao = DAORegistry::getDAO('PluginSettingsDAO');
        $review = $dao->getSetting($id,'citationreviewplugin','enabled')
            && $dao->getSetting($id,'citationreviewplugin','initialized') && Schema::hasTable('cr_citations');
        $approved = [];
        if ($review) {
            $counts = DB::table('cr_citations')->where('journal_id',$id)->where('state','approved')
                ->whereIn('submission_id',$stats->pluck('submission_id'))
                ->selectRaw('submission_id, target_doi, COUNT(*) AS total')
                ->groupBy('submission_id','target_doi')->get();
            foreach ($counts as $entry) $approved[$entry->submission_id][$entry->target_doi] = (int)$entry->total;
        }
        foreach ($stats as $row) {
            $article = Repo::submission()->get($row->submission_id);
            $pub = $article?->getCurrentPublication();
            if (!$pub || $article->getData('contextId') != $id || $pub->getData('status') != 3) continue;
            $authors = [];
            foreach ($pub->getData('authors') ?? [] as $author) {
                if (!$author->getData('includeInBrowse')) continue;
                $authors[] = strip_tags($author->getFullName(false,false,$pub->getData('locale')));
            }
            $doi = Crossref::doi($pub->getDoi());
            $count = null;
            $source = '';
            if ($doi && $review) {
                $count = $approved[$row->submission_id][$doi] ?? 0;
                $source = __('plugins.generic.mostReadArticles.editorApproved');
            } elseif ($doi) {
                $snapshot = Crossref::read($id,$doi);
                if (isset($snapshot['count']) && is_int($snapshot['count'])) {
                    $count = $snapshot['count'];
                    $source = 'Crossref · '.gmdate('Y-m-d',$snapshot['time']);
                }
            }
            $rows[] = ['path'=>$article->getBestId(), 'title'=>strip_tags($pub->getLocalizedFullTitle()),
                'authors'=>implode(', ',array_filter($authors)), 'views'=>number_format((int)$row->views),
                'count'=>$count===null ? '' : number_format($count), 'single'=>$count===1, 'source'=>$source];
        }
        return $rows;
    }
}
