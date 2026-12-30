<?php

declare(strict_types=1);

namespace APP\plugins\generic\passageDiscussion\Vendor\RobThree\Auth\Providers\Rng;

interface IRNGProvider
{
    public function getRandomBytes(int $bytecount): string;
}
