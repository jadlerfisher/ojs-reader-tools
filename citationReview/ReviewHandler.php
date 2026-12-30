<?php
namespace APP\plugins\generic\citationReview;

use APP\handler\Handler;
use APP\template\TemplateManager;
use APP\plugins\generic\citationReview\SecondFactor;
use Illuminate\Support\Facades\DB;
use PKP\security\authorization\PKPSiteAccessPolicy;
use PKP\security\Role;

class ReviewHandler extends Handler
{
    public $_isBackendPage = true;
    private const ACTIONS = [
        'approve'=>'plugins.generic.citationReview.actions.approve',
        'decline'=>'plugins.generic.citationReview.actions.decline',
        'withdraw'=>'plugins.generic.citationReview.actions.withdraw',
        'reopen'=>'plugins.generic.citationReview.actions.reopen',
        'stale'=>'plugins.generic.citationReview.actions.stale'
    ];

    public function __construct(private CitationReviewPlugin $plugin)
    {
        parent::__construct();
        $this->addRoleAssignment([Role::ROLE_ID_MANAGER],['index']);
    }

    public function authorize($request,&$args,$roleAssignments)
    {
        $this->addPolicy(new PKPSiteAccessPolicy($request,null,$roleAssignments));
        return parent::authorize($request,$args,$roleAssignments);
    }

    private function deny(): never
    {
        http_response_code(403);
        exit(__('plugins.generic.citationReview.verifyYourJournalEditorAccountAndReload'));
    }

    public function index($args,$request)
    {
        header('Cache-Control: no-store, private');
        header('X-Robots-Tag: noindex, nofollow');
        $editor = $this->plugin->editor($request);
        if (!$editor) $this->deny();
        $cid = $editor->cid;
        $session = $request->getSession();
        $home = $request->url(null,'citationReview','index');
        $filter = $request->getUserVar('filter');
        if (!is_string($filter) || !isset(Queue::TABS[$filter])) $filter='pending';
        $start = max(0,min((int)$request->getUserVar('start'),1000000));
        $return = $home.'?filter='.$filter.'&start='.$start;
        $error = '';
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!$request->checkCSRF()) $this->deny();
            $action = $_POST['decision'] ?? '';
            if ($action==='verify') {
                $code = $_POST['otp'] ?? '';
                if (is_string($code) && SecondFactor::confirm($request,$editor,trim($code))) {
                    header('Location: '.$return,true,303);
                    exit;
                }
                $error = __('plugins.generic.citationReview.useAFreshCodeFromYourAuthenticator');
            } else {
                if (!SecondFactor::ready($request,$editor) || !is_string($action) || !isset(self::ACTIONS[$action])
                    || !ctype_digit((string)($_POST['candidate']??'')) || !ctype_digit((string)($_POST['revision']??''))) $this->deny();
                $saved = Queue::decide($cid,$editor->uid,(int)$_POST['candidate'],(int)$_POST['revision'],$action);
                $session->put('crCitationNotice',$saved ? $action : 'stale');
                header('Location: '.$return,true,303);
                exit;
            }
        }
        $this->setupTemplate($request);
        $view = TemplateManager::getManager($request);
        $view->addStyleSheet('crCitationQueue',$request->getBaseUrl().'/'.$this->plugin->getPluginPath().
            '/review.css?v='.filemtime(__DIR__.'/review.css'),['contexts'=>'backend']);
        $view->assign(['pageTitle'=>__('plugins.generic.citationReview.citationReview'),'jcHome'=>$home,'jcReturn'=>$return,'jcError'=>$error]);
        if (!SecondFactor::ready($request,$editor)) {
            $view->display($this->plugin->getTemplateResource('verify.tpl'));
            return;
        }
        $q = DB::table('cr_citations')->where('journal_id',$cid);
        $counts = (clone $q)->selectRaw('state, COUNT(*) AS total')->groupBy('state')->pluck('total','state')->all();
        $events = DB::table('cr_events as e')->where('e.journal_id',$cid);
        $counts['history'] = (clone $events)->count();
        $catalog = Queue::catalog($cid);
        $entries = [];
        $size = 15;
        $start = min($start,max(0,(int)floor((($counts[$filter]??0)-1)/$size)*$size));
        if ($filter==='history') {
            $list = $events->join('cr_citations as c','c.id','=','e.citation_id')->where('c.journal_id',$cid)
                ->leftJoin('users as u','u.user_id','=','e.actor_id')->select(['c.*','e.action','e.created_at as changed','u.username'])
                ->orderByDesc('e.id');
        } else {
            $list = $q->where('state',$filter)->orderByDesc($filter==='pending'?'found_at':'decided_at')->orderByDesc('id');
        }
        foreach ($list->offset($start)->limit($size)->get() as $row) {
            $target = $catalog[$row->target_doi] ?? null;
            $available = $target && $target['id']==$row->submission_id;
            $entries[] = ['id'=>$row->id, 'revision'=>$row->revision, 'source'=>Queue::sourceUrl($row),
                'title'=>$row->title,'authors'=>$row->authors,'venue'=>$row->venue,'year'=>$row->year,
                'oa'=>$row->source_oa, 'doi'=>$row->source_doi,'targetDoi'=>$row->target_doi,'evidence'=>str_starts_with($row->evidence,'DOI match.') ? __('plugins.generic.citationReview.evidence.doi') : __('plugins.generic.citationReview.evidence.lookup'),
                'flag'=>!str_starts_with($row->evidence,'DOI match.'),
                'article'=>$available ? $target['title'] : __('plugins.generic.citationReview.noLongerPublished'),
                'url'=>$available ? $request->url(null,'article','view',[$target['path']]) : '',
                'event'=>ucfirst($row->action??''), 'actor'=>$row->username??($row->action??'' ? __('plugins.generic.citationReview.system') : ''),
                'date'=>$row->changed??($filter==='pending'?$row->found_at:$row->decided_at)];
        }
        $server = ServerJob::enabled();
        $runs = DB::table('cr_runs')->where('journal_id',$cid)->where('origin','server');
        $last = (clone $runs)->orderByDesc('id')->first();
        $lastGood = (clone $runs)->whereIn('status',['complete','partial'])->max('finished_at');
        $notice = self::ACTIONS[$session->get('crCitationNotice')??'']??'';
        $session->forget('crCitationNotice');
        $view->assign(['jcServer'=>$server,'jcStale'=>$server && (!$lastGood || strtotime($lastGood.' UTC') < time()-26*3600),
            'jcList'=>$entries, 'jcCounts'=>$counts+array_fill_keys(array_keys(Queue::TABS),0),
            'jcFilter'=>$filter,'jcTabs'=>array_map(fn($key)=>__($key),Queue::TABS),'jcLast'=>(array)$last,'jcNotice'=>$notice ? __($notice) : '','jcOffset'=>$start,
            'jcLimit'=>$size,'jcMore'=>($counts[$filter]??0)>$start+$size]);
        $view->display($this->plugin->getTemplateResource('review.tpl'));
    }
}
