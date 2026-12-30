<?php
namespace APP\plugins\generic\enhancedJournalFeeds;

use APP\core\Application;
use APP\template\TemplateManager;
use PKP\plugins\GenericPlugin;
use PKP\plugins\Hook;
use APP\facades\Repo;
use APP\submission\Collector;
use PKP\plugins\PluginRegistry;
use PKP\announcement\Announcement;

class EnhancedJournalFeedsPlugin extends GenericPlugin
{
    public function getDisplayName() { return __('plugins.generic.enhancedJournalFeeds.name'); }
    public function getDescription() { return __('plugins.generic.enhancedJournalFeeds.description'); }

    public function register($category, $path, $mainContextId = null)
    {
        if (!parent::register($category, $path, $mainContextId)) return false;
        $id = $mainContextId ?: $this->getCurrentContextId();
        if ($id && $this->getEnabled($id)) {
            Hook::add('Submission::Collector', $this->latest(...));
            Hook::add('TemplateManager::display', $this->prepare(...), Hook::SEQUENCE_LAST);
            Hook::add('Templates::Index::journal', $this->links(...));
        }
        return true;
    }

    /** Order before the web feed applies its item limit. */
    public function latest($hook, $args): bool
    {
        $r = Application::get()->getRequest();
        if ($r->getRequestedPage() !== 'gateway' || ($r->getRequestedArgs()[0] ?? '') !== 'WebFeedGatewayPlugin'
            || !$r->getContext() || $args[1]->orderBy !== Collector::ORDERBY_LAST_MODIFIED) return false;
        $args[0]->addSelect(['po.date_published','po.issue_id','po.seq'])
            ->where('po.date_published','<=',date('Y-m-d H:i:s'))->where('po.status',3)
            ->whereIn('po.issue_id',fn($q)=>$q->select('issue_id')->from('issues')
                ->where('journal_id',$r->getContext()->getId())->where('published',1))
            ->reorder('po.date_published','desc')->orderByDesc('po.issue_id')->orderBy('po.seq')->orderBy('s.submission_id');
        return false;
    }

    public function prepare($hook, $args): bool
    {
        $r = Application::get()->getRequest();
        $journal = $r->getContext();
        if (!$journal) return false;
        $id = $journal->getId();
        $view = $args[0];
        if ($r->getRequestedPage() !== 'gateway') {
            $feeds = [];
            foreach (['WebFeed'=>__('plugins.generic.enhancedJournalFeeds.articles'),'AnnouncementFeed'=>__('plugins.generic.enhancedJournalFeeds.announcements')] as $name=>$label) {
                $plugin = PluginRegistry::getPlugin('generic',strtolower($name).'plugin');
                $news = $name === 'AnnouncementFeed';
                if (!$plugin?->getEnabled($id) || ($news && !$journal->getData('enableAnnouncements'))) continue;
                $display = $plugin->getSetting($id,'displayPage');
                if (in_array($display,['issue','announcement'],true) && $display!==$r->getRequestedPage()) continue;
                if ($display==='homepage' && !in_array($r->getRequestedPage() ?: 'index',['index',$news?'announcement':'issue'],true)) continue;
                $contexts = $display==='homepage' ? ['frontend-index',$news?'frontend-announcement':'frontend-issue']
                    : (in_array($display,['issue','announcement'],true) ? 'frontend-'.$display : 'frontend');
                foreach (['rss2'=>'RSS','atom'=>'Atom'] as $fmt=>$type) {
                    $key = $news ? 'announcements'.ucfirst(strtolower($type)).'+xml' : 'webFeedPlugin'.$fmt;
                    $url = $r->url(null,'gateway','plugin',[$name.'GatewayPlugin',$fmt]);
                    $title = $journal->getLocalizedName().' · '.$label.' '.$type;
                    $view->addHeader($key,sprintf('<link rel="alternate" type="application/%s+xml" title="%s" href="%s">',
                        strtolower($type),htmlspecialchars($title,ENT_QUOTES),htmlspecialchars($url,ENT_QUOTES)),['contexts'=>$contexts]);
                    $feeds[] = ['label'=>$label.' '.$type,'url'=>$url];
                }
            }
            $view->assign('ejfLinks',$feeds);
            if ($feeds && ($r->getRequestedPage() ?: 'index')==='index') {
                $view->addStyleSheet('enhancedJournalFeeds',$r->getBaseUrl().'/'.$this->getPluginPath().'/feeds.css');
            }
            return false;
        }
        $path = $r->getRequestedArgs();
        if (($path[0] ?? '') === 'WebFeedGatewayPlugin') {
            $items = $view->getTemplateVars('submissions');
            if ($items) {
                $items = $items->collect()->filter(function($item) use ($id) {
                    $s = $item['submission'];
                    $p = $s->getCurrentPublication();
                    return $s->getData('contextId') == $id && $s->getData('status') == 3 && $p?->getData('status') == 3
                        && ($time = strtotime($p->getData('datePublished') ?: '')) && $time<=time();
                });
                if ($items->isNotEmpty()) self::articles($view,$items);
                else $view->assign('submissions',$items);
            }
        } elseif (($path[0] ?? '') === 'AnnouncementFeedGatewayPlugin' && in_array($path[1] ?? '',['rss2','atom'],true)) {
            $plugin = PluginRegistry::getPlugin('generic','announcementfeedplugin');
            if (!$plugin?->getEnabled($id) || !$journal->getData('enableAnnouncements')) return false;
            $query = Announcement::withContextIds([$id])->withActiveByDate()
                ->where('assoc_id',$id)->where('date_posted','<=',date('Y-m-d H:i:s'))
                ->orderByDesc('date_posted')->orderByDesc('announcement_id');
            if (($limit=(int)$plugin->getSetting($id,'recentItems')) > 0) $query->limit($limit);
            $entries = $query->get();
            $latest = $entries->first()?->datePosted ?? $view->getTemplateVars('dateUpdated');
            $view->assign(['announcements'=>$entries,'dateUpdated'=>$latest]);
            if ($path[1]==='atom') {
                $timestamp = $latest instanceof \DateTimeInterface ? $latest->getTimestamp() : (strtotime((string)$latest) ?: time());
                $view->assign('ejfUpdated',date(DATE_ATOM, $timestamp));
                $args[1] = $this->getTemplateResource('announcementAtom.tpl');
            }
        }
        return false;
    }

    public function links($hook, $args): bool
    {
        $view = TemplateManager::getManager(Application::get()->getRequest());
        if ($view->getTemplateVars('ejfLinks')) $args[2] .= $view->fetch($this->getTemplateResource('links.tpl'));
        return false;
    }

    private static function articles($view, $items): void
    {
        $sections = $ranks = [];
        $updated = 0;
        foreach ($items as $item) {
            $submission = $item['submission'];
            $pub = $submission->getCurrentPublication();
            $issue = (int)$pub->getData('issueId');
            if (!isset($sections[$issue])) {
                $sections[$issue] = [];
                if ($issue) {
                    foreach (Repo::section()->getByIssueId($issue) as $section) {
                        $sections[$issue][$section->getId()] = count($sections[$issue]);
                    }
                }
            }
            $published = strtotime((string)$pub->getData('datePublished'));
            $updated = max($updated, $published, strtotime((string)$pub->getData('lastModified')));
            $ranks[$submission->getId()] = [
                -$published, -$issue, $sections[$issue][$pub->getData('sectionId')] ?? PHP_INT_MAX,
                (float)$pub->getData('seq'), $submission->getId()
            ];
            // Some editorials have no abstract. Supply a feed synopsis without saving a metadata edit.
            $plain = html_entity_decode(strip_tags((string)$pub->getLocalizedData('abstract')), ENT_QUOTES | ENT_HTML5);
            if (!preg_match('/\S/u', $plain)) {
                $summary = __('plugins.generic.enhancedJournalFeeds.readTitle', ['title'=>strip_tags($pub->getLocalizedFullTitle())]);
                $pub->setData('abstract', $summary, \PKP\facades\Locale::getLocale());
            }
        }
        $view->assign('submissions', $items->sortBy(fn($item) => $ranks[$item['submission']->getId()])->values());
        if ($updated) $view->assign('latestDate', date('c', $updated));
    }
}
