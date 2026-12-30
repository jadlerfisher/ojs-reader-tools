<?php
namespace APP\plugins\generic\passageDiscussion;

use Illuminate\Support\Facades\Schema as Tables;
use Illuminate\Support\Facades\DB;

final class Schema
{
    public static function install(int $cid): void
    {
        if (PHP_SAPI!=='cli') throw new \LogicException('CLI only');
        if (!Tables::hasTable('pd_notes')) Tables::create('pd_notes',function($t) {
            $t->bigIncrements('id');
            foreach(['journal_id','publication_id','submission_id','author_id'] as $k) $t->unsignedBigInteger($k);
            $t->unsignedBigInteger('parent_id')->nullable()->index();
            $t->char('passage',64);
            $t->text('body');
            $t->string('state',16)->default('pending');
            $t->dateTime('posted');
            $t->unsignedBigInteger('decided_by')->nullable();
            $t->dateTime('decided_at')->nullable();
            $t->index(['journal_id','state','publication_id']);
        });
        if (!Tables::hasColumn('pd_notes','fingerprint')) Tables::table('pd_notes',function($t) {
            $t->char('fingerprint',64)->nullable()->index();
            $t->unsignedTinyInteger('links')->default(0);
            $t->index(['journal_id','author_id','posted']);
        });
        if (!Tables::hasTable('pd_control')) Tables::create('pd_control',function($t) {
            $t->unsignedBigInteger('journal_id')->primary();
            $t->boolean('paused')->default(false);
            $t->dateTime('cleaned')->nullable();
        });
        DB::table('pd_control')->insertOrIgnore(['journal_id'=>$cid,'paused'=>true]);
        if (!Tables::hasTable('pd_grants')) Tables::create('pd_grants',function($t) {
            $t->bigIncrements('id');
            foreach(['journal_id','user_id','user_group_id','issue_id','section_id'] as $k) $t->unsignedBigInteger($k)->default(0);
            $t->dateTime('until');
            $t->index(['journal_id','user_id']);
        });
        if (!Tables::hasTable('pd_reports')) Tables::create('pd_reports',function($t) {
            $t->bigIncrements('id');
            foreach(['journal_id','note_id','reporter_id'] as $k) $t->unsignedBigInteger($k);
            $t->string('reason',32);
            $t->dateTime('created');
            $t->dateTime('closed')->nullable();
            $t->unique(['note_id','reporter_id']);
        });
        if (!Tables::hasTable('pd_events')) Tables::create('pd_events',function($t) {
            $t->bigIncrements('id');
            foreach(['journal_id','note_id','actor_id','submission_id','issue_id','section_id'] as $k) $t->unsignedBigInteger($k)->default(0);
            $t->string('action',32);
            $t->string('detail',72)->default('');
            $t->dateTime('created');
            $t->index(['journal_id','created']);
            $t->index(['actor_id','action','created']);
        });
        if (!Tables::hasTable('pd_members')) Tables::create('pd_members',function($t) {
            $t->unsignedBigInteger('journal_id');
            $t->unsignedBigInteger('user_id');
            $t->dateTime('suspended_until')->nullable();
            $t->text('authenticator')->nullable();
            $t->unsignedBigInteger('last_step')->default(0);
            $t->unsignedInteger('failures')->default(0);
            $t->unsignedBigInteger('locked_until')->default(0);
            $t->primary(['journal_id','user_id']);
        });
    }
}
