<?php
namespace APP\plugins\generic\citationReview;

use Illuminate\Support\Facades\DB;
use PKP\core\Core;
use PKP\security\Role;

/** Check current journal membership by role ID, independent of translated group names. */
final class Access
{
    public ?string $global=null;
    public function __construct(public int $cid, public int $uid)
    {
        if (!$uid) return;
        $user=DB::table('users')->where('user_id',$uid)->where('disabled',0)->first(['date_registered','date_validated']);
        if (!$user) return;
        if (empty($user->date_validated) || strtotime($user->date_validated)<=0) return;
        $today=Core::getCurrentDate();
        $roles=DB::table('user_user_groups as a')->join('user_groups as g','g.user_group_id','=','a.user_group_id')
            ->where('g.context_id',$cid)->where('a.user_id',$uid)
            ->where(fn($q)=>$q->whereNull('a.date_start')->orWhere('a.date_start','<=',$today))
            ->where(fn($q)=>$q->whereNull('a.date_end')->orWhere('a.date_end','>',$today))
            ->where('g.role_id',Role::ROLE_ID_MANAGER)->exists();
        if ($roles) $this->global='Journal editor';
    }
    public function staff(): bool { return $this->global!==null; }
    public function member() {
        return DB::table('cr_members')->where(['journal_id'=>$this->cid,'user_id'=>$this->uid]);
    }
    public function log(string $action): void {
        DB::table('cr_access_log')->insert(['journal_id'=>$this->cid,'user_id'=>$this->uid,
            'action'=>$action,'created'=>gmdate('Y-m-d H:i:s')]);
    }
}
