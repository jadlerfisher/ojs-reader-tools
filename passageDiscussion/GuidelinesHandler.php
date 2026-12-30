<?php
namespace APP\plugins\generic\passageDiscussion;
use APP\handler\Handler;
use APP\template\TemplateManager;

class GuidelinesHandler extends Handler
{
    public function __construct(private PassageDiscussionPlugin $plugin) { parent::__construct(); }
    public function index($args,$request) {
        if ($request->getContext()===null) { http_response_code(404);exit; }
        TemplateManager::getManager($request)->display($this->plugin->getTemplateResource('guidelines.tpl'));
    }
}
