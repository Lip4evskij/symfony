<?php

namespace App\Tests\Support;

use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Test-env replacement for real HTTP: the response depends on the requested host,
 * so any test (API, messenger, console) can create a site with a predictable outcome.
 *
 *  - up.test     → 200
 *  - broken.test → 503
 *  - down.test   → transport error (as if DNS failed)
 */
final class FakeSiteResponses
{
    public function __invoke(string $method, string $url, array $options = []): MockResponse
    {
        return match (parse_url($url, \PHP_URL_HOST)) {
            'up.test' => new MockResponse('ok', ['http_code' => 200]),
            'broken.test' => new MockResponse('oops', ['http_code' => 503]),
            'down.test' => new MockResponse('', ['error' => 'Could not resolve host: down.test']),
            default => throw new \LogicException(\sprintf('Unexpected HTTP request in tests: %s %s', $method, $url)),
        };
    }
}
