<?php
namespace APP\plugins\generic\socialPreviewCards;

use APP\handler\Handler;
use APP\template\TemplateManager;
use PKP\security\Role;
use PKP\security\authorization\PKPSiteAccessPolicy;

class DashboardHandler extends Handler
{
    public $_isBackendPage = true;

    public function __construct(private SocialPreviewCardsPlugin $plugin)
    {
        parent::__construct();
        $this->addRoleAssignment([Role::ROLE_ID_MANAGER], ['index']);
    }

    public function authorize($request, &$args, $roleAssignments)
    {
        $this->addPolicy(new PKPSiteAccessPolicy($request, null, $roleAssignments));
        return parent::authorize($request, $args, $roleAssignments);
    }

    public function index($args, $request)
    {
        header('Cache-Control: no-store, private');
        header('X-Robots-Tag: noindex, nofollow');
        if (!$this->plugin->manages($request)) {
            http_response_code(403);
            exit;
        }
        $journal = $request->getContext();
        $id = (int) $journal->getId();
        $url = $request->url(null, 'socialPreviewCards', 'index');
        $this->setupTemplate($request);
        $view = TemplateManager::getManager($request);
        $view->addStyleSheet('socialPreviewCards', $request->getBaseUrl().'/'.$this->plugin->getPluginPath().'/admin.css', ['contexts'=> 'backend']);
        $view->assign(['pageTitle'=>$this->plugin->getDisplayName(), 'rtUrl'=>$url]);
        $style = $this->plugin->brand($journal);
        $saved = false;
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            if (!$request->checkCSRF()) { http_response_code(403); exit; }
            $changes = [];
            foreach (['name'=>130,'mark'=>15,'line'=>90] as $field=>$length) {
                $value = $_POST[$field] ?? '';
                if (!is_string($value) || mb_strlen($value)>$length) { http_response_code(422); exit; }
                $changes[$field] = Cards::plain($value);
            }
            foreach (['background','accent'] as $field) {
                if (!is_string($_POST[$field] ?? null) || !preg_match('/^#[a-f0-9]{6}$/iD',$_POST[$field])) {
                    http_response_code(422); exit;
                }
                $changes[$field] = $_POST[$field];
            }
            $changes['font'] = ($_POST['font'] ?? '') === 'sans' ? 'sans' : 'serif';
            $changes['layout'] = ($_POST['layout'] ?? '') === 'orbit' ? 'orbit' : 'waves';
            $changes['logo'] = isset($_POST['logo']);
            $style = $changes;
            $this->plugin->updateSetting($id, 'branding', $style, 'object');
            $saved = true;
        }
        $view->assign(['sp'=>$style, 'spSaved'=>$saved,
            'spImage'=>Cards::image($request,$style,Cards::plain($journal->getLocalizedName()))]);
        $view->display($this->plugin->getTemplateResource('dashboard.tpl'));
    }

}
