<?php
namespace APP\plugins\generic\publicationHealthCheck;

use APP\core\Application;
use APP\template\TemplateManager;
use PKP\plugins\GenericPlugin;
use PKP\plugins\Hook;

class PublicationHealthCheckPlugin extends GenericPlugin
{
    public function getDisplayName() { return __('plugins.generic.publicationHealthCheck.name'); }
    public function getDescription() { return __('plugins.generic.publicationHealthCheck.description'); }

    public function register($category, $path, $mainContextId = null)
    {
        if (!parent::register($category, $path, $mainContextId)) return false;
        $id = $mainContextId ?: $this->getCurrentContextId();
        if ($id && $this->getEnabled($id)) {
            Hook::add('LoadHandler', $this->route(...));
            Hook::add('TemplateManager::setupBackendPage', $this->menu(...));
        }
        return true;
    }

    public function manages($request): bool
    {
        $id = $request->getContext()?->getId();
        return $id && $this->getEnabled($id)
            && $request->getUser()?->hasRole(\PKP\security\Role::ROLE_ID_MANAGER, $id);
    }

    public function menu(): bool
    {
        $r = Application::get()->getRequest();
        if (!$this->manages($r)) return false;
        $view = TemplateManager::getManager($r);
        $menu = $view->getState('menu') ?? [];
        $menu['publicationHealthCheck'] = ['name' => $this->getDisplayName(), 'icon' => 'Settings',
            'url' => $r->url(null, 'publicationHealthCheck', 'index'), 'isCurrent' => $r->getRequestedPage() === 'publicationHealthCheck'];
        $view->setState(['menu' => $menu]);
        return false;
    }

    public function route($hook, $args): bool
    {
        if ($args[0] !== 'publicationHealthCheck' || $args[1] !== 'index') return false;
        $args[3] = new DashboardHandler($this);
        return true;
    }


}
