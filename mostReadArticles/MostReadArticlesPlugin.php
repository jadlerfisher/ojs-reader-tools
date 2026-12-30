<?php
namespace APP\plugins\generic\mostReadArticles;

use APP\core\Application;
use APP\template\TemplateManager;
use PKP\plugins\GenericPlugin;
use PKP\plugins\Hook;

class MostReadArticlesPlugin extends GenericPlugin
{
    public function getDisplayName() { return __('plugins.generic.mostReadArticles.name'); }
    public function getDescription() { return __('plugins.generic.mostReadArticles.description'); }

    public function register($category, $path, $mainContextId = null)
    {
        if (!parent::register($category, $path, $mainContextId)) return false;
        $id = $mainContextId ?: $this->getCurrentContextId();
        if ($id && $this->getEnabled($id)) {
            Hook::add('Templates::Index::journal', $this->render(...));
            Hook::add('TemplateManager::display', $this->assets(...));
        }
        return true;
    }

    public function assets($hook, $args): bool
    {
        $r = Application::get()->getRequest();
        if (($r->getRequestedPage() ?: 'index')==='index' && $r->getContext()) {
            $args[0]->addStyleSheet('mostReadArticles',$r->getBaseUrl().'/'.$this->getPluginPath().'/rank.css');
        }
        return false;
    }

    public function render($hook, $args): bool
    {
        $r = Application::get()->getRequest();
        $journal = $r->getContext();
        if (!$journal || $journal->getData('restrictSiteAccess')) return false;
        $rows = Ranking::items((int)$journal->getId());
        if ($rows) {
            $view = TemplateManager::getManager($r);
            $view->assign('mrItems',$rows);
            $args[2] .= $view->fetch($this->getTemplateResource('list.tpl'));
        }
        return false;
    }
}
