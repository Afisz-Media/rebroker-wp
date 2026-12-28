[English](../en/README.md) · [Polski](../pl/README.md) · [Project](../../README.md)

# Rebroker user guide

[Install the plugin](../../README.md#installation) · [API and privacy](api.md) · [Field reference](fields.md) · [Themes, ACF, Elementor and filters](developers.md)

## Publish your first listing

1. Under **Rebroker → Agents**, add a profile. Check which contact details should be public.
2. In **Rebroker → Listings**, add a property, select the agent and enter the location, price, currency, area and photos. For a development, create a listing for each unit.
3. Preview the page in your theme. Check mobile layouts, image sizes, map precision and the contact link. Rebroker provides the data. Your theme controls the property cards, filters and detail pages.

The editor follows the WordPress user language. Choose Polish or English under **Users → Profile** if the language is installed. Changing the language leaves stored CRM values unchanged.

## Known limitations in 2.2.0

- If listing or agent pages return a 404 after activation, open **Settings → Permalinks** and save without changing the format. Include the trailing slash if your permalink format uses one.
- The plugin can limit other archives, including categories, tags and authors, to nine posts per page.
- Validate email addresses and numeric prices before sending them through the REST API. The plugin may accept invalid values.

## CRM exports

Manual publishing and the [REST API](api.md) are free. Use your own integration or order automatic imports from Afisz Media. The service is billed annually by active listing count, either to the client commissioning the site or to the developer building it. [Pricing](https://rebroker.pl/cennik/) · [Request setup](https://rebroker.pl/kontakt/)

| CRM | NOE v2.0 (Nieruchomosci-online.pl) | Domy.pl |
| --- | :---: | :---: |
| EstiCRM, IMO, Agencja5000, MediaRent, LocumNet | ✓ | ✓ |
| ASARI, Galactica Virgo | — | ✓ |

[Check export compatibility](https://rebroker.pl/automatyczne-importy-ofert-do-wordpress/) for the specific CRM plan and configuration. If your program is missing, let us know which format it can export. Availability of fields, photos and withdrawal notices depends on the export.

1. Afisz Media supplies a destination host and credentials for the CRM export. Use those details only in the CRM export settings.
2. Create a dedicated WordPress user with the **Rebroker Integrator** role and an application password. Use the REST API address from **Rebroker → Dashboard**. Share credentials only through a secure channel.
3. Your CRM sends export packages on its schedule. Rebroker servers receive them on dedicated storage, run the unpacking and conversion scripts and send authenticated HTTPS requests to the WordPress REST API. WordPress downloads the photos into its Media Library.
4. Check a sample listing, an updated price, the assigned agent, the gallery and a withdrawal on a test site before enabling the full export.

**Hosting requirements.** The site needs no storage for export archives and runs no long archive-processing jobs. This helps on hosting plans with short script timeouts. The site still processes API requests and generates thumbnails. Allow authenticated HTTPS requests and image downloads, and provide memory, temporary space and disk space for the database, images and thumbnails. Normal hosting limits and access controls still apply.

The CRM export schedule determines when changes can arrive. The plugin does not poll the CRM or schedule these imports with WP-Cron. Afisz Media helps resolve synchronization issues and updates the integration when supported export specifications change. Stopping the service stops automatic updates. Existing posts and photos stay on the site for manual editing.

## Deletion

![Settings for listings and agents](../../.wordpress-org/screenshot-2.png)

Under **Rebroker → Settings**, administrators can choose separately whether listings and agents skip the Trash. By default, listings are permanently deleted after confirmation and agents go to the Trash. Turn off permanent deletion for listings to allow recovery if WordPress Trash is enabled. REST API deletion is always permanent. Review [photo removal and reimport behavior](api.md) before withdrawing a property.

## Migration

1. Check PHP under **Tools → Site Health → Info → Server**. Review [WordPress and PHP compatibility](https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/) and verify the theme and other plugins before upgrading PHP.
2. Back up files and the database. Test on a staging subdomain with a separate database, restricted access and separate application password. Keep the existing live export untouched. Confirm the CRM supports an additional destination before running two exports. Allow the integration to reach the staging API.
3. When moving from `rebroker_plugin` to `rebroker`, pause the relevant imports and deactivate the old copy before activating the new ZIP. Never run both copies together. Check the [API permissions and metadata rules](api.md), images, permalinks, deletion settings and custom roles. Update a test listing twice. Look for duplicate images from earlier versions.
4. For a domain move, migrate the database and uploads, update site URLs using a WordPress-aware tool and switch the integration to the production API address and credentials. Check the first live sync before removing the old plugin copy. Revoke the staging application password.
5. After directory publication, use the WordPress Plugins screen to manage updates. Check the auto-update preference again after a folder change.
