# Contributing to Rebroker

**English** · [Polski](CONTRIBUTING.pl.md)

Discuss major changes in an [issue](https://github.com/Afisz-Media/rebroker-wp/issues). Report [security issues privately](SECURITY.md). Use fictional examples. By contributing, you agree to publish your contribution under GPL-2.0-or-later.

## Development

Use PHP 8.4+, Composer 2 and a separate WordPress installation with only one active copy of Rebroker. Switching branches inside `wp-content/plugins` changes the running site immediately. For production dependencies only, run `composer install --no-dev --no-plugins --no-scripts`.

Fork the repository if you need write access. In this example `origin` is your writable copy. Keep it current with upstream. Check `git status` and finish or save any existing work on its branch first.

```bash
git switch main
git pull --ff-only origin main
git switch -c fix/listing-filter
composer install --no-scripts
```

Keep each branch focused on one change. Add a regression test, update API documentation as needed and run the checks below. Review the diff before committing. Write commit titles and descriptions in English. For example, a change to the listing filter might use the following commands.

```bash
git add -- includes/PostTypes/OfferPostType.php
git diff --cached
git commit -m "Rebroker 2.2.2 – fix listing filters"
git push -u origin fix/listing-filter
```

Open a pull request against `Afisz-Media/rebroker-wp:main`. Explain the change and how to verify it. Review **Files changed** and **Checks**. Push revisions to the same branch. Never commit customer information, site files, databases, editor settings or secrets.

After checks pass, squash and merge with a descriptive title. Switch back to `main` and pull the merged changes with `git pull --ff-only origin main`. A merge runs quality checks. Several changes can ship together when a maintainer [pushes a release tag](#release).

## Quality checks

Install the tools pinned in `composer.lock` with `composer install --no-scripts`. This also registers WordPress coding standards.

| Command | Scope |
| --- | --- |
| `composer validate --strict --no-plugins` | Manifest and lock file |
| `composer audit --locked --no-plugins` | Known dependency advisories, including development tools |
| `composer lint` | Required input, output and SQL checks |
| `composer lint:style` | Informational WordPress style report for plugin and tests |

For details, run `vendor/bin/phpcs --standard=WordPress -s includes/Plugin.php`. Review each finding and explain any narrow, line-specific exception. Add new code directories to `phpcs.xml.dist` and `lint:style`.

GitHub Actions uses Gitleaks 8.30.1 to check the full Git history and the release ZIP. A finding stops the build. Before pushing, run `gitleaks git --redact=100 --max-decode-depth=2 --log-opts="--all --full-history" .` and `gitleaks dir --redact=100 --max-decode-depth=2 --max-archive-depth=1 dist/wordpress-org/rebroker.zip`. Update the pinned Linux archive checksum when changing versions.

The [quality workflow](.github/workflows/quality.yml) runs on pull requests, pushes to `main`, manual runs and before release. It checks PHP syntax, dependencies and coding rules. Tool failures, audit failures, required rule violations and Plugin Check errors block publication. Review warnings in the logs and the successful run's `plugin-check.json` artifact.

Write plugin code compatible with PHP 8.0. The development tools run on PHP 8.4 in CI. CI builds the ZIP twice, compares checksums and tests the same package on every PHP minor version from 8.0 to 8.6 with disposable WordPress and MySQL. The 8.4 job also runs Plugin Check. Until the first directory release, it tests migrations from 2.1.0 and 2.2.0. The required `quality` check depends on all of these jobs.

Check performance with large catalogs. The thumbnail reuse query needs current data before deleting images. The core `the_content` hook keeps its original name. With `REBROKER_DEBUG` enabled, a listener on `rebroker_api_log` receives the message and filtered context. The plugin does not write to the PHP error log automatically.

Tests write and delete data. Use disposable sites only. For PHPUnit point `WP_TESTS_DIR` at a WordPress test library with its own database and run `vendor/bin/phpunit`. Verify ZIP versions and hashes before updating `tests/ci-install.sh`. WP-CLI loads `plugin-check/cli.php` to include runtime checks.

## Translations

Keep English source strings and the `rebroker` domain. Update Polish translations in `languages/rebroker-pl_PL.po`, compile the MO file and update both field references and screenshots when needed. Leave stored values, post type IDs and slugs unchanged. WordPress before 6.8 needs the conditional translation loader for standalone ZIPs. The installation test compares extracted strings, compiled translations and both field guides.

```bash
wp i18n make-pot . /tmp/rebroker.pot --include=includes,assets/js,rebroker.php --domain=rebroker --slug=rebroker --no-location
msgfmt --check --statistics -o languages/rebroker-pl_PL.mo languages/rebroker-pl_PL.po
```

Keep `readme.txt` in English. After acceptance, use the [Polish directory copy](docs/pl/wordpress-org.md) on [translate.wordpress.org](https://translate.wordpress.org/locale/pl/). Committing this Markdown file does not publish the translation.

For the optional builder test, install the production ZIP, free ACF and free Elementor on a disposable site. Enable `oferta` and `agent` in Elementor, then run `wp --path=/path/to/test-site --user=1 eval-file tests/check-page-builders.php`. Never point it at a customer site.

## Build the ZIP

Run `bash build-plugin.sh` with PHP 8.4+, Composer 2, zip and unzip. The script installs production dependencies from `composer.lock` and copies the files in the `files` array to `dist/wordpress-org/rebroker.zip`. Keep `dist` and `vendor` out of Git.

The `.wordpress-org/` directory contains separate SVN assets, including icons, banners and English and Polish screenshots with test data. Check them with `php tests/check-assets.php`. Update the test and the Screenshots section in `readme.txt` if the set changes.

## First submission

1. Review the Plugin Check report and version. Sign in as the owner with 2FA enabled and submit only `rebroker.zip` via the [WordPress.org form](https://wordpress.org/plugins/developers/add/). Check the requested slug `rebroker`.
2. After approval, verify the assigned SVN address. If the slug differs, stop deployment and adjust the ZIP directory, text domain, workflow, documentation and tests. Leave `WP_ORG_PUBLISH` unset.
3. On `main`, select **Actions → Rebroker – GitHub i WordPress.org → Run workflow**. The manual run only previews changes against public SVN without credentials. Check that `trunk/` and `tags/2.2.2/` include the libraries and `assets/` contains only directory images.
4. Enable [release confirmation](https://developer.wordpress.org/plugins/wordpress-org/release-confirmation-emails/) when available. Ensure the owner receives the messages.
5. Generate a [dedicated SVN password](https://profiles.wordpress.org/me/profile/edit/group/3/?screen=svn-password). Add `SVN_USERNAME` (case-sensitive) and `SVN_PASSWORD` (SVN password only) as secrets under **Settings → Environments → wordpress-production** in GitHub. Keep them out of source, chat and logs. The environment allows only `v*` tags.
6. Only after checking the preview, set `WP_ORG_PUBLISH` to `rebroker` under **Settings → Secrets and variables → Actions → Variables**. This enables SVN uploads for future release tags. If a version is already on GitHub, use a new version number for the next release.
7. Once the first ZIP is downloadable on WordPress.org, set `WP_ORG_LIVE` to `true`. This changes Plugin Check to update mode and replaces the 2.1.0 migration fixture with the latest stable directory release. Update both README installation links.

## Release

1. In a pull request, align the header and `REBROKER_VERSION` in `rebroker.php` with the Stable tag and changelog heading in `readme.txt`. Verify requirements and Tested up to. Merge after checks pass.
2. On a clean `main`, run `git pull --ff-only origin main`, check the commit and the quality run. Replace the sample version with the approved version.

   ```bash
   git tag v2.2.2
   git push origin refs/tags/v2.2.2
   ```

3. Watch the [release workflow](.github/workflows/release.yml). Keep `main` unchanged until it finishes. After testing and rechecking the tag against `main`, the workflow publishes the tested `rebroker.zip` as the latest GitHub release. Check the [download link](https://github.com/Afisz-Media/rebroker-wp/releases/latest/download/rebroker.zip).
4. Only when `WP_ORG_PUBLISH=rebroker` is set, the next job sends the contents of the same ZIP and separate artwork to SVN. Check the version and confirm the release through WordPress.org. Test installation, upgrade, API access and imports on staging.
5. After a partial failure, check both channels and rerun only failed jobs. Never overwrite published tags or files. Ship fixes with a new number. Unsetting `WP_ORG_PUBLISH` suspends only SVN deployments.

Pin actions to full commit hashes. Review upstream changes and update both references to the 10up action together. Test jobs do not need SVN secrets.
