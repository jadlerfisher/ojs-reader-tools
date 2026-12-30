<?php
use APP\plugins\generic\publicationHealthCheck\{Crossref,Audit};
use APP\facades\Repo;
use Illuminate\Support\Facades\DB;
use PKP\config\Config;
use PKP\db\DAORegistry;

if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
umask(0077);
$journal = $argv[1] ?? '';
if (!preg_match('/^[a-z0-9_-]+$/iD',$journal) || ($argv[2] ?? '')!=='--online') {
    fwrite(STDERR,"Usage: php plugins/generic/publicationHealthCheck/refresh.php JOURNAL_PATH --online\n");
    exit(2);
}
if (!chdir(dirname(__DIR__,3)) || !is_file('tools/bootstrap.php')) exit(1);
$_SERVER['PATH_INFO'] = '/index/index';
$_SERVER['REQUEST_URI'] = '/index.php/index/index';
$_SERVER['SCRIPT_NAME'] = '/index.php';
require 'tools/bootstrap.php';
new \PKP\cliTool\CommandLineTool([]);
if (Config::getVar('general','sandbox') || !extension_loaded('curl')) {
    fwrite(STDERR,"Online refresh requires cURL and is disabled in sandbox mode.\n");
    exit(2);
}
$id = (int) DB::table('journals')->where('path',$journal)->value('journal_id');
$ctx = $id ? app('context')->get($id) : null;
if (!$ctx || $ctx->getPath()!==$journal || !$ctx->getData('enabled')
    || !DAORegistry::getDAO('PluginSettingsDAO')->getSetting($id,'publicationhealthcheckplugin','enabled')) {
    fwrite(STDERR,"Verify journal and enabled plugin.\n");
    exit(2);
}
\APP\core\Application::get()->getRequest()->getRouter()->_context=$ctx;
$lock = fopen(rtrim(Config::getVar('files','files_dir'),'/').'/publicationHealthCheck.lock','c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) exit(2);
$updated = 0;
$start = time();
foreach (Audit::published($id)->select('s.submission_id')->lazy(100) as $row) {
    $p = Repo::submission()->get($row->submission_id)?->getCurrentPublication();
    $doi = Crossref::doi($p?->getDoi());
    if (!$doi || (Crossref::read($id,$doi)['time'] ?? 0) > time()-86400) continue;
    try {
        $result = Crossref::lookup($doi);
        Crossref::store($id,$doi,$result);
    } catch (\Throwable $e) {
        fwrite(STDERR,"Refresh stopped at submission ".$row->submission_id.". Check cURL, provider status and file permissions.\n");
        exit(1);
    }
    if (++$updated>=100 || time()-$start>600) break;
    sleep(2);
}
echo "Refreshed $updated records.\n";
