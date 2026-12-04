<?php

declare(strict_types=1);

namespace DorsetDigital\StaticDeploymentBBP;

use DorsetDigital\StaticDeployment\Provider\BuildCapabilities;
use DorsetDigital\StaticDeployment\Provider\BuildProviderInterface;
use DorsetDigital\StaticDeployment\Provider\BuildRequest;
use DorsetDigital\StaticDeployment\Provider\BuildResult;
use DorsetDigital\StaticDeployment\Provider\BuildStatus;

final class BBPProvider implements BuildProviderInterface
{
    public function getCapabilities(): BuildCapabilities
    {
        return new BuildCapabilities(true, true);
    }

    public function queueBuild(BuildRequest $request): BuildResult
    {
        $outcome = 'Succeeded';
        $id = sprintf('sim-%d-%s-%s', time(), $outcome, $request->idempotencyKey);
        return new BuildResult(BuildStatus::Queued, $id, 'Simulated build; no website was deployed.');
    }

    public function getStatus(string $externalId): BuildResult
    {
        if (!preg_match('/^sim-(\d+)-(Succeeded|Failed)-[a-f0-9]{64}$/D', $externalId, $matches)) {
            return new BuildResult(BuildStatus::Unsupported, $externalId, 'Simulation unavailable.');
        }
        $elapsed = time() - (int) $matches[1];
        $queued = 30;
        $running = 60;
        $status = match (true) {
            $elapsed < $queued => BuildStatus::Queued,
            $elapsed < $queued + $running => BuildStatus::Running,
            default => BuildStatus::from($matches[2]),
        };
        return new BuildResult($status, $externalId, 'Simulated build; no website was deployed.');
    }

    public function cancelBuild(string $externalId): BuildResult
    {
        $current = $this->getStatus($externalId);
        if (!in_array($current->status, [BuildStatus::Queued, BuildStatus::Running], true)) {
            return $current;
        }
        return new BuildResult(BuildStatus::Cancelled, $externalId, 'Simulated cancellation.');
    }
}
