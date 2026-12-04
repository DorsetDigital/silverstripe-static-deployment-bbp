<?php

declare(strict_types=1);

namespace DorsetDigital\StaticDeploymentBBP;

use DorsetDigital\StaticDeployment\Provider\BuildCapabilities;
use DorsetDigital\StaticDeployment\Provider\BuildProviderInterface;
use DorsetDigital\StaticDeployment\Provider\BuildRequest;
use DorsetDigital\StaticDeployment\Provider\BuildResult;
use DorsetDigital\StaticDeployment\Provider\BuildStatus;
use SilverStripe\Control\Director;
use SilverStripe\Core\Config\Configurable;

final class BBPProvider implements BuildProviderInterface
{
    use Configurable;

    private static bool $simulation = false;
    private static string $simulation_outcome = 'Succeeded';
    private static int $queue_seconds = 30;
    private static int $running_seconds = 60;

    private function simulationEnabled(): bool
    {
        return Director::isDev() && (bool) self::config()->get('simulation');
    }

    public function getCapabilities(): BuildCapabilities
    {
        return new BuildCapabilities($this->simulationEnabled(), $this->simulationEnabled());
    }

    public function queueBuild(BuildRequest $request): BuildResult
    {
        if (!$this->simulationEnabled()) {
            return new BuildResult(BuildStatus::Failed, null, 'BBP API is not implemented.');
        }
        $outcome = self::config()->get('simulation_outcome') === 'Failed' ? 'Failed' : 'Succeeded';
        $id = sprintf('sim-%d-%s-%s', time(), $outcome, $request->idempotencyKey);
        return new BuildResult(BuildStatus::Queued, $id, 'Simulated build; no website was deployed.');
    }

    public function getStatus(string $externalId): BuildResult
    {
        if (!$this->simulationEnabled() || !preg_match('/^sim-(\d+)-(Succeeded|Failed)-[a-f0-9]{64}$/D', $externalId, $matches)) {
            return new BuildResult(BuildStatus::Unsupported, $externalId, 'Simulation unavailable.');
        }
        $elapsed = time() - (int) $matches[1];
        $queued = max(0, (int) self::config()->get('queue_seconds'));
        $running = max(0, (int) self::config()->get('running_seconds'));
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
