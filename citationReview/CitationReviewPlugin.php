<?php
namespace APP\plugins\generic\citationReview;

use APP\core\Application;
use APP\template\TemplateManager;
use APP\plugins\generic\citationReview\Access;
use PKP\plugins\GenericPlugin;
use PKP\plugins\Hook;
use Illuminate\Support\Facades\DB;

class CitationReviewPlugin extends GenericPlugin
{
    public function getDisplayName() { return __('plugins.generic.citationReview.displayName'); }
    public function getDescription() { return __('plugins.generic.citationReview.description'); }

    /** The Gallery installer runs this migration before any journal is enabled. */
    public function getInstallMigration(): \Illuminate\Database\Migrations\Migration
    {
        return new class extends \Illuminate\Database\Migrations\Migration {
            public function up(): void
            {
                Queue::install();
            }
        };
    }

    /** Also support manual copies and journals added after the initial install. */
    public function setEnabled($enabled)
    {
        $cid = (int) $this->getCurrentContextId();
        if ($enabled && $cid) {
            Queue::install();
            $this->updateSetting($cid, 'initialized', true, 'bool');
        }
        parent::setEnabled($enabled);
    }

    public function register($category, $path, $mainContextId = null)
    {
        if (!parent::register($category, $path, $mainContextId)) return false;
        $cid = $mainContextId ?: $this->getCurrentContextId();
        if ($cid && $this->getEnabled($cid) && $this->getSetting($cid, 'initialized')) {
            Hook::add('LoadHandler', $this->route(...));
            Hook::add('TemplateManager::setupBackendPage', $this->menu(...));
            Hook::add('TemplateManager::display', $this->reader(...), Hook::SEQUENCE_LAST);
            Hook::add('Templates::Article::Footer::PageFooter', $this->render(...));
        }
        return true;
    }

    public function route($hook, $args): bool
    {
        if ($args[0] !== 'citationReview' || $args[1] !== 'index') return false;
        $args[3] = new ReviewHandler($this);
        return true;
    }

    public function editor($request): ?Access
    {
        if ($request->getContext() === null || !$request->getUser() || !class_exists(Access::class)) return null;
        $a = new Access((int)$request->getContext()->getId(), (int)$request->getUser()->getId());
        return $a->global ? $a : null;
    }

    public function menu(): bool
    {
        $request = Application::get()->getRequest();
        if (!$this->editor($request)) return false;
        $view = TemplateManager::getManager($request);
        $menu = $view->getState('menu') ?? [];
        $menu['citationReview'] = ['name'=>__('plugins.generic.citationReview.citationReview'), 'icon'=>'ReviewAssignments',
            'url'=>$request->url(null,'citationReview','index'),
            'isCurrent'=>$request->getRequestedPage()==='citationReview'];
        $view->setState(['menu'=>$menu]);
        return false;
    }

    public function reader($hook, $args): bool
    {
        $req = Application::get()->getRequest();
        if ($req->getContext() === null || $req->getRequestedPage() !== 'article'
            || $req->getRequestedOp() !== 'view') return false;
        $view = $args[0];
        $pub = $view->getTemplateVars('publication');
        $article = $view->getTemplateVars('article');
        $issue = $view->getTemplateVars('issue');
        $cid = (int)$req->getContext()->getId();
        if (!$pub || !$article || !$issue || !$pub->getDoi() || $pub->getData('issueId') != $issue->getId()
            || !$issue->getPublished() || $issue->getJournalId() != $cid || $pub->getData('status') != 3
            || $article->getData('contextId') != $cid || $article->getData('status') != 3
            || $pub->getId() != $article->getCurrentPublication()?->getId()
            || !$pub->getData('datePublished') || strtotime($pub->getData('datePublished')) > time()) return false;
        if (!Discovery::validDoi(Discovery::doi($pub->getDoi()))) return false;
        $base = $req->getBaseUrl().'/'.$this->getPluginPath().'/';
        $view->addStyleSheet('crReader', $base.'reader.css');
        $view->addJavaScript('crReader', $base.'reader.js');
        $rows = DB::table('cr_citations')->where(['journal_id'=>$cid, 'submission_id'=>$article->getId(),
            'target_doi'=>Discovery::doi($pub->getDoi()), 'state'=>'approved'])
            ->orderByDesc('year')->orderBy('id')->get(['title','authors','venue','year','source_doi','source_oa','decided_at']);
        $works = [];
        foreach ($rows as $row) {
            $works[] = ['title'=>$row->title, 'authors'=>$row->authors, 'venue'=>$row->venue,
                'year'=>$row->year, 'url'=>Queue::sourceUrl($row)];
        }
        $view->assign('crCitingWorks', $works);
        $view->assign('crChecked', $works ? substr($rows->max('decided_at'),0,10) : null);
        return false;
    }

    public function render($hook, $args): bool
    {
        $view = TemplateManager::getManager(Application::get()->getRequest());
        if (is_array($view->getTemplateVars('crCitingWorks'))) {
            $args[2] .= $view->fetch($this->getTemplateResource('citing.tpl'));
        }
        return false;
    }
}
