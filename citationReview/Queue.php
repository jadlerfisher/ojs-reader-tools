<?php
namespace APP\plugins\generic\citationReview;

use APP\facades\Repo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class Queue
{
    public const TABS = ['pending'=>'plugins.generic.citationReview.tabs.pending','approved'=>'plugins.generic.citationReview.tabs.approved','declined'=>'plugins.generic.citationReview.tabs.declined','history'=>'plugins.generic.citationReview.tabs.history'];

    public static function install(): void
    {
        if (!Schema::hasTable('cr_members')) Schema::create('cr_members',function($t) {
            $t->unsignedBigInteger('journal_id');
            $t->unsignedBigInteger('user_id');
            $t->text('authenticator')->nullable();
            $t->unsignedBigInteger('last_step')->default(0);
            $t->unsignedInteger('failures')->default(0);
            $t->unsignedBigInteger('locked_until')->default(0);
            $t->primary(['journal_id','user_id']);
        });
        if (!Schema::hasTable('cr_access_log')) Schema::create('cr_access_log',function($t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('journal_id');
            $t->unsignedBigInteger('user_id');
            $t->string('action',48);
            $t->dateTime('created');
        });
        if (!Schema::hasTable('cr_citations')) Schema::create('cr_citations',function($t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('journal_id');
            $t->unsignedBigInteger('submission_id');
            $t->string('target_doi',255);
            $t->string('source_doi',512)->nullable();
            $t->string('source_oa',32)->nullable();
            $t->char('identity',64)->unique();
            $t->unique(['journal_id','submission_id','target_doi','source_oa'],'cr_citations_oa');
            foreach (['title','authors','venue','evidence'] as $field) $t->text($field);
            $t->unsignedSmallInteger('year');
            $t->string('state',16)->default('pending');
            $t->unsignedInteger('revision')->default(1);
            $t->dateTime('found_at');
            $t->dateTime('last_seen');
            $t->dateTime('decided_at')->nullable();
            $t->unsignedBigInteger('decided_by')->nullable();
            $t->index(['journal_id','state','submission_id']);
        });
        if (!Schema::hasTable('cr_events')) Schema::create('cr_events',function($t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('journal_id')->index();
            $t->unsignedBigInteger('citation_id');
            $t->unsignedBigInteger('actor_id')->nullable();
            $t->string('action',24);
            $t->dateTime('created_at');
        });
        if (!Schema::hasTable('cr_runs')) Schema::create('cr_runs',function($t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('journal_id')->index();
            $t->dateTime('finished_at');
            $t->string('status',24);
            foreach (['published','indexed','new_count','existing','internal'] as $field) $t->unsignedInteger($field)->default(0);
        });
        if (!Schema::hasColumn('cr_runs','origin')) Schema::table('cr_runs',function($t) {
            $t->string('origin',16)->default('local');
            $t->index(['journal_id','origin','finished_at'],'cr_runs_origin');
        });
    }

    public static function catalog(int $cid): array
    {
        $result = [];
        $issues = [];
        $articles = Repo::submission()->getCollector()->filterByContextIds([$cid])->filterByStatus([3])->getMany();
        foreach ($articles as $article) {
            $p = $article->getCurrentPublication();
            if (!$p || $p->getData('status') != 3 || !$p->getData('datePublished') ||
                strtotime($p->getData('datePublished')) > time() || !$p->getData('issueId')) continue;
            $iid = (int)$p->getData('issueId');
            $issue = $issues[$iid] ??= Repo::issue()->get($iid);
            $doi = Discovery::doi($p->getDoi());
            if (!$issue || !$issue->getPublished() || $issue->getJournalId() != $cid || !Discovery::validDoi($doi)) continue;
            if (isset($result[$doi])) throw new \RuntimeException('Duplicate published DOI');
            $result[$doi] = ['id'=>(int)$article->getId(), 'path'=>$article->getBestId(),
                'title'=>trim(strip_tags($p->getLocalizedFullTitle()))];
        }
        return $result;
    }

    public static function sourceUrl($row): string
    {
        return $row->source_doi ? 'https://doi.org/'.$row->source_doi : 'https://openalex.org/'.$row->source_oa;
    }

    public static function receive(int $cid, array $catalog, array $entry): bool
    {
        if (PHP_SAPI !== 'cli') throw new \LogicException();
        $doi = strtolower(trim($entry['target']));
        $source = strtolower(trim($entry['doi'] ?? ''));
        $oa = trim($entry['oa'] ?? '');
        if (!isset($catalog[$doi]) || (!$oa && !$source) || ($oa && !preg_match('/^W[0-9]{1,24}$/D',$oa))
            || ($source && (!Discovery::validDoi($source,512) || isset($catalog[$source]))) || !is_int($entry['year']) || $entry['year']<1000 || $entry['year']>9999)
            throw new \UnexpectedValueException('Invalid citation identity');
        $row = ['journal_id'=>$cid,'submission_id'=>$catalog[$doi]['id'],'target_doi'=>$doi];
        $key = hash('sha256', implode('|',array_values($row)).'|'.($source ?: $oa));
        $known = DB::table('cr_citations')->where($row)->where(function($q)use($key,$oa) {
            $q->where('identity',$key);
            if ($oa) $q->orWhere('source_oa',$oa);
        })->lockForUpdate()->get();
        $now = gmdate('Y-m-d H:i:s');
        if ($known->isNotEmpty()) {
            if ($known->count() !== 1) throw new \UnexpectedValueException('Conflicting identifiers');
            $old = $known->first();
            $update = ['last_seen'=>$now];
            if (!$old->source_oa && $oa) $update['source_oa']=$oa;
            if (!$old->source_doi && $source && $old->state!=='approved') {
                $update['source_doi']=$source;
                $update['identity']=$key;
                $update['revision']=$old->revision+1;
            }
            DB::table('cr_citations')->where('id',$old->id)->update($update);
            return false;
        }
        foreach (['title','authors','venue','evidence'] as $field) {
            $val = trim($entry[$field] ?? '');
            if ($val === '' || mb_strlen($val)>4096) throw new \UnexpectedValueException('Invalid citation text');
            $row[$field]=$val;
        }
        $row += ['source_oa'=>$oa ?: null, 'source_doi'=>$source ?: null, 'identity'=>$key, 'year'=>$entry['year'],
            'found_at'=>$now,'last_seen'=>$now];
        $id = DB::table('cr_citations')->insertGetId($row);
        self::event($cid,$id,null,'found');
        return true;
    }

    private static function event(int $cid,int $id,?int $actor,string $action): void
    {
        DB::table('cr_events')->insert(['journal_id'=>$cid,'citation_id'=>$id,
            'actor_id'=>$actor,'action'=>$action,'created_at'=>gmdate('Y-m-d H:i:s')]);
    }

    public static function decide(int $cid,int $actor,int $id,int $revision,string $action): bool
    {
        $moves = ['approve'=>['pending','approved'], 'decline'=>['pending','declined'],
            'withdraw'=>['approved','pending'], 'reopen'=>['declined','pending']];
        if (!isset($moves[$action])) return false;
        [$from,$to]=$moves[$action];
        return DB::transaction(function() use ($cid,$actor,$id,$revision,$action,$from,$to) {
            $q = DB::table('cr_citations')->where(['journal_id'=>$cid,'id'=>$id,'state'=>$from,'revision'=>$revision]);
            $row = (clone $q)->lockForUpdate()->first();
            if (!$row) return false;
            if ($to==='approved') {
                $article = self::catalog($cid)[$row->target_doi] ?? null;
                if (!$article || $article['id'] != $row->submission_id) return false;
            }
            if ($q->update(['state'=>$to,'revision'=>$revision+1,'decided_by'=>$actor,'decided_at'=>gmdate('Y-m-d H:i:s')]) !== 1) return false;
            self::event($cid,$id,$actor,$action);
            return true;
        });
    }
}
