<?php
// Run only from a private shell. Never schedule device enrollment.
use APP\plugins\generic\passageDiscussion\{Access,SecondFactor,Schema};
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
requireState(preg_match('/^[a-zA-Z0-9_-]+$/D',$path) && in_array($action,explode(', ','init, enroll, revoke, guest, section'),true),
    "Usage: php plugins/generic/passageDiscussion/manage.php JOURNAL_PATH COMMAND [arguments]\nCommands: init, enroll, revoke, guest, section");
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
$plugin='passagediscussionplugin';
if ($action==='init') {
    Schema::install($cid);
    $dao->updateSetting($cid,$plugin,'initialized',true,'bool');
    exit("Tables ready. No account was enrolled.\n");
}
requireState($dao->getSetting($cid,$plugin,'initialized'),'Run init for this journal first');

requireState(stream_isatty(STDIN) && stream_isatty(STDOUT),'Use an interactive private terminal only');
requireState(isset($argv[3]) && ctype_digit($argv[3]) && (int)$argv[3]>0,'Specify a numeric OJS user ID');
$uid=(int)$argv[3];
$a=new Access($cid,$uid);
if (in_array($action,['guest','section'],true)) {
    requireState(count($argv)===7 && ctype_digit($argv[4]) && ctype_digit($argv[5]) && ctype_digit($argv[6]),'Specify group ID, scope ID and expiry in days');
    [$gid,$scope,$days]=array_map('intval',array_slice($argv,4));
    $guest=$action==='guest';
    requireState($a->verified && $scope>0 && $days>0 && $days<=365,'Validate user, scope and expiry');
    requireState(DB::table($guest?'issues':'sections')->where('journal_id',$cid)->where($guest?'issue_id':'section_id',$scope)->exists(),'Unknown scope');
    $row=['journal_id'=>$cid,'user_id'=>$uid,'user_group_id'=>$gid,'issue_id'=>$guest?$scope:0,'section_id'=>$guest?0:$scope];
    DB::transaction(function()use($a,$row,$days,$guest,$scope,$uid,$cid,$gid){
        $member=DB::table('user_groups as g')->join('user_user_groups as a','a.user_group_id','=','g.user_group_id')
            ->where('g.context_id',$cid)->where('g.user_group_id',$gid)->where('a.user_id',$uid)
            ->where('g.role_id',\PKP\security\Role::ROLE_ID_SUB_EDITOR)
            ->where(fn($q)=>$q->whereNull('a.date_start')->orWhere('a.date_start','<=',\PKP\core\Core::getCurrentDate()))
            ->where(fn($q)=>$q->whereNull('a.date_end')->orWhere('a.date_end','>',\PKP\core\Core::getCurrentDate()))
            ->exists();
        if (!$member) throw new LogicException('Active sub-editor group required');
        DB::table('pd_grants')->updateOrInsert($row,['until'=>gmdate('Y-m-d H:i:s',time()+86400*$days)]);
        $check=new Access($cid,$uid);
        if(!isset(($guest?$check->issues:$check->sections)[$scope])) throw new LogicException('Role inactive');
        $a->log('scope provisioned',0,'CLI grant for '.$days.' days',$row);
    });
    exit("Scoped grant saved.\n");
}
if ($action==='revoke') {
    SecondFactor::revoke($a);
    exit("Device revoked. Old verification sessions will fail.\n");
}
requireState($action==='enroll' && $a->staff() && !$a->suspended(),'An active, verified moderator assignment is required');
DB::beginTransaction();
try {
    $seed=SecondFactor::enroll($a);
    fwrite(STDOUT,"passageDiscussion / $path setup key for OJS ID ".$uid." (TOTP, 30 seconds, 6 digits)\n".$seed."\nEnter the code to finish: ");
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
