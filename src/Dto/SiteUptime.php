<?php

namespace App\Dto;

final readonly class SiteUptime
{
    public function __construct(
        public int $siteId,
        public string $name,
        public string $url,
        public int $checks,
        public int $upChecks,
        public ?int $avgResponseMs,
    ) {
    }

    public function failedChecks(): int
    {
        return $this->checks - $this->upChecks;
    }

    /** Null when the site had no checks in the period. */
    public function uptimePercent(): ?float
    {
        return 0 === $this->checks ? null : round($this->upChecks * 100 / $this->checks, 2);
    }
}
