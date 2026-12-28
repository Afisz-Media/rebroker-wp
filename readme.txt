=== Rebroker ===
Contributors: michalmal
Tags: real estate, property, listings, agents, crm
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 2.2.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Property listings, photos and agents for real estate agencies and developers in Poland. Optional automatic CRM imports with Rebroker API.

== Description ==

Rebroker helps real estate agencies, independent agents and property developers in Poland publish properties on a WordPress site. Use it to present apartments, houses, plots and commercial properties, including individual units in a new development.

= What is included for free? =

Create listings and agent profiles, assign an agent and add prices, floor areas, room counts, addresses and photos. The dashboard shows published and draft counts for listings and agents. The admin interface is available in English and Polish.

Publish listings manually with your preferred WordPress theme. You do not need a subscription or a Rebroker account.

= Optional paid CRM imports with Rebroker API =

Manage listings in your CRM. With each scheduled export, Rebroker API sends the changes to your WordPress site. Depending on the export, it can add listings, update prices, descriptions, locations, agent information and photos, and withdraw listings.

Rebroker servers and dedicated storage handle incoming archives. The service runs the scripts that unpack and convert the files. Your hosting account does not need space for these archives or long-running scripts to process them. WordPress still needs a working REST API, permission to download images and space for the database, media and thumbnails.

Afisz Media provides support for synchronization issues and updates the integration when supported CRM export specifications change. The annual service fee depends on the number of active listings.

= Supported CRM exports =

EstiCRM, IMO, Agencja5000, MediaRent and LocumNet support integration via NOE v2.0 (Nieruchomosci-online.pl) or Domy.pl. For ASARI and Galactica Virgo, use the Domy.pl format. Availability depends on your CRM configuration. Other systems that export either format can be assessed individually. [Compatibility and setup](https://rebroker.pl/automatyczne-importy-ofert-do-wordpress/)

= For WordPress developers =

Web agencies and developers can build custom templates for the `oferta` and `agent` post types. Use `get_post_meta()` to read fields such as `price`, `area`, `rooms` and `cityName`. Your theme controls the public layout. [API, fields and examples in English](https://github.com/Afisz-Media/rebroker-wp/tree/main/docs/en) | [Documentation in Polish](https://github.com/Afisz-Media/rebroker-wp/tree/main/docs/pl)

== Installation ==

Minimum PHP 8.0. We recommend a supported PHP release, version 8.3 or later, compatible with your WordPress version.

1. In WordPress, open Plugins > Add New > Upload Plugin and select rebroker.zip.
2. Install and activate Rebroker.
3. Open Rebroker > Agents to create an agent. Open Rebroker > Listings to add a property.
4. Review the deletion settings under Rebroker > Settings before importing or removing listings.

== Frequently Asked Questions ==

= Do I need a specific theme or a CRM? =

No. Use the WordPress editor to manage listings and agents. Your theme determines how each post type and its metadata appear on the front end.

= How do I start importing listings with Rebroker API? =

[Contact Rebroker](https://rebroker.pl/kontakt/) with your CRM name and the number of active listings. We will confirm the export format and help you set up the import. Find the API address under Rebroker > Dashboard. Use HTTPS and a dedicated WordPress account with the Rebroker Integrator role and an application password.

Only grant this role to a trusted integration. It can publish, edit and delete other users’ listings and agent profiles. Check the first import on a staging site. Rebroker does not poll the CRM.

= What happens if I stop using the paid service? =

Automatic imports stop. Existing listings and photos stay in WordPress and you can continue to manage them manually.

= What happens when I delete a listing? =

By default, the admin panel permanently deletes listings after confirmation and moves agents to the Trash. You can change both settings. REST API deletion is always permanent. Permanent deletion can remove associated photos imported by Rebroker. Manually uploaded files are retained. Deactivation leaves your data in WordPress.

= How do I switch from a standalone installation? =

Pause imports and make a backup. Deactivate the previous copy before activating Rebroker from the directory. Check your permalinks, images, user permissions and the REST API on a staging site before resuming imports. Do not activate both copies together.

== External services ==

The plugin does not contact Rebroker on activation. Listings, agent contact information and images are stored on your site. Review the personal data and precise locations that your theme makes public.

If you order the optional paid Rebroker service from Afisz Media and enable export in your CRM, the CRM sends selected export files to Rebroker servers on the schedule you configure. Files may contain property descriptions, prices, addresses, identifiers, agent names, phone numbers, email addresses and photos. The service receives API responses, including identifiers and operation results. Check your service agreement before enabling export.

[Service and pricing](https://rebroker.pl/cennik/) | [Website privacy policy](https://rebroker.pl/polityka-prywatnosci/) | [Contact the provider about service terms](https://rebroker.pl/kontakt/)

When an authorized integration requests an image import, your server fetches the image from the URL it supplies. The image host receives the requested path and the server IP address. WordPress stores the source URL in attachment metadata. Use public HTTPS image URLs without credentials or tokens.

== Screenshots ==

1. The dashboard shows listings, agents and how to request automatic CRM imports.
2. Administrators can configure deletion separately for listings and agents.

== Changelog ==

= 2.2.2 =

* Explain automatic CRM imports with Rebroker API and add dashboard links for setup and pricing.

= 2.2.1 =

* Support PHP 8.0 and later. We recommend PHP 8.3 or newer.
* Refresh listing and agent permalinks after activation and respect the site’s archive page size.
* Validate prices and email addresses before saving changes through the REST API.
* Reduce repeated work during imports and preserve shared images.
* Route optional API diagnostics through the `rebroker_api_log` action.

= 2.2.0 =

* First version prepared for the WordPress.org directory.
* Use native WordPress updates and simplify the admin dashboard.
* Add English and Polish admin labels and bilingual integration guides.
* Improve temporary file handling during image imports.
* Avoid duplicate queries for listings and agents and fix location display in the Rebroker theme.
