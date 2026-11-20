<?php

namespace App\Tests\Api;

use ApiPlatform\Test\ApiTestCase;
use App\Entity\CheckResult;
use App\Entity\Site;
use App\Tests\Support\ResetDatabase;

final class SiteApiTest extends ApiTestCase
{
    use ResetDatabase;

    protected static ?bool $alwaysBootKernel = false;

    public function testCreateSite(): void
    {
        $response = static::createClient()->request('POST', '/api/sites', [
            'json' => ['url' => 'https://example.com', 'name' => 'Example'],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains([
            'url' => 'https://example.com',
            'name' => 'Example',
            'isActive' => true,
        ]);
        $data = $response->toArray();
        self::assertArrayHasKey('isUp', $data);
        self::assertNull($data['isUp']);
        self::assertArrayHasKey('lastCheckedAt', $data);
        self::assertNull($data['lastCheckedAt']);
        self::assertMatchesRegularExpression('~^/api/sites/\d+$~', $data['@id']);
    }

    public function testCreateSiteRejectsInvalidUrl(): void
    {
        static::createClient()->request('POST', '/api/sites', [
            'json' => ['url' => 'ftp://example.com', 'name' => ''],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains(['violations' => [
            ['propertyPath' => 'url'],
            ['propertyPath' => 'name'],
        ]]);
    }

    public function testCreateSiteRejectsDuplicateUrl(): void
    {
        $client = static::createClient();
        $this->createSite('https://example.com');

        $client->request('POST', '/api/sites', [
            'json' => ['url' => 'https://example.com', 'name' => 'Again'],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains(['violations' => [['propertyPath' => 'url', 'message' => 'This URL is already monitored.']]]);
    }

    public function testListSites(): void
    {
        $client = static::createClient();
        $this->createSite('https://a.example');
        $this->createSite('https://b.example');

        $client->request('GET', '/api/sites');

        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            'totalItems' => 2,
            'member' => [['url' => 'https://a.example'], ['url' => 'https://b.example']],
        ]);
    }

    public function testPauseSite(): void
    {
        $client = static::createClient();
        $site = $this->createSite('https://example.com');

        $client->request('PATCH', '/api/sites/'.$site->getId(), [
            'json' => ['isActive' => false],
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
        ]);

        self::assertResponseIsSuccessful();
        self::assertJsonContains(['isActive' => false, 'url' => 'https://example.com']);
    }

    public function testDeleteSiteAlsoDeletesItsChecks(): void
    {
        $client = static::createClient();
        $site = $this->createSite('https://example.com');
        $this->createCheck($site, '-1 minute', true);

        $client->request('DELETE', '/api/sites/'.$site->getId());

        self::assertResponseStatusCodeSame(204);
        self::assertSame(0, self::em()->getRepository(Site::class)->count([]));
        self::assertSame(0, self::em()->getRepository(CheckResult::class)->count([]));
    }

    public function testListChecksOfSiteNewestFirst(): void
    {
        $client = static::createClient();
        $site = $this->createSite('https://example.com');
        $other = $this->createSite('https://other.example');
        $this->createCheck($site, '-2 hours', true);
        $this->createCheck($site, '-1 minute', false, 503);
        $this->createCheck($other, '-1 minute', true);

        $data = $client->request('GET', '/api/sites/'.$site->getId().'/checks')->toArray();

        self::assertResponseIsSuccessful();
        self::assertSame(2, $data['totalItems']);
        self::assertFalse($data['member'][0]['isUp']);
        self::assertSame(503, $data['member'][0]['statusCode']);
        self::assertTrue($data['member'][1]['isUp']);
        self::assertSame(
            ['@id', '@type', 'id', 'checkedAt', 'isUp', 'responseTimeMs', 'statusCode', 'error'],
            array_keys($data['member'][0]),
        );
        self::assertNull($data['member'][0]['error']);
    }

    public function testFilterChecksByDate(): void
    {
        $client = static::createClient();
        $site = $this->createSite('https://example.com');
        $this->createCheck($site, '-2 days', true);
        $this->createCheck($site, '-1 hour', false, 500);

        $since = (new \DateTimeImmutable('-1 day'))->format(\DATE_ATOM);
        $data = $client->request('GET', '/api/sites/'.$site->getId().'/checks', [
            'query' => ['checkedAt' => ['after' => $since]],
        ])->toArray();

        self::assertResponseIsSuccessful();
        self::assertSame(1, $data['totalItems']);
        self::assertSame(500, $data['member'][0]['statusCode']);
    }

    private function createSite(string $url): Site
    {
        $site = new Site($url, 'Site '.$url);
        self::em()->persist($site);
        self::em()->flush();

        return $site;
    }

    private function createCheck(Site $site, string $ago, bool $isUp, ?int $statusCode = 200): void
    {
        self::em()->persist(new CheckResult($site, new \DateTimeImmutable($ago), $isUp, 120, $statusCode));
        self::em()->flush();
    }
}
