<?php
declare(strict_types=1);
require dirname(__DIR__) . '/vendor/autoload.php';

use DorsetDigital\StaticDeploymentBBP\BBPProvider;
use DorsetDigital\StaticDeployment\Provider\BuildRequest;
use DorsetDigital\StaticDeployment\Provider\BuildStatus;

function check(bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$provider = new BBPProvider();
foreach (['success' => BuildStatus::Succeeded, 'failure' => BuildStatus::Failed] as $target => $expected) {
    $request = new BuildRequest(bin2hex(random_bytes(32)), $target);
    $first = $provider->queueBuild($request);
    check($first->externalId !== null, 'Submission failed: ' . $first->message);
    $second = $provider->queueBuild($request);
    check($first->externalId === $second->externalId, 'Duplicate submission created another job');
    $deadline = microtime(true) + 20;
    do {
        $result = $provider->getStatus($first->externalId);
        if ($result->status === $expected) {
            break;
        }
        check(in_array($result->status, [BuildStatus::Queued, BuildStatus::Running], true), 'Unexpected status: ' . $result->status->value);
        usleep(100000);
    } while (microtime(true) < $deadline);
    check($result->status === $expected, 'Build did not reach expected status');
    echo $target . ": " . $result->status->value . PHP_EOL;
}
