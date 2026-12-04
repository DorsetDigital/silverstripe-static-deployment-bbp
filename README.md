# Silverstripe Static Deployment BBP

Development scaffold for the BBP build API provider. No real builds are submitted yet.

Install:

```sh
composer require dorsetdigital/silverstripe-static-deployment-bbp:dev-feature/initial-module
```

In project development configuration:

```yaml
---
Name: bbp-deployment-simulation
Only:
  environment: dev
---
DorsetDigital\StaticDeployment\Service\DeploymentManager:
  provider: 'DorsetDigital\StaticDeploymentBBP\BBPProvider'
  target: 'arogya'
  consolidation_window: 0
DorsetDigital\StaticDeploymentBBP\BBPProvider:
  simulation: true
  simulation_outcome: 'Succeeded'
  queue_seconds: 30
  running_seconds: 60
```

Run `vendor/bin/sake tasks:process-deployments` to dispatch and refresh statuses.
Set simulation_outcome to Failed to simulate failure for new submissions.
Cancellation is recorded by the deployment manager; the simulator itself does not
persist remote state or implement remote idempotency.
