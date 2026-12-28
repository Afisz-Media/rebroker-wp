# Rebroker for WordPress

**English** · [Polski](README.pl.md)

Publish real estate listings, photos and agent profiles on your own WordPress site. Rebroker is built for **real estate agencies, independent agents and property developers in Poland**. Present individual units in a development or build a searchable catalog with your own theme.

| Included in the free plugin | Optional managed CRM import |
| --- | --- |
| Add properties and agents in WordPress, assign agents and manage photos. | Update listings, agents and photos from your CRM on its export schedule. |
| Use your own design or connect a system through the REST API. No Rebroker account required. | Rebroker receives and processes export archives off site. Afisz Media supports the integration and adapts it to changes in supported formats. |

[Getting started](docs/en/README.md) · [REST API](docs/en/api.md) · [Field reference](docs/en/fields.md) · [Templates and filters](docs/en/developers.md) · [Pricing](https://rebroker.pl/cennik/)

## Installation

Requires WordPress 6.0+ and PHP 8.4+. Use a current WordPress release [compatible with your PHP version](https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/).

Version 2.2.0 is being prepared for WordPress.org. GitHub release 2.1.0 is an older test version. GitHub source archives, including **Code → Download ZIP**, omit the production dependencies.

1. [Build the ZIP](CONTRIBUTING.md#build-the-zip) or download the artifact of a successful [quality check](https://github.com/Afisz-Media/rebroker-wp/actions/workflows/quality.yml) on `main`. Extract the outer artifact to find **rebroker.zip**.
2. On a test site, go to **Plugins → Add New → Upload Plugin**, select `rebroker.zip` and activate it. The ZIP includes the libraries, so the web host does not need Composer.
3. In **Rebroker → Agents**, add a profile. Open **Rebroker → Listings**, create a listing and assign the agent. Administrators can find the REST API address under **Rebroker → Dashboard**.

![Dashboard showing listing and agent totals and the REST API address](.wordpress-org/screenshot-1.png)

**Upgrading from `rebroker_plugin`?** Back up the site, pause imports and deactivate the old copy before activating `rebroker`. Follow the [migration checklist](docs/en/README.md#migration). Admin deletion of listings is permanent by default. REST API deletion is always permanent.

## CRM connections

The managed service supports EstiCRM, IMO, Agencja5000, MediaRent, LocumNet, ASARI and Galactica Virgo with a [compatible export](docs/en/README.md#crm-exports). The annual fee depends on active listing count. WordPress needs storage for the published data, images and thumbnails. The export archives and conversion scripts stay on Rebroker servers.

## Project

[Directory description and changelog](readme.txt) · [Contributing and releases](CONTRIBUTING.md) · [Security reports](SECURITY.md) · [Contact Afisz Media](https://rebroker.pl/kontakt/)

Code and graphics are licensed under [GPL-2.0-or-later](LICENSE). The ZIP ships [Extended CPTs](https://github.com/johnbillion/extended-cpts) and [Args](https://github.com/johnbillion/args) with their licenses.
