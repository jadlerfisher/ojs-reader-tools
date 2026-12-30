<?php
namespace APP\plugins\generic\publicationHealthCheck;

use APP\handler\Handler;
use APP\template\TemplateManager;
use PKP\security\Role;
use PKP\security\authorization\PKPSiteAccessPolicy;

class DashboardHandler extends Handler
{
    public $_isBackendPage = true;

    public function __construct(private PublicationHealthCheckPlugin $plugin)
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
        $url = $request->url(null, 'publicationHealthCheck', 'index');
        $this->setupTemplate($request);
        $view = TemplateManager::getManager($request);
        $view->addStyleSheet('publicationHealthCheck', $request->getBaseUrl().'/'.$this->plugin->getPluginPath().'/admin.css', ['contexts'=> 'backend']);
        $view->assign(['pageTitle'=>$this->plugin->getDisplayName(), 'rtUrl'=>$url]);
        $offset = max(0, min(10000000, (int)($_GET['offset'] ?? 0)));
        $query = Audit::published($id);
        $count = $query->count();
        $rows = [];
        $flagged = 0;
        foreach ($query->limit(25)->offset($offset)->pluck('s.submission_id') as $sid) {
            if ($row = Audit::row($id, $sid, $request)) {
                $rows[] = $row;
                if ($row['flags']) $flagged++;
            }
        }
        if (($_GET['export'] ?? '') === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="publication-check-'.$offset.'.csv"');
            $out = fopen('php://output','wb');
            fputcsv($out,['ID','Article','URL','DOI','Galleys','External check','Review'],',','"','');
            foreach ($rows as $row) {
                $row['flags'] = implode(' | ',$row['flags']);
                fputcsv($out,array_map([Audit::class,'csvCell'],[
                    $row['id'],$row['title'],$row['url'],$row['doi'],$row['files'],$row['checked'],$row['flags']
                ]),',','"','');
            }
            fclose($out);
            exit;
        }
        $makeUrl = fn($params)=>$request->url(null,'publicationHealthCheck','index',null,$params);
        $view->addJavaScript('phcCheck',$request->getBaseUrl().'/'.$this->plugin->getPluginPath().'/inspect.js',['contexts'=>['backend']]);
        $view->assign('phcLabels', json_encode([
            __('plugins.generic.publicationHealthCheck.checking'),
            __('plugins.generic.publicationHealthCheck.missing'),
            __('plugins.generic.publicationHealthCheck.duplicateCitationTitle'),
            __('plugins.generic.publicationHealthCheck.missingOrDifferentCitationDoi'),
            __('plugins.generic.publicationHealthCheck.indexingRestricted'),
            __('plugins.generic.publicationHealthCheck.noCanonicalLink'),
            __('plugins.generic.publicationHealthCheck.compareCanonicalUrl'),
            __('plugins.generic.publicationHealthCheck.noCitationPdfUrl'),
            __('plugins.generic.publicationHealthCheck.externalPdfNeedsManualReview'),
            __('plugins.generic.publicationHealthCheck.checkPublicPdfResponse'),
            __('plugins.generic.publicationHealthCheck.pdfRedirectedOrHeadUnavailable'),
            __('plugins.generic.publicationHealthCheck.noFlagsOnThePublicPage'),
            __('plugins.generic.publicationHealthCheck.couldNotCheckDirectlyOpenThe')
        ]));
        $view->assign(['phcRows'=>$rows, 'phcTotal'=>$count,'phcFlagged'=>$flagged,
            'phcExport'=>$makeUrl(['offset'=>$offset, 'export'=>'csv']),
            'phcPrev'=>$offset ? $makeUrl(['offset'=>max(0,$offset-25)]) : '',
            'phcNext'=>$offset+25<$count ? $makeUrl(['offset'=>$offset+25]) : '']);
        $view->display($this->plugin->getTemplateResource('dashboard.tpl'));
    }

}
