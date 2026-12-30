<?php
namespace APP\plugins\generic\citationReview;

use Illuminate\Support\Facades\DB;
use PKP\config\Config;

final class ServerJob
{
    public static function enabled(): bool
    {
        return !Config::getVar('general','sandbox')
            && filter_var(Config::getVar('citation_review','discovery_enabled'), FILTER_VALIDATE_BOOLEAN);
    }

    /** A successful scan covers one UTC calendar day. */
    public static function window(\DateTimeImmutable $now): string
    {
        return $now->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d 00:00:00');
    }

    public static function run(int $cid, Discovery $engine, bool $manual=false): array
    {
        if (PHP_SAPI!=='cli') throw new \LogicException('CLI only');
        // Serialize scans on a single host. The OS releases the lock on exit.
        $lock=fopen(__FILE__,'r');
        if (!$lock) throw new \RuntimeException('Lock unavailable');
        if (!flock($lock,LOCK_EX|LOCK_NB)) {
            fclose($lock);
            return ['status'=>'busy'];
        }
        $scope=['journal_id'=>$cid,'origin'=>'server'];
        try {
            $period=self::window(new \DateTimeImmutable('now'));
            $runs=DB::table('cr_runs')->where($scope)->where('finished_at','>=',$period);
            if (!$manual && (clone $runs)->whereIn('status',['complete','partial'])->exists()) {
                return ['status'=>'already checked'];
            }
            // One check plus up to three automatic retries. A manual retry is always available.
            if (!$manual && (clone $runs)->where('status','failed')->count()>=4) {
                return ['status'=>'retry limit'];
            }
            $catalog=Queue::catalog($cid);
            if (!$catalog) throw new \RuntimeException('No published DOIs');
            $existing=DB::table('cr_citations')->where('journal_id',$cid)
                ->get(['target_doi','source_oa','source_doi'])->all();
            $data=$engine->scan(array_keys($catalog),$existing);
            if (count($data['entries'])>10000) throw new \RuntimeException('Unexpected citation volume');
            return DB::transaction(function() use ($cid,$scope,$catalog,$data) {
                $new=0;
                foreach ($data['entries'] as $entry) {
                    // Matching a DOI is evidence, never permission to publish.
                    $new+=(int)Queue::receive($cid,$catalog,$entry);
                }
                $result=$scope+['finished_at'=>gmdate('Y-m-d H:i:s'),
                    'status'=>!$data['skipped'] && $data['indexed']===count($catalog)?'complete':'partial',
                    'published'=>count($catalog),'indexed'=>$data['indexed'],'internal'=>$data['internal'],
                    'new_count'=>$new,'existing'=>count($data['entries'])-$new];
                DB::table('cr_runs')->insert($result);
                return $result+['skipped'=>$data['skipped']];
            });
        } catch (\Throwable $e) {
            DB::table('cr_runs')->insert($scope+['finished_at'=>gmdate('Y-m-d H:i:s'),'status'=>'failed']);
            throw $e;
        } finally {
            flock($lock,LOCK_UN);
            fclose($lock);
        }
    }
}
