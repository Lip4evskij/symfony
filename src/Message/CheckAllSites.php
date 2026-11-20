<?php

namespace App\Message;

/**
 * Emitted by the scheduler every minute; fans out into one CheckSite per active site.
 */
final readonly class CheckAllSites
{
}
