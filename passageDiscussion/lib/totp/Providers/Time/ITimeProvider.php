<?php

declare(strict_types=1);

namespace APP\plugins\generic\passageDiscussion\Vendor\RobThree\Auth\Providers\Time;

interface ITimeProvider
{
    /**
     * @return int the current timestamp according to this provider
     */
    public function getTime();
}
