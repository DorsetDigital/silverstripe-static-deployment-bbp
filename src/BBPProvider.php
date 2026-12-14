<?php

declare(strict_types=1);

namespace DorsetDigital\StaticDeploymentBBP;

use DorsetDigital\StaticDeployment\Provider\BuildCapabilities;
use DorsetDigital\StaticDeployment\Provider\BuildProviderInterface;
use DorsetDigital\StaticDeployment\Provider\BuildRequest;
use DorsetDigital\StaticDeployment\Provider\BuildResult;
use DorsetDigital\StaticDeployment\Provider\BuildStatus;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use SilverStripe\Core\Environment;

final class BBPProvider implements BuildProviderInterface
{
    public function __construct(private ?ClientInterface $client = null)
    {
    }

    public function getCapabilities(): BuildCapabilities
    {
        return new BuildCapabilities(true, false);
    }

    public function queueBuild(BuildRequest $request): BuildResult
    {
        return $this->request('POST', '/builds', null, [
            'target' => $request->target,
            'idempotencyKey' => $request->idempotencyKey,
        ]);
    }

    public function getStatus(string $externalId): BuildResult
    {
        return $this->request('GET', '/builds/' . rawurlencode($externalId), $externalId);
    }

    public function cancelBuild(string $externalId): BuildResult
    {
        return new BuildResult(BuildStatus::Unsupported, $externalId, 'Cancellation is not supported.');
    }

    private function request(string $method, string $path, ?string $id, ?array $body = null): BuildResult
    {
        $endpoint = (string) Environment::getEnv('BBP_BUILD_API_URL');
        $token = (string) Environment::getEnv('BBP_BUILD_API_TOKEN');
        $timeout = filter_var(Environment::getEnv('BBP_BUILD_API_TIMEOUT'), FILTER_VALIDATE_FLOAT);
        $parts = parse_url($endpoint);
        if (!$parts || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])
            || strlen($token) < 32 || preg_match('/[\r\n]/', $token)
            || $timeout === false || $timeout <= 0) {
            return new BuildResult(BuildStatus::Unknown, $id, 'Build API configuration is invalid.');
        }

        try {
            $options = [
                'headers' => ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json'],
                'timeout' => $timeout,
                'connect_timeout' => $timeout,
                'allow_redirects' => false,
                'http_errors' => false,
            ];
            if ($body !== null) {
                $options['json'] = $body;
            }
            $response = ($this->client ?? new Client())->request($method, rtrim($endpoint, '/') . $path, $options);
            if (!in_array($response->getStatusCode(), [200, 202], true)) {
                return new BuildResult(BuildStatus::Unknown, $id, 'Build API returned HTTP ' . $response->getStatusCode());
            }
            $data = json_decode((string) $response->getBody(), true, 32, JSON_THROW_ON_ERROR);
            $remoteId = $data['externalId'] ?? null;
            $status = is_string($data['status'] ?? null) ? BuildStatus::tryFrom($data['status']) : null;
            if (!is_string($remoteId) || !preg_match('/^[a-f0-9]{32}$/D', $remoteId)
                || ($id !== null && $remoteId !== $id)
                || !in_array($status, [BuildStatus::Queued, BuildStatus::Running, BuildStatus::Succeeded, BuildStatus::Failed, BuildStatus::Unknown], true)) {
                return new BuildResult(BuildStatus::Unknown, $id, 'Invalid build API response.');
            }
            return new BuildResult($status, $remoteId, 'Build service: ' . $status->value);
        } catch (\Exception) {
            // Never expose request headers, credentials or transport exception details.
            return new BuildResult(BuildStatus::Unknown, $id, 'Build API request failed; verify before retrying.');
        }
    }
}
