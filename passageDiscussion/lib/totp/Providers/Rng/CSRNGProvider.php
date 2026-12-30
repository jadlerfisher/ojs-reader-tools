<?php

declare(strict_types=1);

namespace APP\plugins\generic\passageDiscussion\Vendor\RobThree\Auth\Providers\Rng;

class CSRNGProvider implements IRNGProvider
{
    /**
     * {@inheritdoc}
     */
    public function getRandomBytes(int $bytecount): string
    {
        return random_bytes($bytecount);    // PHP7+
    }
}
