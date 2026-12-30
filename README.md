# Rebroker for WordPress

**English** · [Polski](README.pl.md) · [Rebroker.pl](https://rebroker.pl/) · [Contact](https://rebroker.pl/kontakt/)

Publish real estate listings, photos and agent profiles on your own WordPress site. Rebroker is built for **real estate agencies, independent agents and property developers in Poland**. Present individual units in a development or build a searchable catalog with your own theme.

**Rebroker works on its own.** You can manage listings, agents and photos in WordPress without a Rebroker account, a CRM or additional plugins.

In **Rebroker → Site views**, select a filterable listing archive, listing details, an agent directory or agent profiles and click **Save view settings**. You can enable all four together. The public footer is optional and off by default. Rebroker Modern keeps its own layouts.

[![Download plugin (ZIP)](.github/download.svg)](https://github.com/Afisz-Media/rebroker-wp/releases/latest/download/rebroker.zip)

| Included in the free plugin | Optional paid CRM import with Rebroker API |
| --- | --- |
| Add properties and agents in WordPress, assign agents and manage photos. | Update listings, agents and photos from your CRM on its export schedule. |
| Display properties and agent profiles with your preferred WordPress theme. | Rebroker receives and processes export archives off site. Afisz Media supports the integration and adapts it to changes in supported formats. |

[Getting started](docs/en/README.md) · [REST API](docs/en/api.md) · [Field reference](docs/en/fields.md) · [Templates and filters](docs/en/developers.md) · [Pricing](https://rebroker.pl/cennik/)

## Installation

Rebroker requires WordPress 6.0+ and PHP 8.0+. We recommend a supported PHP release (8.3 or later) and a current WordPress release [compatible with your PHP version](https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/).

1. [Download rebroker.zip](https://github.com/Afisz-Media/rebroker-wp/releases/latest/download/rebroker.zip). This package includes all required libraries. **Code → Download ZIP** contains only the source code.
2. In WordPress, go to **Plugins → Add New → Upload Plugin**. Select the ZIP, install the plugin and activate it.
3. In **Rebroker → Agents**, add a profile. Open **Rebroker → Listings**, create a listing and assign the agent. To request automatic imports, open **Rebroker → Dashboard → Try for free**.
4. When you receive a Rebroker code, open **Rebroker → Dashboard → Activation code for CRM imports**. The code is valid for 24 hours.

![Dashboard with view setup, CRM activation code and steps for adding listings](.wordpress-org/screenshot-1.png)

[Add photos and floor plans](docs/en/README.md#listing-photos-and-floor-plans) · [Preview the listings page](docs/en/README.md#listing-and-agent-views)

## Automatic CRM imports with Rebroker API

The managed service supports EstiCRM, IMO, Agencja5000, MediaRent, LocumNet, ASARI, Galactica Virgo and many more systems with a [compatible export](docs/en/README.md#crm-exports). For up to 50 active listings, the monthly equivalent is 16.67 PLN net. The required annual payment is 200 PLN net. [Other tiers and setup without registration](docs/en/README.md#crm-exports). WordPress needs storage for the published data, images and thumbnails. The export archives and conversion scripts stay on Rebroker servers. [Request CRM setup](https://rebroker.pl/kontakt/)

## Project

[Directory description and changelog](readme.txt) · [Contributing and releases](CONTRIBUTING.md) · [Security reports](SECURITY.md) · [Contact Afisz Media](https://rebroker.pl/kontakt/)

Code and graphics are licensed under [GPL-2.0-or-later](LICENSE). The ZIP ships [Extended CPTs](https://github.com/johnbillion/extended-cpts) and [Args](https://github.com/johnbillion/args) with their licenses.
