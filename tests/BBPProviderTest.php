<?php
declare(strict_types=1);

use DorsetDigital\StaticDeploymentBBP\BBPProvider;
use DorsetDigital\StaticDeployment\Provider\BuildRequest;
use DorsetDigital\StaticDeployment\Provider\BuildStatus;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use SilverStripe\Core\Environment;

final class BBPProviderTest extends TestCase
{
    protected function setUp(): void
    {
        Environment::setEnv('BBP_BUILD_API_URL', 'https://example.invalid');
        Environment::setEnv('BBP_BUILD_API_TOKEN', str_repeat('a', 32));
        Environment::setEnv('BBP_BUILD_API_TIMEOUT', '2');
    }

    public function testSubmission(): void
    {
        $id = str_repeat('b', 32);
        $history = [];
        $stack = HandlerStack::create(new MockHandler([
            new Response(202, [], json_encode(['externalId' => $id, 'status' => 'Queued'])),
            new Response(200, [], json_encode(['externalId' => $id, 'status' => 'Succeeded'])),
        ]));
        $stack->push(Middleware::history($history));
        $provider = new BBPProvider(new Client(['handler' => $stack]));
        $key = str_repeat('c', 64);
        $result = $provider->queueBuild(new BuildRequest($key, 'example'));
        self::assertSame(BuildStatus::Queued, $result->status);
        self::assertSame($id, $result->externalId);
        self::assertSame(['target' => 'example', 'idempotencyKey' => $key], json_decode((string) $history[0]['request']->getBody(), true));
        self::assertSame('Bearer ' . str_repeat('a', 32), $history[0]['request']->getHeaderLine('Authorization'));
        self::assertSame(BuildStatus::Succeeded, $provider->getStatus($id)->status);
        self::assertSame(BuildStatus::Unsupported, $provider->cancelBuild($id)->status);
        self::assertCount(2, $history);
    }

    public function testAmbiguousResponse(): void
    {
        $provider = new BBPProvider(new Client(['handler' => HandlerStack::create(new MockHandler([new Response(503)]))]));
        self::assertSame(BuildStatus::Unknown, $provider->queueBuild(new BuildRequest(str_repeat('c', 64), 'example'))->status);
    }
}
