<?php
namespace APP\plugins\generic\passageDiscussion;
use Illuminate\Support\Facades\DB;
use APP\plugins\generic\passageDiscussion\Vendor\RobThree\Auth\TwoFactorAuth;
use APP\plugins\generic\passageDiscussion\Vendor\RobThree\Auth\Providers\Qr\IQRCodeProvider;

final class SecondFactor
{
    public static function engine(): TwoFactorAuth {
        if (!class_exists(TwoFactorAuth::class)) {
            foreach (['Algorithm','Providers/Qr/IQRCodeProvider','Providers/Rng/IRNGProvider','Providers/Rng/CSRNGProvider',
                'Providers/Time/ITimeProvider','Providers/Time/LocalMachineTimeProvider','TwoFactorAuthException','TwoFactorAuth'] as $file)
                require_once __DIR__."/lib/totp/$file.php";
        }
        return new TwoFactorAuth(new class implements IQRCodeProvider {
            public function getQRCodeImage(string $qrText,int $size): string { throw new \LogicException('External QR rendering is disabled.'); }
            public function getMimeType(): string { return 'image/png'; }
        },'passageDiscussion');
    }
    public static function enroll(Access $a): string {
        if (PHP_SAPI!=='cli'||!$a->staff()) throw new \LogicException('Offline provisioning only');
        $seed=self::engine()->createSecret();
        DB::table('pd_members')->insertOrIgnore(['journal_id'=>$a->cid,'user_id'=>$a->uid]);
        if (!$a->member()->whereNull('authenticator')->update(['authenticator'=>encrypt($seed)])) throw new \LogicException('Already enrolled');
        return $seed;
    }
    public static function revoke(Access $a): void {
        if (PHP_SAPI!=='cli') throw new \LogicException('Offline recovery only');
        DB::transaction(function()use($a){
            if (!$a->member()->whereNotNull('authenticator')->update(['authenticator'=>null,'last_step'=>0,'failures'=>0,'locked_until'=>0]))
                throw new \LogicException('No enrolled device');
            $a->log('device revoked');
        });
    }
    public static function verify(Access $a,string $code): bool {
        return DB::transaction(function()use($a,$code){
            $m=$a->member()->lockForUpdate()->first();
            if (!$a->staff()||!$m||!$m->authenticator||$m->locked_until>time()) return false;
            $slice=0;
            $ok=preg_match('/^\d{6}$/D',$code) && self::engine()->verifyCode(decrypt($m->authenticator),$code,1,null,$slice)
                && $slice>(int)$m->last_step;
            $attempts=$m->locked_until>0?1:$m->failures+1;
            $a->member()->update($ok?['last_step'=>$slice,'failures'=>0,'locked_until'=>0]:
                ['failures'=>$attempts,'locked_until'=>$attempts>=5?time()+900:0]);
            $a->log($ok?'verified':($attempts>=5?'locked':'verification failed'));
            return (bool)$ok;
        });
    }
    public static function ready($req,Access $a): bool {
        if (!$a->staff()) return false;
        $s=$req->getSession();
        $record=$s->get('pdVerified');
        return isset($record[4]) && $record[0]===$a->uid && $record[1]===$a->cid && $record[2]>time() && $record[3]===$s->getId()
            && ($device=$a->member()->value('authenticator')) && hash_equals($record[4],hash('sha256',$device));
    }
    public static function confirm($req,Access $a,string $code): bool {
        $device=$a->member()->value('authenticator');
        if (!$device) return false;
        $s=$req->getSession();
        if (!self::verify($a,$code)) return false;
        $s->put('pdVerified',[$a->uid,$a->cid,time()+3600,$s->getId(),hash('sha256',$device)]);
        return true;
    }
}
