<?php
namespace APP\plugins\generic\issueSideMenu;

use APP\core\Application;
use APP\facades\Repo;
use APP\template\TemplateManager;
use PKP\plugins\GenericPlugin;
use PKP\plugins\Hook;

class IssueSideMenuPlugin extends GenericPlugin
{
    public function getDisplayName() { return __('plugins.generic.issueSideMenu.displayName'); }
    public function getDescription() { return __('plugins.generic.issueSideMenu.description'); }

    public function register($category,$path,$mainContextId=null)
    {
        if (!parent::register($category,$path,$mainContextId)) return false;
        if ($this->getEnabled($mainContextId)) {
            Hook::add('TemplateManager::display',$this->issueReader(...));
            Hook::add('Templates::Article::Footer::PageFooter',$this->render(...));
        }
        return true;
    }

    public function render($hook,$args): bool
    {
        $view=TemplateManager::getManager(Application::get()->getRequest());
        if ($view->getTemplateVars('ismContents')) {
            $args[2].=$view->fetch($this->getTemplateResource('menu.tpl'));
        }
        return false;
    }

    /** Follow the same section order and article sequence as OJS's IssueHandler. */
    public function issueReader($hook, $args)
    {
        $req = Application::get()->getRequest();
        if ($req->getRequestedPage() !== 'article' || !$req->getContext() || $req->getRequestedOp() !== 'view') return false;
        $view = $args[0];
        $issue = $view->getTemplateVars('issue');
        $paper = $view->getTemplateVars('article');
        if (!$issue || !$paper ||
            !$issue->getPublished() || $paper->getData('contextId') != $req->getContext()->getId()
            || $paper->getCurrentPublication()?->getId() != $view->getTemplateVars('publication')?->getId() || $issue->getJournalId() != $req->getContext()->getId()) return false;
        $groups = $titles = [];
        foreach (Repo::section()->getByIssueId($issue->getId()) as $section) {
            $groups[$section->getId()] = [];
            $title = trim(strip_tags($section->getLocalizedTitle()));
            $titles[$section->getId()] = $title;
        }
        $papers = Repo::submission()->getCollector()
            ->filterByContextIds([$req->getContext()->getId()])
            ->filterByIssueIds([$issue->getId()])
            ->filterByStatus([\PKP\submission\PKPSubmission::STATUS_PUBLISHED])
            ->orderBy(\APP\submission\Collector::ORDERBY_SEQUENCE, \APP\submission\Collector::ORDER_DIR_ASC)
            ->getMany();
        foreach ($papers as $item) {
            $pub = $item->getCurrentPublication();
            if (!$pub || $pub->getData('issueId') != $issue->getId() || $pub->getData('status') != 3
                || !$pub->getData('datePublished') || strtotime($pub->getData('datePublished'))>time()) continue;
            $groups[$pub->getData('sectionId')][] = [
                'id' => $item->getBestId(),
                'title' => trim(strip_tags($pub->getLocalizedFullTitle())),
                'current' => $item->getId() == $paper->getId()
            ];
        }
        $items = array_merge([], ...array_values($groups));
        $index = array_search(true, array_column($items,'current'),true);
        if ($index !== false && count($items) > 1) {
            $base=$req->getBaseUrl().'/'.$this->getPluginPath().'/';
            $view->addStyleSheet('ismMenu',$base.'menu.css');
            $view->addJavaScript('ismMenu',$base.'menu.js');
            $sections = [];
            $start = 1;
            foreach (array_filter($groups) as $id => $entries) {
                $sections[] = ['id' => $id, 'title' => $titles[$id] ?? __('plugins.generic.issueSideMenu.articles'), 'start' => $start, 'articles' => $entries];
                $start += count($entries);
            }
            $view->assign('ismSections', $sections);
            $view->assign('ismContents', $items);
            $view->assign('ismPosition', $index+1);
            $view->assign('ismPrev', $items[$index-1] ?? null);
            $view->assign('ismNext', $items[$index+1] ?? null);
        }
        return false;
    }

}
