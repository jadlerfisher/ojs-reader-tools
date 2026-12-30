<?php
namespace APP\plugins\generic\passageDiscussion;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Cache\RateLimiter;

final class DiscussionRules
{
    public const REASONS=['spam'=>'plugins.generic.passageDiscussion.reasons.spam','abuse'=>'plugins.generic.passageDiscussion.reasons.abuse','privacy'=>'plugins.generic.passageDiscussion.reasons.privacy','offtopic'=>'plugins.generic.passageDiscussion.reasons.offtopic','other'=>'plugins.generic.passageDiscussion.reasons.other'];
    public const VIEWS=['pending'=>'plugins.generic.passageDiscussion.views.pending','approved'=>'plugins.generic.passageDiscussion.views.approved','reported'=>'plugins.generic.passageDiscussion.views.reported','spam'=>'plugins.generic.passageDiscussion.views.spam','history'=>'plugins.generic.passageDiscussion.views.history'];
    public const RESULTS=['approve'=>'plugins.generic.passageDiscussion.results.approve','decline'=>'plugins.generic.passageDiscussion.results.decline',
        'hide'=>'plugins.generic.passageDiscussion.results.hide','spam'=>'plugins.generic.passageDiscussion.results.spam',
        'restore'=>'plugins.generic.passageDiscussion.results.restore','dismiss'=>'plugins.generic.passageDiscussion.results.dismiss',
        'suspend'=>'plugins.generic.passageDiscussion.results.suspend','resume'=>'plugins.generic.passageDiscussion.results.resume',
        'pause'=>'plugins.generic.passageDiscussion.results.pause','reopen'=>'plugins.generic.passageDiscussion.results.reopen',
        'report'=>'plugins.generic.passageDiscussion.results.report','submit'=>'plugins.generic.passageDiscussion.results.submit',
        'withdraw'=>'plugins.generic.passageDiscussion.results.withdraw'];
    private $notes;
    private array $scope;
    public function __construct(public Access $account,public array $context,private array $passages,private bool $verifiedModerator) {
        $this->scope=array_intersect_key($context,array_flip(['journal_id','submission_id','publication_id']));
        $this->notes=DB::table('pd_notes')->where($this->scope);
    }
    private function fail(int $status,string $reason): never { throw new \DomainException($reason,$status); }
    public static function challengeRequired(Access $a): bool {
        return $a->uid && DB::table('pd_events')->where(['journal_id'=>$a->cid,'actor_id'=>$a->uid,'action'=>'blocked'])
            ->where('created','>',gmdate('Y-m-d H:i:s',time()-1800))->count()>=2;
    }
    public static function puzzle($session,Access $a): ?array {
        if (!self::challengeRequired($a)) return null;
        $x=random_int(2,9); $y=random_int(1,9);
        $id=bin2hex(random_bytes(12));
        Cache::put('pd-check-'.$id,[$a->uid,$session->getId(),$x+$y],600);
        return ['id'=>$id,'question'=>__('plugins.generic.passageDiscussion.challenge', ['x'=>$x,'y'=>$y])];
    }
    public static function ingress(Access $a,$request,array $post): void {
        $limiter=app(RateLimiter::class);
        $addr=$_SERVER['REMOTE_ADDR']??'';
        // Do not trust a client-supplied forwarded address. Keep network counters short-lived.
        if (in_array($addr,['127.0.0.1','::1'],true)) $addr='';
        $limits=['jr-user-'.$a->cid.'-'.$a->uid=>24];
        if ($addr) $limits['jr-net-'.hash_hmac('sha256',$addr,app('encrypter')->getKey())]=120;
        foreach ($limits as $key=>$max) {
            if ($limiter->tooManyAttempts($key,$max)) throw new \DomainException(__('plugins.generic.passageDiscussion.tooManyRequestsPleaseTryAgainIn'),429);
            $limiter->hit($key,60);
        }
    }
    private function screen(array $post,string $sessionId): void {
        $a=$this->account;
        if (!$a->reader) $this->fail(403,__('plugins.generic.passageDiscussion.aVerifiedJournalReaderAccountIsRequired'));
        if ($a->suspended()) $this->fail(403,__('plugins.generic.passageDiscussion.yourDiscussionPrivilegesArePausedContactThe'));
        if (($post['officeFax']??'')!=='' || !empty($_FILES)) $this->fail(422,__('plugins.generic.passageDiscussion.onlyPlainTextIsAccepted'));
        if (!self::challengeRequired($a)) return;
        $id=$post['checkId']??'';
        $p=is_string($id)&&preg_match('/^[a-f0-9]{24}$/D',$id)?Cache::pull('pd-check-'.$id):null;
        if (!$p || $p[0]!==$a->uid || $p[1]!==$sessionId || ($post['checkAnswer']??'')!==(string)$p[2])
            $this->fail(422,__('plugins.generic.passageDiscussion.pleaseRefreshTheDiscussionAndCompleteThe'));
    }
    public static function fingerprint(string $body): string {
        if (class_exists(\Normalizer::class)) $body=\Normalizer::normalize($body,\Normalizer::FORM_KC);
        return hash('sha256',mb_strtolower(preg_replace('/[\s\p{Z}\p{Cf}]+/u','',$body),'UTF-8'));
    }
    public static function links(string $body): int {
        return preg_match_all('~(?:\b(?:https?|ftp)://|\bwww\.|(?<![@\pL\d-])(?:[\pL\d-]+\.)+[\pL]{2,63}(?=[/\s:,.!?)]|$))[^\s<>"\x{200B}]*~iu',
            preg_replace('/\p{Cf}/u','',$body));
    }
    private function submit(array $post,int $parent,string $now): void {
        $a=$this->account;
        if ($a->paused()) $this->fail(409,__('plugins.generic.passageDiscussion.discussionIsTemporarilyPausedExistingNotesAre'));
        $body=is_string($post['noteText']??null)?trim($post['noteText']):'';
        if (!mb_check_encoding($body,'UTF-8') || !preg_match('/[^\s\p{Z}\p{Cf}]/u',$body) || mb_strlen($body)>1200)
            $this->fail(422,__('plugins.generic.passageDiscussion.writeBetween1And1200Characters'));
        $key=$post['passage']??'';
        if ($parent) $key=(clone $this->notes)->where('id',$parent)->whereNull('parent_id')->where('state','approved')->value('passage');
        if (!is_string($key)||!isset($this->passages[$key])) $this->fail(422,__('plugins.generic.passageDiscussion.chooseAnAvailableParagraph'));
        $links=self::links($body);
        if ($links>2) $this->fail(422,__('plugins.generic.passageDiscussion.includeNoMoreThanTwoLinks'));
        $mine=DB::table('pd_notes')->where(['journal_id'=>$a->cid,'author_id'=>$a->uid]);
        $hash=self::fingerprint($body);
        if ((clone $mine)->where('fingerprint',$hash)->exists()) $this->fail(409,__('plugins.generic.passageDiscussion.youAlreadySubmittedThisText'));
        if ((clone $mine)->where('posted','>',gmdate('Y-m-d H:i:s',time()-60))->exists()) $this->fail(429,__('plugins.generic.passageDiscussion.waitOneMinuteBetweenContributions'));
        if ((clone $mine)->where('state','pending')->count()>=5) $this->fail(429,__('plugins.generic.passageDiscussion.fiveContributionsAreAwaitingReviewPleaseWait'));
        $limit=$a->new?2:10;
        if ((clone $mine)->where('posted','>',gmdate('Y-m-d H:i:s',time()-86400))->count()>=$limit)
            $this->fail(429,__('plugins.generic.passageDiscussion.dailyLimit', ['limit'=>$limit]));
        $id=DB::table('pd_notes')->insertGetId($this->scope+['author_id'=>$a->uid,'state'=>'pending',
            'posted'=>$now,'passage'=>$key,'body'=>$body,'parent_id'=>$parent?:null,'links'=>$links,'fingerprint'=>$hash]);
        $a->log('submitted',$id,$links?"$links link(s)":'',$this->context);
    }
    private function report(object $row,array $post,string $now): void {
        $a=$this->account;
        $reason=$post['reason']??'';
        if ($row->state!=='approved'||$a->uid==$row->author_id||!is_string($reason)||!isset(self::REASONS[$reason]))
            $this->fail(422,__('plugins.generic.passageDiscussion.chooseAReasonForReportingAnotherReader'));
        $q=DB::table('pd_reports')->where(['journal_id'=>$a->cid,'reporter_id'=>$a->uid]);
        if ((clone $q)->where('note_id',$row->id)->exists()) $this->fail(409,__('plugins.generic.passageDiscussion.youAlreadyReportedThisContribution'));
        if ((clone $q)->where('created','>',gmdate('Y-m-d H:i:s',time()-86400))->count()>=10)
            $this->fail(429,__('plugins.generic.passageDiscussion.dailyReportLimitReachedContactTechnicalSupport'));
        DB::table('pd_reports')->insert(['journal_id'=>$a->cid,'reporter_id'=>$a->uid,'note_id'=>$row->id,'created'=>$now,'reason'=>$reason]);
        $a->log('reported',$row->id,$reason,$this->context);
    }
    public static function lock(Access $a): void {
        if (!DB::table('pd_control')->where('journal_id',$a->cid)->lockForUpdate()->first())
            throw new \DomainException(__('plugins.generic.passageDiscussion.theDiscussionIsUnavailable'),503);
    }
    public static function toggle(Access $a,string $op,bool $verified,mixed $confirm=null): void {
        if (!$a->global||!$verified||!in_array($op,['pause','reopen'],true)) throw new \DomainException(__('plugins.generic.passageDiscussion.aVerifiedJournalManagerOrEditorIs'),403);
        if ($op==='pause' && $confirm!=='pause-journal') throw new \DomainException(__('plugins.generic.passageDiscussion.confirmTheJournalWidePauseOnThe'),422);
        DB::transaction(function()use($a,$op){
            self::lock($a);
            if ($a->paused()===($op==='pause')) throw new \DomainException(__('plugins.generic.passageDiscussion.discussionSettingsAlreadyChangedReloadTheDashboard'),409);
            DB::table('pd_control')->where('journal_id',$a->cid)->update(['paused'=>$op==='pause']);
            $a->log($op);
        });
    }
    public function act(array $post,string $sessionId): void {
        $a=$this->account;
        $action=$post['pdAction']??'';
        $id=filter_var($post['note']??0,FILTER_VALIDATE_INT);
        if (!$a->uid || $a->cid!==$this->scope['journal_id'] || !is_string($action) || $id===false || $id<0) $this->fail(403,__('plugins.generic.passageDiscussion.invalidRequest'));
        if (filter_var($post['pdVersion']??null,FILTER_VALIDATE_INT)!==$this->scope['publication_id']) $this->fail(409,__('plugins.generic.passageDiscussion.theEditionChangedReloadTheArticle'));
        try {
            DB::transaction(function()use($post,$a,$action,$id,$sessionId){
                self::lock($a);
                $now=gmdate('Y-m-d H:i:s');
                if (in_array($action,['submit','report'],true)) $this->screen($post,$sessionId);
                if ($action==='submit') { $this->submit($post,$id,$now);return; }
                $row=(clone $this->notes)->where('id',$id)->lockForUpdate()->first();
                if (!$row || !isset($this->passages[$row->passage])) $this->fail(404,__('plugins.generic.passageDiscussion.contributionUnavailable'));
                if ($action==='report') { $this->report($row,$post,$now);return; }
                if ($action==='withdraw' && $row->author_id==$a->uid && in_array($row->state,['pending','approved'],true)) {
                    $next='withdrawn';
                } else {
                    if (!$this->verifiedModerator || !$a->label($this->context['issue_id'],$this->context['section_id']) || $row->author_id==$a->uid)
                        $this->fail(403,__('plugins.generic.passageDiscussion.anIndependentAssignedEditorMustReviewThis'));
                    if (in_array($action,['suspend','resume'],true)) {
                        $target=new Access($a->cid,(int)$row->author_id);
                        if (!$a->global || $target->staff()) $this->fail(403,__('plugins.generic.passageDiscussion.onlyJournalLeadershipCanPauseReaderCommenting'));
                        if ($action==='suspend' && ($post['confirm']??null)!=='suspend-'.$id)
                            $this->fail(422,__('plugins.generic.passageDiscussion.confirmTheSevenDaySuspensionForThis'));
                        if ($target->suspended()===($action==='suspend')) $this->fail(409,__('plugins.generic.passageDiscussion.readerAccessAlreadyChangedReloadTheDashboard'));
                        DB::table('pd_members')->updateOrInsert(['journal_id'=>$a->cid,'user_id'=>$row->author_id],
                            ['suspended_until'=>$action==='suspend'?gmdate('Y-m-d H:i:s',time()+604800):null]);
                        $a->log($action,$id,$action==='suspend'?'7 days':'',$this->context);
                        return;
                    }
                    if ($action==='dismiss') {
                        if ($row->state!=='approved'||!$this->closeReports($id,$now)) $this->fail(409,__('plugins.generic.passageDiscussion.noOpenReportsRemain'));
                        $a->log('dismiss',$id,'',$this->context);return;
                    }
                    $next=match($action){
                        'approve'=>$row->state==='pending'?'approved':null,
                        'decline'=>$row->state==='pending'?'declined':null,
                        'hide'=>$row->state==='approved'?'hidden':null,
                        'spam'=>in_array($row->state,['approved','pending'],true)?'spam':null,
                        'restore'=>$row->state==='spam'?'pending':null,
                        default=>null
                    };
                    if (!$next) $this->fail(409,__('plugins.generic.passageDiscussion.thisContributionHasAlreadyChangedReloadThe'));
                }
                if ($row->parent_id && in_array($next,['approved','pending'],true) &&
                    !(clone $this->notes)->where(['id'=>$row->parent_id,'state'=>'approved'])->exists())
                    $this->fail(409,__('plugins.generic.passageDiscussion.theParentIsNoLongerVisible'));
                $values=['state'=>$next,'decided_by'=>$a->uid,'decided_at'=>$now];
                (clone $this->notes)->where('id',$id)->update($values);
                $this->closeReports($id,$now);
                $a->log($action,$id,$row->state.' to '.$next,$this->context);
                if (!$row->parent_id && !in_array($next,['approved','pending'],true)) {
                    foreach ((clone $this->notes)->where('parent_id',$id)->whereIn('state',['pending','approved'])->pluck('id') as $child) {
                        (clone $this->notes)->where('id',$child)->update(['state'=>'hidden']+$values);
                        $this->closeReports($child,$now);
                        $a->log('hide reply',$child,'Parent removed',$this->context);
                    }
                }
            });
        } catch (\DomainException $err) {
            if (in_array($action,['submit','report'],true) && $err->getCode()!==404) {
                $a->log('blocked',0,mb_substr($err->getMessage(),0,70),$this->context);
            }
            throw $err;
        }
    }
    private function closeReports(int $id,string $now): int {
        return DB::table('pd_reports')->where(['journal_id'=>$this->account->cid,'note_id'=>$id])
            ->whereNull('closed')->update(['closed'=>$now]);
    }
    public static function cleanup(Access $a): void {
        $control=DB::table('pd_control')->where('journal_id',$a->cid);
        if (!$control->where(fn($q)=>$q->whereNull('cleaned')->orWhere('cleaned','<',gmdate('Y-m-d H:i:s',time()-86400)))
            ->update(['cleaned'=>gmdate('Y-m-d H:i:s')])) return;
        $month=gmdate('Y-m-d H:i:s',time()-90*86400);
        DB::table('pd_events')->where('journal_id',$a->cid)->where('created','<',gmdate('Y-m-d H:i:s',time()-180*86400))->delete();
        DB::table('pd_reports')->where('journal_id',$a->cid)->where('closed','<',$month)->delete();
        DB::table('pd_notes')->where('journal_id',$a->cid)->whereIn('state',['declined','spam','withdrawn','hidden'])
            ->where('decided_at','<',$month)->whereNotNull('fingerprint')->update(['body'=>'','fingerprint'=>null,'state'=>'expired','links'=>0]);
    }
}
