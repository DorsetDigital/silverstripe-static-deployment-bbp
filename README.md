# Silverstripe Static Deployment BBP

HTTP provider for the static build service. Configure the provider and target using the deployment manager's existing configuration mechanism. Supply BBP_BUILD_API_URL, BBP_BUILD_API_TOKEN and BBP_BUILD_API_TIMEOUT (seconds) through the deployment environment. No defaults or live settings are supplied. Use a protected network and TLS where traffic crosses a trust boundary.

Run vendor/bin/sake tasks:process-deployments to dispatch and refresh statuses. Cancellation is unsupported. Ambiguous submissions are not automatically retried. Verify remote state before retrying. Existing simulated IDs are not compatible with the HTTP provider.

Development integration; not yet validated against a live service.

## Integration test

After installing Composer dependencies, compile the Go service from its development branch and run:

```sh
bash tests/integration.sh /path/to/compiled/static-build-service
```

The harness requires Bash, Python 3, curl and PHP. It generates temporary credentials and configuration, uses a loopback listener, and removes its temporary state on exit. No production commands or destinations are used. The Go repository is private, so automatic cross-repository checkout in public CI is not enabled.
