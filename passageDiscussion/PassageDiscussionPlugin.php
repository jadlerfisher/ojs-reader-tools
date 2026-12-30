<?php
namespace APP\plugins\generic\passageDiscussion;

use APP\core\Application;
use APP\template\TemplateManager;
use Illuminate\Support\Facades\DB;
use PKP\plugins\GenericPlugin;
use PKP\plugins\Hook;

/** Reader discussion is opt-in on the journal host and closed elsewhere. */
class PassageDiscussionPlugin extends GenericPlugin
{
    public function getDisplayName() { return __('plugins.generic.passageDiscussion.displayName'); }
    public function getDescription() { return __('plugins.generic.passageDiscussion.description'); }

    /** The Gallery installer runs this migration before any journal is enabled. */
    public function getInstallMigration(): \Illuminate\Database\Migrations\Migration
    {
        return new class extends \Illuminate\Database\Migrations\Migration {
            public function up(): void
            {
                Schema::install();
            }
        };
    }

    /** Also support manual copies and journals added after the initial install. */
    public function setEnabled($enabled)
    {
        $cid = (int) $this->getCurrentContextId();
        if ($enabled && $cid) {
            Schema::install($cid);
            $this->updateSetting($cid, 'initialized', true, 'bool');
        }
        parent::setEnabled($enabled);
    }

    public function register($category,$path,$mainContextId=null)
    {
        if (!parent::register($category,$path,$mainContextId)) return false;
        $cid=$mainContextId ?: $this->getCurrentContextId();
        if ($cid && $this->getEnabled($cid) && $this->getSetting($cid,'initialized')) {
            Hook::add('Templates::Article::Footer::PageFooter',$this->render(...));
            Hook::add('TemplateManager::display',$this->article(...),Hook::SEQUENCE_LAST);
            Hook::add('LoadHandler',$this->route(...));
            Hook::add('TemplateManager::setupBackendPage',$this->dashboard(...));
        }
        return true;
    }

    public function route($hook,$args): bool
    {
        if ($args[0]==='discussionGuidelines' && $args[1]==='index') {
            $args[3]=new GuidelinesHandler($this);
            return true;
        }
        if ($args[0]!=='readerNotes' || $args[1]!=='index') return false;
        $args[3]=new ModerationHandler($this);
        return true;
    }

    public function access($request): Access {
        return new Access((int)$request->getContext()?->getId(),(int)$request->getUser()?->getId());
    }

    public function canReview($request): bool {
        return $request->getContext() && $this->access($request)->staff();
    }

    public function dashboard(): bool
    {
        $request=Application::get()->getRequest();
        if (!$this->canReview($request)) return false;
        $view=TemplateManager::getManager($request);
        $menu=$view->getState('menu')??[];
        $menu['pdNotes']=['name'=>__('plugins.generic.passageDiscussion.readerDiscussions'),'icon'=>'ReviewAssignments',
            'url'=>$request->url(null,'readerNotes','index'),
            'isCurrent'=>$request->getRequestedPage()==='readerNotes'];
        $view->setState(['menu'=>$menu]);
        return false;
    }

    // Stable text anchors scoped to a publication version. Do not silently move a
    // comment to a different paragraph when an HTML galley is replaced.
    public function passages(string $html): array
    {
        $doc=new \DOMDocument();
        $doc->loadHTML('<meta charset="utf-8">'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
        $nodes=(new \DOMXPath($doc))->query('//*[contains(concat(" ",normalize-space(@class)," "), " article-body ")]//p');
        if (!$nodes->length) $nodes=$doc->getElementsByTagName('p');
        $result=[]; $seen=[];
        foreach ($nodes as $idx=>$node) {
            $text=trim(preg_replace('/\s+/u',' ',$node->textContent));
            if ($text==='') continue;
            $occurrence=($seen[$text]??0)+1;
            $seen[$text]=$occurrence;
            $key=hash('sha256',$occurrence."\n".$text);
            $result[$key]=['number'=>$idx+1,'quote'=>mb_strimwidth($text,0,100,'…'),'context'=>mb_strimwidth($text,0,260,'…')];
        }
        return $result;
    }

    private function deny(int $code,string $text): never
    {
        http_response_code($code);
        header('Content-Type: text/plain; charset=utf-8');
        exit($text);
    }

    public function article($hook,$args)
    {
        $req=Application::get()->getRequest();
        $context=$req->getContext();
        if (!$context||$req->getRequestedPage()!=='article'||$req->getRequestedOp()!=='view') return false;
        $view=$args[0];
        $html=$view->getTemplateVars('inlineHtmlGalley');
        $article=$view->getTemplateVars('article');
        $issue=$view->getTemplateVars('issue');
        $pub=$view->getTemplateVars('publication');
        if (!$html||!$article||!$pub||!$issue||!$issue->getPublished()||
            $issue->getJournalId()!=$context->getId()||$article->getData('contextId')!=$context->getId()||
            $article->getData('status')!=3||$pub->getData('status')!=3||$pub->getData('issueId')!=$issue->getId()||
            $article->getCurrentPublication()->getId()!=$pub->getId()||!$pub->getData('datePublished')||
            strtotime($pub->getData('datePublished'))>time()) return false;
        $html=ArticleIsolation::clean($html);
        $view->assign('inlineHtmlGalley',$html);
        $passages=$this->passages($html);
        if (!$passages) return false;
        $user=$req->getUser();
        $uid=(int)($user?->getId()??0);
        $cid=(int)$context->getId();
        $a=$this->access($req);
        $issueId=(int)$issue->getId(); $sectionId=(int)$pub->getData('sectionId');
        $assigned=(bool)$a->label($issueId,$sectionId);
        $editor=$assigned && SecondFactor::ready($req,$a);
        $reader=$a->reader && !$a->suspended();
        $scope=['journal_id'=>$cid,'submission_id'=>(int)$article->getId(),'publication_id'=>(int)$pub->getId()];
        $query=DB::table('pd_notes')->where($scope);
        $url=$req->url(null,'article','view',[$article->getBestId()]);
        if ($uid) header('Cache-Control: private, no-store');
        if (($_SERVER['REQUEST_METHOD']??'GET')==='POST' && isset($_POST['pdAction'])) {
            if (!$uid || !$req->checkCSRF()) $this->deny(403,__('plugins.generic.passageDiscussion.signInAndReloadThisArticleTo'));
            $ctx=$scope+['issue_id'=>$issueId,'section_id'=>$sectionId];
            $action=$_POST['pdAction'];
            try {
                DiscussionRules::ingress($a,$req,$_POST);
                (new DiscussionRules($a,$ctx,$passages,$editor))->act($_POST,$req->getSession()->getId());
            } catch (\DomainException $e) {
                $this->deny($e->getCode(),$e->getMessage());
            }
            $req->getSession()->put('pdReviewResult',$action);
            if ($editor && isset($_POST['fromQueue']) && !in_array($action,['submit','withdraw','report'],true)) {
                $filter=is_string($_POST['filter']??null)&&isset(DiscussionRules::VIEWS[$_POST['filter']])?$_POST['filter']:'pending';
                header('Location: '.$req->url(null,'readerNotes','index',null,['filter'=>$filter]),true,303);
                exit;
            }
            header('Location: '.$url.'#pd-discussion',true,303);
            exit;
        }
        $preview=$req->getUserVar('discussion')==='approved';
        if ($preview) { $reader=false; $editor=false; $uid=0; }
        $visible=(clone $query)->where(function($q)use($uid,$editor){
            $q->where('state','approved');
            if ($editor) $q->orWhere('state','pending');
            elseif ($uid) $q->orWhere(fn($mine)=>$mine->where('author_id',$uid)->where('state','pending'));
        })->orderBy('id')->get();
        $labels=[];
        foreach($visible->pluck('author_id')->unique() as $author) $labels[$author]=(new Access($cid,(int)$author))->label($issueId,$sectionId);
        $reported=$uid?DB::table('pd_reports')->where(['journal_id'=>$cid,'reporter_id'=>$uid])->whereIn('note_id',$visible->pluck('id'))->pluck('note_id')->all():[];
        $threads=[]; $pending=0; $total=0;
        foreach ($visible as $row) {
            $key=$row->passage;
            if (!isset($passages[$key])) continue;
            if ($row->parent_id && !isset($threads[$row->parent_id])) continue;
            $item=['id'=>$row->id,'message'=>$row->body,'state'=>$row->state,'when'=>substr($row->posted,0,10),
                'moderator'=>$labels[$row->author_id]??null,'reported'=>in_array($row->id,$reported),
                'own'=>$uid==(int)$row->author_id,'replies'=>[],'anchor'=>$passages[$key]];
            if ($row->state==='approved') $total++; else $pending++;
            if ($row->parent_id) $threads[$row->parent_id]['replies'][]=$item;
            else $threads[$row->id]=$item;
        }
        uasort($threads,static fn($a,$b)=>$a['anchor']['number']<=>$b['anchor']['number']);
        $message=$req->getSession()->get('pdReviewResult');
        $req->getSession()->forget('pdReviewResult');
        $paused=$a->paused();
        $view->assign('pdNotes',[
            'url'=>$url,'version'=>$pub->getId(),'reader'=>$reader&&!$paused,'mayReport'=>$reader,'paused'=>$paused,'suspended'=>$uid&&$a->suspended(),'editor'=>$editor,'signedIn'=>(bool)$uid,
            'preview'=>$preview,'dashboard'=>!$preview&&$assigned?$req->url(null,'readerNotes','index'):null,
            'threads'=>$threads,'pending'=>$pending,'count'=>$total,'message'=>isset(DiscussionRules::RESULTS[$message]) ? __(DiscussionRules::RESULTS[$message]) : '',
            'guidelines'=>$req->url(null,'discussionGuidelines','index'),'reasons'=>array_map(fn($key)=>__($key),DiscussionRules::REASONS),
            'check'=>$reader?DiscussionRules::puzzle($req->getSession(),$a):null,
            'passages'=>$reader&&!$paused?$passages:[],'login'=>$req->url(null,'login',null,null,['source'=>$url.'#pd-discussion'])
        ]);

        $base=$req->getBaseUrl().'/'.$this->getPluginPath().'/';
        $view->addStyleSheet('passageDiscussion',$base.'notes.css?v='.filemtime(__DIR__.'/notes.css'));
        $view->addJavaScript('passageDiscussion',$base.'notes.js?v='.filemtime(__DIR__.'/notes.js'));
        return false;
    }


    public function render($hook,$args): bool
    {
        $view=TemplateManager::getManager(Application::get()->getRequest());
        if ($view->getTemplateVars('pdNotes')) {
            $args[2].=$view->fetch($this->getTemplateResource('notes.tpl'));
        }
        return false;
    }
}
