<?php
namespace APP\plugins\generic\passageDiscussion;

use APP\facades\Repo;
use APP\handler\Handler;
use APP\template\TemplateManager;
use Illuminate\Support\Facades\DB;
use PKP\plugins\PluginRegistry;
use PKP\security\authorization\PKPSiteAccessPolicy;
use PKP\security\Role;

/** Editors use the same scoped, version-checked POST as the article reader. */
class ModerationHandler extends Handler
{
    public $_isBackendPage=true;

    public function __construct(private PassageDiscussionPlugin $plugin)
    {
        parent::__construct();
        $this->addRoleAssignment([Role::ROLE_ID_MANAGER,Role::ROLE_ID_SUB_EDITOR],['index']);
    }

    public function authorize($request,&$args,$roleAssignments)
    {
        $this->addPolicy(new PKPSiteAccessPolicy($request,null,$roleAssignments));
        return parent::authorize($request,$args,$roleAssignments);
    }

    private function articleData($request,$row): ?array
    {
        $article=Repo::submission()->get($row->submission_id);
        $pub=$article?->getCurrentPublication();
        if (!$pub || $pub->getId()!=$row->publication_id || !$pub->getData('datePublished') ||
            strtotime($pub->getData('datePublished'))>time()) return null;
        $inline=PluginRegistry::getPlugin('generic','inlinehtmlgalleyplugin');
        if (!$inline || !is_callable([$inline,'_extractBodyContents']) || !$inline->getEnabled($request->getContext()->getId())) return null;
        foreach ($article->getGalleys() as $galley) {
            if ($galley->getFileType()!=='text/html') continue;
            $file=$galley->getFile();
            if (!$file || $file->getData('submissionId')!=$article->getId()) return null;
            $contents=app('file')->fs->read($file->getData('path'));
            $body=$inline->_extractBodyContents($contents,$request->getContext()->getId());
            return ['url'=>$request->url(null,'article','view',[$article->getBestId()]),
                'title'=>strip_tags($pub->getLocalizedFullTitle()),'passages'=>$this->plugin->passages(ArticleIsolation::clean($body))];
        }
        return null;
    }

    public function index($args,$request)
    {
        header('Cache-Control: private, no-store');
        if (!$this->plugin->canReview($request)) {
            http_response_code(403);
            exit(__('plugins.generic.passageDiscussion.aJournalEditorAccountIsRequired'));
        }
        $this->setupTemplate($request);
        $view=TemplateManager::getManager($request);
        $cid=$request->getContext()->getId();
        $a=$this->plugin->access($request);
        $session=$request->getSession();
        $home=$request->url(null,'readerNotes','index');
        $view->addStyleSheet('pdReview',$request->getBaseUrl().'/'.$this->plugin->getPluginPath().
            '/moderation.css?v='.filemtime(__DIR__.'/moderation.css'),['contexts'=>'backend']);
        $view->assign(['pageTitle'=>__('plugins.generic.passageDiscussion.readerDiscussions'),'jnHome'=>$home]);
        $error='';
        if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
            if (!$request->checkCSRF()) { http_response_code(403);exit(__('plugins.generic.passageDiscussion.reloadTheDashboardAndTryAgain')); }
            $op=$_POST['op']??'';
            if ($op==='verify') {
                if (!SecondFactor::confirm($request,$a,is_string($_POST['otp']??null)?trim($_POST['otp']):'')) {
                    $error=__('plugins.generic.passageDiscussion.verificationFailedUseANewCodeAfter');
                } else { header('Location: '.$home,true,303);exit; }
            } elseif ($a->global && SecondFactor::ready($request,$a) && in_array($op,['pause','reopen'],true)) {
                try {
                    DiscussionRules::toggle($a,$op,true,$_POST['confirm']??null);
                } catch (\DomainException $e) {
                    http_response_code($e->getCode());
                    exit(htmlspecialchars($e->getMessage(),ENT_QUOTES,'UTF-8'));
                }
                $session->put('pdReviewResult',$op);
                header('Location: '.$home,true,303);exit;
            } else { http_response_code(403);exit(__('plugins.generic.passageDiscussion.moderationAccessRequired')); }
        }
        if (!SecondFactor::ready($request,$a)) {
            $view->assign(['jnError'=>$error]);
            $view->display($this->plugin->getTemplateResource('verify.tpl'));
            return;
        }
        DiscussionRules::cleanup($a);
        $filter=$request->getUserVar('filter');
        if (!is_string($filter)||!isset(DiscussionRules::VIEWS[$filter])) $filter='pending';
        $logs=DB::table('pd_events as e')->where('e.journal_id',$cid);
        $a->restrict($logs,'e');
        $recent=(clone $logs)->where('created','>=',gmdate('Y-m-d H:i:s',time()-1800))
            ->whereIn('action',['blocked','locked','reported','spam'])->count();
        $events=[];
        $offset=max(0,min(1000000,(int)$request->getUserVar('start')));
        if ($filter==='history') {
            foreach ((clone $logs)->orderByDesc('id')->offset($offset)->limit(30)->get() as $ev) {
                $events[]=['date'=>$ev->created,'action'=>ucfirst($ev->action),'note'=>$ev->note_id,'detail'=>$ev->detail,'actor'=>$ev->actor_id];
            }
        }
        $rows=DB::table('pd_notes as n')
            ->join('submissions as s','s.submission_id','=','n.submission_id')
            ->join('publications as p','p.publication_id','=','n.publication_id')
            ->join('issues as i','i.issue_id','=','p.issue_id')
            ->leftJoin('pd_notes as parent',function($join) {
                $join->on('parent.id','=','n.parent_id')->on('parent.journal_id','=','n.journal_id')
                    ->on('parent.submission_id','=','n.submission_id')->on('parent.publication_id','=','n.publication_id')
                    ->on('parent.passage','=','n.passage')->where('parent.state','=','approved');
            })
            ->whereColumn('s.current_publication_id','n.publication_id')->whereColumn('p.submission_id','n.submission_id')
            ->where('n.journal_id',$cid)->where('s.context_id',$cid)->where('i.journal_id',$cid)
            ->where('i.published',1)->where('s.status',3)->where('p.status',3)
            ->whereIn('n.state',['pending','approved','spam'])
            ->where(fn($q)=>$q->whereNull('n.parent_id')->orWhereNotNull('parent.id')->orWhere('n.state','spam'));
        $a->restrict($rows,'p');
        $counts=['pending'=>0,'approved'=>0,'reported'=>0,'spam'=>0,'history'=>(clone $logs)->count()];
        $open=DB::table('pd_reports')->where(['journal_id'=>$cid])->whereNull('closed')->select('note_id');
        foreach ((clone $rows)->groupBy('n.state')->selectRaw('n.state, COUNT(*) AS total')->get() as $t) $counts[$t->state]=$t->total;
        $counts['reported']=(clone $rows)->where('n.state','approved')->whereIn('n.id',clone $open)->count();
        if ($filter==='reported') $rows->where('n.state','approved')->whereIn('n.id',$open);
        else $rows->where('n.state',$filter);
        $rows=$rows->orderBy('n.id')->offset($offset)->limit(30)
          ->get(['n.*','parent.body as original','p.issue_id','p.section_id']);
        $reports=DB::table('pd_reports')->where('journal_id',$cid)->whereNull('closed')
            ->whereIn('note_id',$rows->pluck('id'))->get(['reason','note_id'])->groupBy('note_id');
        $articles=[]; $items=[]; $authors=[];
        foreach ($rows as $row) {
            $author=$authors[$row->author_id]??=new Access($cid,(int)$row->author_id);
            if (!array_key_exists($row->publication_id,$articles)) {
                $articles[$row->publication_id]=$this->articleData($request,$row);
            }
            $article=$articles[$row->publication_id];
            $passage=$article['passages'][$row->passage]??null;
            if (!$passage) continue;
            $flags=($reports[$row->id]??collect())->map(fn($r)=>isset(DiscussionRules::REASONS[$r->reason]) ? __(DiscussionRules::REASONS[$r->reason]) : __('plugins.generic.passageDiscussion.otherConcern'))->all();
            $items[]=['id'=>$row->id,'version'=>$row->publication_id,'own'=>$row->author_id==$a->uid,
                'moderator'=>$author->label($row->issue_id,$row->section_id),'staff'=>$author->staff(),
                'suspended'=>$author->suspended(),'links'=>$row->links,'reports'=>array_count_values($flags),
                'date'=>gmdate('j M Y',strtotime($row->posted.' UTC')),'message'=>$row->body,'parent'=>$row->original,
                'title'=>$article['title'],'url'=>$article['url'],'passage'=>$passage,'thread'=>$row->parent_id?:$row->id];
        }
        $notice=DiscussionRules::RESULTS[$session->get('pdReviewResult')]??null;
        $message=$notice ? __($notice) : '';
        $session->forget('pdReviewResult');
        $view->assign(['jnItems'=>$items,'jnCounts'=>$counts,'jnFilter'=>$filter,'jnResult'=>$message,
            'jnStaff'=>$a->global,'jnPaused'=>$a->paused(),'jnViews'=>array_map(fn($key)=>__($key),DiscussionRules::VIEWS),'jnEvents'=>$events,
            'jnOffset'=>$offset,'jnAlerts'=>$recent,'jnScope'=>$a->global??($a->issues?__('plugins.generic.passageDiscussion.assignedIssues'):__('plugins.generic.passageDiscussion.assignedSections'))]);
        $view->display($this->plugin->getTemplateResource('moderation.tpl'));
    }
}
