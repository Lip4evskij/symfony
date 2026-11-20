<?php

namespace App\Message;

final readonly class CheckSite
{
    public function __construct(
        public int $siteId,
    ) {
    }
}
