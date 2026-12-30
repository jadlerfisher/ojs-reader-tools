<?php
// Run only from a private shell. Never schedule device enrollment.
use APP\plugins\generic\citationReview\{Access,SecondFactor,Queue,Discovery,ServerJob};
use Illuminate\Support\Facades\DB;
use PKP\db\DAORegistry;
use APP\core\Application;

if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
umask(0077);
ini_set('display_errors','0');
function requireState($ok,$message) { if(!$ok){fwrite(STDERR,$message."\n");exit(2);} }
set_exception_handler(static function(Throwable $error) {
    fwrite(STDERR,"Operation failed. Check OJS setup, permissions, and database access.\n");
    exit(1);
});
$path=$argv[1]??'';
$action=$argv[2]??'';
requireState(preg_match('/^[a-zA-Z0-9_-]+$/D',$path) && in_array($action,explode(', ','init, enroll, revoke, check, now, daily'),true),
    "Usage: php plugins/generic/citationReview/manage.php JOURNAL_PATH COMMAND [arguments]\nCommands: init, enroll, revoke, check, now, daily");
requireState(chdir(dirname(__DIR__,3)) && is_file('tools/bootstrap.php'),'Install inside plugins/generic first');
$_SERVER['PATH_INFO']='/index/index';
$_SERVER['REQUEST_URI']='/index.php'.$_SERVER['PATH_INFO'];
$_SERVER['SCRIPT_NAME']='/index.php';
require 'tools/bootstrap.php';
new \PKP\cliTool\CommandLineTool([]);
ini_set('display_errors','0');
$cid=(int)DB::table('journals')->where('path',$path)->value('journal_id');
requireState($cid && DB::table('versions')->where(['product'=>'ojs2','major'=>3,'minor'=>5,'current'=>1])->exists(),'Check journal path and OJS 3.5 version');
$context=app('context')->get($cid);
requireState($context && $context->getPath()===$path,'Use the exact journal URL path');
Application::get()->getRequest()->getRouter()->_context=$context;
$dao=DAORegistry::getDAO('PluginSettingsDAO');
$plugin='citationreviewplugin';
if ($action==='init') {
    Queue::install();
    $dao->updateSetting($cid,$plugin,'initialized',true,'bool');
    exit("Tables ready. No account was enrolled.\n");
}
requireState($dao->getSetting($cid,$plugin,'initialized'),'Run init for this journal first');

if (in_array($action,['check','now','daily'],true)) {
    requireState($dao->getSetting($cid,$plugin,'enabled'),'Enable Citation Review in this journal');
    $staff=false;
    foreach (DB::table('cr_members')->where('journal_id',$cid)->whereNotNull('authenticator')->pluck('user_id') as $uid) {
        if ((new Access($cid,(int)$uid))->global) { $staff=true; break; }
    }
    requireState($staff,'Enroll an email-verified journal manager or editor first');
    requireState(extension_loaded('curl') && extension_loaded('mbstring'),'Enable PHP curl and mbstring');
    $key=trim((string)getenv('OPENALEX_API_KEY'));
    if ($action==='check') {
        $count=count(Queue::catalog($cid));
        echo json_encode(['published_dois'=>$count,'discovery_enabled'=>ServerJob::enabled(),
            'api_key_set'=>$key!==''],JSON_THROW_ON_ERROR)."\n";
        exit($count ? 0 : 2);
    }
    requireState(ServerJob::enabled(),'Discovery requires sandbox Off and [citation_review] discovery_enabled = On');
    requireState($key!=='','Set OPENALEX_API_KEY in the job environment');
    $issns=array_values(array_filter([$context->getData('onlineIssn'),$context->getData('printIssn')]));
    try {
        $result=ServerJob::run($cid,new Discovery(null,$issns,$key),$action==='now');
        echo json_encode($result,JSON_THROW_ON_ERROR)."\n";
        if ($result['status']==='partial') fwrite(STDERR,"Some DOIs were not indexed or incomplete matches were skipped.\n");
        if (in_array($result['status'],['busy','retry limit'],true)) exit(2);
    } catch (Throwable $e) {
        fwrite(STDERR,"Discovery failed. Check published DOIs, network access and API limits. HTTP or error code ".(int)$e->getCode()."\n");
        exit(1);
    }
    exit;
}

requireState(stream_isatty(STDIN) && stream_isatty(STDOUT),'Use an interactive private terminal only');
requireState(isset($argv[3]) && ctype_digit($argv[3]) && (int)$argv[3]>0,'Specify a numeric OJS user ID');
$uid=(int)$argv[3];
$a=new Access($cid,$uid);
if ($action==='revoke') {
    SecondFactor::revoke($a);
    exit("Device revoked. Old verification sessions will fail.\n");
}
requireState($action==='enroll' && $a->staff(),'An active, verified moderator assignment is required');
DB::beginTransaction();
try {
    $seed=SecondFactor::enroll($a);
    fwrite(STDOUT,"citationReview / $path setup key for OJS ID ".$uid." (TOTP, 30 seconds, 6 digits)\n".$seed."\nEnter the code to finish: ");
    unset($seed);
    if(!SecondFactor::verify($a,trim((string)fgets(STDIN)))) throw new RuntimeException();
    $a->log('device enrolled');
    DB::commit();
    echo "Device verified. Close the private terminal.\n";
} catch(Throwable $e) {
    DB::rollBack();
    fwrite(STDERR,"Enrollment cancelled. Check staff assignment and existing device.\n");
    exit(3);
}
