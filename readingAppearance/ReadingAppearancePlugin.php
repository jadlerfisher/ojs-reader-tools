<?php
namespace APP\plugins\generic\readingAppearance;

use APP\core\Application;
use APP\template\TemplateManager;
use PKP\plugins\GenericPlugin;
use PKP\plugins\Hook;

class ReadingAppearancePlugin extends GenericPlugin
{
    public function getDisplayName() { return __('plugins.generic.readingAppearance.name'); }
    public function getDescription() { return __('plugins.generic.readingAppearance.description'); }

    public function register($category, $path, $mainContextId = null)
    {
        if (!parent::register($category, $path, $mainContextId)) return false;
        $id = $mainContextId ?: $this->getCurrentContextId();
        if ($id && $this->getEnabled($id)) {
            Hook::add('TemplateManager::display', $this->appearance(...), Hook::SEQUENCE_LAST);
        }
        return true;
    }

    public function appearance($hook, $args): bool
    {
        $r = Application::get()->getRequest();
        $id = $r->getContext()?->getId();
        if (!$id || $r->getRequestedPage() === 'gateway') return false;
        $base = htmlspecialchars($r->getBaseUrl().'/'.$this->getPluginPath(), ENT_QUOTES, 'UTF-8');
        $labels = htmlspecialchars(json_encode([
            __('plugins.generic.readingAppearance.readingPreferences'),
            __('plugins.generic.readingAppearance.appearance'),
            __('plugins.generic.readingAppearance.system'),
            __('plugins.generic.readingAppearance.light'),
            __('plugins.generic.readingAppearance.dark'),
            __('plugins.generic.readingAppearance.articleText'),
            __('plugins.generic.readingAppearance.default'),
            __('plugins.generic.readingAppearance.large'),
            __('plugins.generic.readingAppearance.larger')
        ]), ENT_QUOTES, 'UTF-8');
        $args[0]->addHeader('readingAppearance', '<link rel="stylesheet" href="'.$base.'/appearance.css">'.
            '<script src="'.$base.'/appearance.js" data-labels="'.$labels.'" data-journal="'.(int)$id.'"></script>');
        return false;
    }
}
