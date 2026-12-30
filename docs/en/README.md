[English](../en/README.md) · [Polski](../pl/README.md) · [Project](../../README.md)

# Rebroker user guide

[Install the plugin](../../README.md#installation) · [API and privacy](api.md) · [Field reference](fields.md) · [Themes, ACF, Elementor and filters](developers.md)

## First steps

After activation, click **Start setup** or open **Rebroker → Dashboard**. Enable ready-made views on a new site. Skip this step if your theme already includes listing and agent templates. The guide disappears after you publish an agent and a listing. Only automatic CRM imports require an activation code.

If Modern requires the legacy plugin, update the theme before switching to the public Rebroker plugin. Keep only one plugin copy active at a time.

## Publish your first listing

1. Under **Rebroker → Agents**, add a profile, check the contact details and publish it. Only published agents can be selected. If you add an agent from the listing editor, a new tab opens. After publishing, return to the listing and select the agent.
2. In **Rebroker → Listings**, add a property, select the agent and enter the location, price, currency, area and photos. For a development, create a listing for each unit.
3. Preview the page in your theme. Check mobile layouts, image sizes, map precision and the contact link.

The editor follows the WordPress user language. Choose Polish or English under **Users → Profile** if the language is installed. Changing the language leaves stored CRM values unchanged.

As of 2.2.1, Rebroker refreshes permalinks after activation and upgrades from earlier versions. The nine-post page size applies only to the main agent archive. Other archives keep their own settings.

## Listing photos and floor plans

1. Open a listing under **Rebroker → Listings**. Expand **Meta Boxes** below the editor if needed.
2. In **Listing photos**, click **Add photos**. Upload several files at once or select images previously uploaded to this listing. Use **Add floor plans** for plans.
3. Drag images or use the arrows to reorder them. The first photo becomes the featured image if none is set. **Set as featured** moves the selected photo to the start of the gallery.
4. Save or publish the listing. **Remove** takes the image out of the gallery and leaves the file in the Media Library.

Modern uses the same fields. Existing galleries work without migration. If you sync photos from a CRM, the next import can replace manual changes.

![Listing editor with gallery order, featured image and floor plans](../../.wordpress-org/screenshot-3.png)

## Listing and agent views

1. Under **Rebroker → Site views**, preview each of the four views at desktop and phone widths. The preview uses published content or sample data if empty. Theme styling and interactive features are omitted.
2. Check that you can publish agent phone numbers and emails. Select individual views or all four and click **Save view settings**. Your theme handles the remaining views. Both archives and detail views keep their existing addresses. No extra pages are created. You can add the **View listings** and **View agents** links to your menu.
3. Click **Use theme views** to switch back. WordPress keeps your content and custom HTML. Settings are separate for each theme. Rebroker Modern and its child themes keep their own templates.

Since 2.6.1, `{{location}}` shows the locality, neighborhood and street, including on existing listings and agent profile cards. To hide the street, select **Approximate location** on the listing or set the same flag in the CRM. Check the title and description separately for address details.

Optionally open **Advanced: edit HTML**. Use **Preview changes** and **Save HTML**. Saving updates active views immediately. To reset the selected template, choose **Load default HTML** and save. [Editing rules](developers.md)

The footer is optional and off by default. Choose **Select all views** for all four without a footer. To support the plugin, select the option with public links to Rebroker, Afisz Media and Sads.pl. Review the sample, then save. You can untick the footer and save at any time. If you enabled it before version 2.6, it stays on detail pages only until you explicitly include the lists.

![Desktop preview of the listings page with sample properties and filters](../../.wordpress-org/screenshot-4.png)

## CRM exports

Manual publishing is free. To connect a CRM, click **Send inquiry** below the activation code field to open the form.

Open **Rebroker → Dashboard → Try for free**. Choose your CRM and active listing count, review the contact details and confirm before sending. Select **Other CRM** to enter a program name or **I am not sure** if needed. The inquiry is free and requires no Rebroker account.

Request a free 14-day trial for a new site. Once Rebroker confirms the start date, send a full CRM export. Up to five sample listings will be published on your site. Further exports update those same listings. When the trial ends, updates stop and the posts stay on your site. After upgrading, choose Check connection and send a fresh full export from the CRM. Keep the existing connection.

**Annual payment is required per website.** The monthly equivalent is for comparison. [Pricing](https://rebroker.pl/cennik/)

| Active listings | Monthly equivalent | Annual payment |
| --- | ---: | ---: |
| Up to 50 | 16.67 PLN net | 200 PLN net |
| 51–100 | 33.33 PLN net | 400 PLN net |
| 101–250 | 50 PLN net | 600 PLN net |
| Over 250 | Custom quote | Custom quote |

After confirmation, WordPress emails the form details, website URL, REST API URL and plugin version to Afisz Media at bok@afiszmedia.pl. Keep passwords and access codes out of the form. If email fails, use the [contact form](https://rebroker.pl/kontakt/). An inquiry does not create an account, grant access or start imports.

Afisz Media will confirm export compatibility and pricing, then help configure and test a listing once you approve. We can bill the site owner or the developer.

| CRM | NOE v2.0 (Nieruchomosci-online.pl) | Domy.pl |
| --- | :---: | :---: |
| EstiCRM, IMO, Agencja5000, MediaRent, LocumNet | ✓ | ✓ |
| ASARI, Galactica Virgo | — | ✓ |

[Check export compatibility](https://rebroker.pl/automatyczne-importy-ofert-do-wordpress/) for the specific CRM plan and configuration. If your program is missing, let us know which format it can export. Availability of fields, photos and withdrawal notices depends on the export.

1. Check your site URL under **Rebroker → Dashboard → Activation code for CRM imports**. Enter the one-time code from Afisz Media within 24 hours of issue. Review the permissions and confirm. The plugin creates a dedicated **Rebroker Integrator** account and an application password. Keep your administrator password private.
2. After verification, Afisz Media supplies the host and credentials for the CRM export. Use those details only in the CRM export settings. Imports require an active plan and an export.
3. Your CRM sends export packages on its schedule. Rebroker servers receive them on dedicated storage, run the unpacking and conversion scripts and send authenticated HTTPS requests to the WordPress REST API. WordPress downloads the photos into its Media Library.
4. Check a sample listing, an updated price, the assigned agent, the gallery and a withdrawal on a test site before enabling the full export.

Pairing requires a single HTTPS site, public IPv4, application passwords, the Authorization header and REST under `/wp-json/`. If interrupted, select **Check connection**. Before changing domains or deactivating the plugin, select **Disconnect Rebroker** and confirm. This revokes only the paired password. The account retains authorship of imported content and your agreement remains in effect. Request a new code to reconnect. Existing manual integrations continue to work.

**Hosting requirements.** The site needs no storage for export archives and runs no long archive-processing jobs. This helps on hosting plans with short script timeouts. The site still processes API requests and generates thumbnails. Allow authenticated HTTPS requests and image downloads, and provide memory, temporary space and disk space for the database, images and thumbnails. Normal hosting limits and access controls still apply.

The CRM export schedule determines when changes can arrive. The plugin does not poll the CRM or schedule these imports with WP-Cron. Afisz Media helps resolve synchronization issues and updates the integration when supported export specifications change. Stopping the service stops automatic updates. Existing posts and photos stay on the site for manual editing.

## How do I resume imports after deleting the integration account?

Open **Rebroker → Dashboard**, choose **Disconnect Rebroker** and confirm. [Request a new activation code](https://rebroker.pl/kontakt/) and reconnect. WordPress will create a new integration account. Check existing listings and agent assignments before resuming imports. Reconnecting does not restore deleted content.

If only the role changed, restore the **Rebroker Integrator** role without extra permissions and select **Check connection**. If the application password was revoked, disconnect and pair again with a new code. Keep the existing account.

## Deletion

![Settings for listings and agents](../../.wordpress-org/screenshot-2.png)

Under **Rebroker → Settings**, administrators can choose separately whether listings and agents skip the Trash. By default, listings are permanently deleted after confirmation and agents go to the Trash. Turn off permanent deletion for listings to allow recovery if WordPress Trash is enabled. Single REST API deletions are permanent. A full import moves only the importing account’s marked listings to the Trash. Review [photo removal and reimport behavior](api.md) before withdrawing a property.

## Migration

1. Check PHP under **Tools → Site Health → Info → Server**. Review [WordPress and PHP compatibility](https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/) and verify the theme and other plugins before upgrading PHP.
2. Back up files and the database. Test on a staging subdomain with a separate database, restricted access and separate application password. Keep the existing live export untouched. Confirm the CRM supports an additional destination before running two exports. Allow the integration to reach the staging API.
3. When moving from `rebroker_plugin` to `rebroker`, pause the relevant imports and deactivate the old copy before activating the new ZIP. Never run both copies together. Check the [API permissions and metadata rules](api.md), images, permalinks, deletion settings and custom roles. Update a test listing twice. Look for duplicate images from earlier versions.
4. For a domain move, migrate the database and uploads, update site URLs using a WordPress-aware tool and switch the integration to the production API address and credentials. Check the first live sync before removing the old plugin copy. Revoke the staging application password.
5. After directory publication, use the WordPress Plugins screen to manage updates. Check the auto-update preference again after a folder change.
