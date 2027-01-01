# Contributing

Start from the default branch. Include a regression test for each behavior
change and update examples if the API changes. Keep PHP 7.4 syntax compatible.
Use synthetic fixtures. Do not include partner keys, personal data or production
payloads in issues, tests or logs.

Run `composer validate --strict`, `composer install`, `composer test` and `composer test:integrations`. To refresh the route snapshot, install PyYAML
and run `python3 tools/routes.py /path/to/specifications` with a directory
containing `openapi.yaml` and `commerce-pilot.openapi.json`. The anonymous playground uses a separate MCP client. Review the diff
and rerun the tests.
