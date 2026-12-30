<?php
namespace APP\plugins\generic\socialPreviewCards;

use APP\core\Application;
use APP\template\TemplateManager;
use PKP\plugins\GenericPlugin;
use PKP\plugins\Hook;

class SocialPreviewCardsPlugin extends GenericPlugin
{
    public function getDisplayName() { return __('plugins.generic.socialPreviewCards.name'); }
    public function getDescription() { return __('plugins.generic.socialPreviewCards.description'); }

    public function register($category, $path, $mainContextId = null)
    {
        if (!parent::register($category, $path, $mainContextId)) return false;
        $id = $mainContextId ?: $this->getCurrentContextId();
        if ($id && $this->getEnabled($id)) {
            Hook::add('TemplateManager::display', $this->preview(...), Hook::SEQUENCE_LAST);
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
        $menu['socialPreviewCards'] = ['name' => $this->getDisplayName(), 'icon' => 'Settings',
            'url' => $r->url(null, 'socialPreviewCards', 'index'), 'isCurrent' => $r->getRequestedPage() === 'socialPreviewCards'];
        $view->setState(['menu' => $menu]);
        return false;
    }

    public function route($hook, $args): bool
    {
        if ($args[0] !== 'socialPreviewCards' || $args[1] !== 'index') return false;
        $args[3] = new DashboardHandler($this);
        return true;
    }

    public function brand($journal): array
    {
        $saved = $this->getSetting($journal->getId(), 'branding');
        return (is_array($saved) ? $saved : []) + [
            'mark'=>'', 'name'=>'', 'line'=>'', 'background'=>'#123e4b', 'accent'=>'#ffd078',
            'font'=>'serif', 'layout'=>'waves', 'logo'=>false,
        ];
    }

    public function preview($hook, $args): bool
    {
        $r = Application::get()->getRequest();
        if (!$r->getContext() || !in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET','HEAD'], true)
            || isset($_GET['preview']) || $r->getContext()->getData('restrictSiteAccess')) return false;
        try {
            Cards::attach($r, $args[0], $args[1], $this->brand($r->getContext()));
        } catch (\Throwable $e) {
            error_log('Social Preview Cards could not create a preview ('.get_class($e).').');
        }
        return false;
    }
}
