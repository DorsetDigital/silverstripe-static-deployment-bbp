# Silverstripe Static Deployment BBP

Development scaffold for the BBP build API provider. Returns placeholder build responses; no real builds are submitted yet. Not ready for production use.

## Configuration

```yaml
DorsetDigital\StaticDeployment\Service\DeploymentManager:
  provider: 'DorsetDigital\StaticDeploymentBBP\BBPProvider'
  target: 'arogya'
```

Run `vendor/bin/sake tasks:process-deployments` to dispatch requests and refresh statuses. The placeholder progresses from queued to running to succeeded, and supports cancellation through the deployment manager. Replace placeholder methods with BBP API calls when the API is ready.
