# Rebroker security

**English** · [Polski](SECURITY.pl.md)

## Reporting a vulnerability

Use a [private GitHub report](https://github.com/Afisz-Media/rebroker-wp/security/advisories/new) or the [Rebroker contact form](https://rebroker.pl/kontakt/). Keep the issue out of public discussions and pull requests until resolved.

Include the plugin, WordPress and PHP versions, expected behavior, observed impact and steps to reproduce with fictional data. Remove credentials, tokens, private URLs and personal information. Do not send full logs, CRM exports or site backups.

## Updates

We investigate reports against the latest stable version and distribute fixes in new releases. Starting with 2.2.0 we are preparing releases for WordPress.org. Until the plugin is listed, use a verified [test build](README.md#installation). The old GitHub release 2.1.0 requires a manual [folder migration](docs/en/README.md#migration).

## Configuration

- Use HTTPS and a dedicated WordPress user with the Rebroker Integrator role and a separate application password. Revoke that password when disconnecting the integration.
- Back up files and the database before upgrading. Check which data and images are public and test CRM withdrawal behavior on staging.
- API diagnostics are off by default. If you enable `REBROKER_DEBUG` temporarily, protect logs from public access and disable diagnostics afterwards.
