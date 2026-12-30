<?php
namespace APP\plugins\generic\passageDiscussion;

use Illuminate\Support\Facades\DB;
use PKP\core\Core;
use PKP\security\Role;

/** Check current journal membership by role ID, independent of translated group names. */
final class Access
{
    public array $issues=[], $sections=[];
    public ?string $global=null;
    public bool $reader=false;
    public bool $verified=false;
    public bool $new=true;
    public function __construct(public int $cid, public int $uid)
    {
        if (!$uid) return;
        $user=DB::table('users')->where('user_id',$uid)->where('disabled',0)->first(['date_registered','date_validated']);
        if (!$user) return;
        $this->verified=!empty($user->date_validated) && strtotime($user->date_validated)>0;
        $this->new=!$user->date_registered || strtotime($user->date_registered)>time()-7*86400;
        $today=Core::getCurrentDate();
        $roles=DB::table('user_user_groups as a')->join('user_groups as g','g.user_group_id','=','a.user_group_id')
            ->where('g.context_id',$cid)->where('a.user_id',$uid)
            ->where(fn($q)=>$q->whereNull('a.date_start')->orWhere('a.date_start','<=',$today))
            ->where(fn($q)=>$q->whereNull('a.date_end')->orWhere('a.date_end','>',$today))
            ->get(['g.role_id','g.user_group_id']);
        foreach($roles as $r) {
            if ((int)$r->role_id===Role::ROLE_ID_READER) $this->reader=$this->verified;
            if (!$this->verified) continue;
            if ((int)$r->role_id===Role::ROLE_ID_MANAGER) $this->global=__('plugins.generic.passageDiscussion.journalEditor');
            if ((int)$r->role_id!==Role::ROLE_ID_SUB_EDITOR) continue;
            $rows=DB::table('pd_grants')->where(['journal_id'=>$cid,'user_id'=>$uid,'user_group_id'=>$r->user_group_id])
                ->where('until','>',gmdate('Y-m-d H:i:s'))->get();
            foreach($rows as $row) {
                if ($row->issue_id && !$row->section_id) $this->issues[$row->issue_id]=__('plugins.generic.passageDiscussion.guestEditor');
                if ($row->section_id && !$row->issue_id) $this->sections[$row->section_id]=__('plugins.generic.passageDiscussion.sectionEditor');
            }
        }
    }
    public function staff(): bool { return $this->global || $this->issues || $this->sections; }
    public function label(int $issue,int $section): ?string { return $this->global??$this->issues[$issue]??$this->sections[$section]??null; }
    public function restrict($query,string $prefix): void {
        if (!$this->global) $query->where(fn($q)=>$q->whereIn($prefix.'.issue_id',array_keys($this->issues))
            ->orWhereIn($prefix.'.section_id',array_keys($this->sections)));
    }
    public function member() {
        return DB::table('pd_members')->where(['journal_id'=>$this->cid,'user_id'=>$this->uid]);
    }
    public function suspended(): bool {
        return $this->uid && $this->member()->where('suspended_until','>',gmdate('Y-m-d H:i:s'))->exists();
    }
    public function paused(): bool {
        return (bool)DB::table('pd_control')->where('journal_id',$this->cid)->value('paused');
    }
    public function log(string $action,int $id=0,string $detail='',array $scope=[]): void {
        DB::table('pd_events')->insert(['journal_id'=>$this->cid,'actor_id'=>$this->uid,
            'note_id'=>$id,'created'=>gmdate('Y-m-d H:i:s'),'action'=>$action,'detail'=>$detail,
            'issue_id'=>$scope['issue_id']??0,'section_id'=>$scope['section_id']??0,'submission_id'=>$scope['submission_id']??0]);
    }
}
