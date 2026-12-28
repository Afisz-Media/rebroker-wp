=== Rebroker ===
Contributors: michalmal
Tags: real estate, property, listings, agents, crm
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.4
Stable tag: 2.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manage real estate listings and agent profiles in WordPress. Enter properties manually or import them from a CRM using the REST API.

== Description ==

Rebroker adds two post types for property listings and agents. Add a price, floor area, room count, address and photos, then assign an agent to a listing. The dashboard shows published and draft counts and the REST API address for your site.

The plugin is designed for Polish real estate agencies. The admin interface and field labels are in Polish. Your theme controls the public layout. You can use your own templates and read fields such as `price` and `area` with `get_post_meta()`.

Manual publishing and the REST API work without a subscription or a Rebroker account. Connect your own integration or arrange optional paid synchronization with Rebroker.

[Field definitions, source code and integration guide in Polish](https://github.com/Afisz-Media/rebroker-wp)

== Installation ==

1. Install Rebroker from the plugin directory or upload the complete rebroker.zip file under Plugins > Add New.
2. Activate the plugin. If migrating from an older standalone copy, back up your files and database and deactivate that copy first.
3. Open Rebroker > Agenci to create an agent. Open Rebroker > Oferty to add a listing.
4. Review the deletion settings under Rebroker > Ustawienia before importing or removing listings.

== Frequently Asked Questions ==

= Do I need a specific theme or a CRM? =

No. Use the WordPress editor to manage listings and agents. Your theme determines how each post type and its metadata appear on the front end.

= How do I connect a CRM? =

Use HTTPS and a dedicated WordPress user with the Integrator Rebroker role and an application password. Get the REST API address under Rebroker > Kokpit. The endpoints under `rebroker/v1` accept agents, listings and images through `/add-agent`, `/add-offer` and `/media-from-url`.

Only grant this role to a trusted integration. It can publish, edit and delete other users' listings and agent profiles. Check the first import on a staging site. Rebroker does not poll the CRM.

= What happens when I delete a listing? =

By default, the admin panel permanently deletes listings after confirmation and moves agents to the Trash. You can change both settings. REST API deletion is always permanent. Permanent deletion can remove associated photos imported by Rebroker. Manually uploaded files are retained. Deactivation leaves your data in WordPress.

= How do I switch from a standalone installation? =

Pause imports and make a backup. Deactivate the previous copy before activating Rebroker from the directory. Check your permalinks, images, user permissions and the REST API on a staging site before resuming imports. Do not activate both copies together.

== External services ==

The plugin does not contact Rebroker on activation. Listings, agent contact information and images are stored on your site. Review the personal data and precise locations that your theme makes public.

If you order the optional paid Rebroker service from Afisz Media and enable export in your CRM, the CRM sends selected export files to Rebroker servers on the schedule you configure. Files may contain property descriptions, prices, addresses, identifiers, agent names, phone numbers, email addresses and photos. The service unpacks and converts the files and uses authenticated requests to publish, update or withdraw records on your WordPress site. The service receives API responses, including identifiers and operation results. Check your service agreement before enabling export.

[Service and pricing](https://rebroker.pl/cennik/) | [Website privacy policy](https://rebroker.pl/polityka-prywatnosci/) | [Contact the provider about service terms](https://rebroker.pl/kontakt/)

When an authorized integration requests an image import, your server fetches the image from the URL it supplies. The image host receives the requested path and the server IP address. WordPress stores the source URL in attachment metadata. Use public HTTPS image URLs without credentials or tokens.

== Screenshots ==

1. The dashboard shows listings, agents and the site's REST API address.
2. Administrators can configure deletion separately for listings and agents.

== Changelog ==

= 2.2.0 =
* First version prepared for the WordPress.org directory.
* Use native WordPress updates and simplify the admin dashboard.
* Improve translation strings and temporary file handling during image imports.
* Avoid duplicate queries for listings and agents and fix location display in the Rebroker theme.
