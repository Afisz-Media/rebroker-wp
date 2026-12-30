=== Rebroker ===
Contributors: michalmal
Tags: real estate, property, listings, agents, crm
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 2.6.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Publish property listings with photos, floor plans and agent profiles. Ready-made layouts are free. Paid CRM imports are optional.

== Description ==

[Rebroker](https://rebroker.pl/) helps real estate agencies, independent agents and property developers in Poland publish properties in WordPress. Show apartments, houses, plots and commercial properties in a searchable list. Each listing can include a gallery, floor plans and a link to the agent’s profile.

= What is included for free? =

Create listings and agent profiles, assign an agent and add prices, floor areas, room counts, addresses and photos. The dashboard shows published and draft counts for listings and agents. The admin interface is available in English and Polish.

Publish listings manually with your preferred WordPress theme. You do not need a subscription or a Rebroker account.

= Optional CRM imports with Rebroker API =

Request a free 14-day trial for a new site. Once Rebroker confirms the start date, send a full CRM export. Up to five sample listings will be published on your site. Further exports update those same listings. When the trial ends, updates stop and the posts stay on your site. After upgrading, choose Check connection and send a fresh full export from the CRM. Keep the existing connection.

Manage listings in your CRM. With each scheduled export, Rebroker API sends the changes to your WordPress site. Depending on the export, it can add listings, update prices, descriptions, locations, agent information and photos, and withdraw listings.

Rebroker servers and dedicated storage handle incoming archives. The service runs the scripts that unpack and convert the files. Your hosting account does not need space for these archives or long-running scripts to process them. WordPress still needs a working REST API, permission to download images and space for the database, media and thumbnails.

Afisz Media provides support for synchronization issues and updates the integration when supported CRM export specifications change. The annual service fee depends on the number of active listings.

= Supported CRM exports =

EstiCRM, IMO, Agencja5000, MediaRent and LocumNet support integration via NOE v2.0 (Nieruchomosci-online.pl) or Domy.pl. For ASARI and Galactica Virgo, use the Domy.pl format. Availability depends on your CRM configuration. Other systems that export either format can be assessed individually. [Compatibility and setup](https://rebroker.pl/automatyczne-importy-ofert-do-wordpress/)

= For WordPress developers =

Web agencies and developers can build custom templates for the `oferta` and `agent` post types. Use `get_post_meta()` to read fields such as `price`, `area`, `rooms` and `cityName`. By default your theme controls the public layout. [API, fields and examples in English](https://github.com/Afisz-Media/rebroker-wp/tree/main/docs/en) | [Documentation in Polish](https://github.com/Afisz-Media/rebroker-wp/tree/main/docs/pl)

== Installation ==

Minimum PHP 8.0. We recommend a supported PHP release, version 8.3 or later, compatible with your WordPress version.

1. In WordPress, open Plugins > Add New > Upload Plugin and select rebroker.zip.
2. Install and activate Rebroker.
3. Click Start setup or open Rebroker > Dashboard. Choose your views, publish an agent, then add a listing. Only CRM imports require a code.
4. Review the deletion settings under Rebroker > Settings before importing or removing listings.

== Frequently Asked Questions ==

= Do I need a specific theme or a CRM? =

No. Use the WordPress editor to manage listings and agents. For built-in templates, open Rebroker > Site views and choose the views to enable, then click Save view settings. Rebroker Modern keeps its own layouts.

= How do I start importing listings with Rebroker API? =

Choose Rebroker > Dashboard > Try for free, select your CRM and listing count and review the required annual fee and its monthly equivalent. We will confirm compatibility and pricing and help you set up the first import once you approve. Open Rebroker > Dashboard > Activation code for CRM imports. Enter the code from Rebroker within 24 hours, check the address and confirm access. The plugin sets up a dedicated Rebroker Integrator account and application password. Pairing requires a single HTTPS site with application passwords and REST at /wp-json/.

Only grant this role to a trusted integration. It can publish, edit and delete other users’ listings and agent profiles. Check the first import on a staging site. Rebroker does not poll the CRM.

= What happens if I stop using the paid service? =

Automatic imports stop. Existing listings and photos stay in WordPress and you can continue to manage them manually.

= What if the integration account was deleted? =

Open **Rebroker → Dashboard**, choose **Disconnect Rebroker** and confirm. [Request a new activation code](https://rebroker.pl/kontakt/) and reconnect. WordPress will create a new integration account. Check existing listings and agent assignments before resuming imports. Reconnecting does not restore deleted content.

= What happens when I delete a listing? =

By default, the admin panel permanently deletes listings after confirmation and moves agents to the Trash. You can change both settings. Single REST API deletions are permanent. A full import moves only the importing account’s marked listings to the Trash. Permanent deletion can remove associated photos imported by Rebroker. Manually uploaded files are retained. Deactivation leaves your data in WordPress.

= How do I switch from a standalone installation? =

Pause imports and make a backup. Deactivate the previous copy before activating Rebroker from the directory. Check your permalinks, images, user permissions and the REST API on a staging site before resuming imports. Do not activate both copies together.

== External services ==

The plugin does not contact Rebroker on activation. Listings, agent contact information and images are stored on your site. Review the personal data and precise locations that your theme makes public.

Only after you confirm and submit the optional dashboard inquiry, WordPress emails the contact details and other form fields, website and REST API addresses and plugin version to Afisz Media at bok@afiszmedia.pl. This allows us to check compatibility and contact you about the service. Do not enter passwords or access codes. Sending an inquiry does not create an account or start imports.

When you confirm pairing, the plugin sends your site URL and activation code to https://app.rebroker.pl for verification. It then sends the integrator username, application password, password UUID and connection token. The service tests authenticated access to WordPress. Checking or disconnecting sends the URL and token. Choose Disconnect Rebroker before deactivating the plugin. This revokes the paired password and preserves the account, content and service agreement.

If you order the optional paid Rebroker service from Afisz Media and enable export in your CRM, the CRM sends selected export files to Rebroker servers on the schedule you configure. Files may contain property descriptions, prices, addresses, identifiers, agent names, phone numbers, email addresses and photos. The service receives API responses, including identifiers and operation results. Check your service agreement before enabling export.

[Service and pricing](https://rebroker.pl/cennik/) | [Website privacy policy](https://rebroker.pl/polityka-prywatnosci/) | [Contact the provider about service terms](https://rebroker.pl/kontakt/)

When an authorized integration requests an image import, your server fetches the image from the URL it supplies. The image host receives the requested path and the server IP address. WordPress stores the source URL in attachment metadata. Use public HTTPS image URLs without credentials or tokens.

== Screenshots ==

1. The dashboard shows how to enable ready-made views, add an agent and enter a CRM activation code.
2. Administrators can configure deletion separately for listings and agents.
3. Reorder listing photos, select a featured image and add floor plans.
4. Preview the listings page on desktop or mobile before enabling it.

== Changelog ==

= 2.6.1 =

* Ready-made listing pages and cards now show the saved street by default, including on agent profiles. Approximate locations omit the street. Remove duplicate place names and use the plot area when a plot has no total area.

= 2.6.0 =
* Select listing and agent views separately. Choose all four with or without a public footer. Existing footer permissions only cover the original detail pages.

= 2.5.6 =

* Warn before deleting the CRM integration account. Show recovery steps if the account, its role or its application password changes. Add website and support links to the Plugins screen.

= 2.5.5 =

* Keep unsaved HTML when switching the footer on or off. Respect gallery order and show public images from older Modern galleries. Fix collapsing listing and agent sections.

= 2.5.4 =

* Expand the Modern theme description. Add an optional footer linking to Rebroker, Afisz Media and Sads.pl on single listing and agent pages. The footer is off by default.

= 2.5.3 =

* Highlight missing agent profiles and improve the listing editor, view previews and mobile layouts. Open the CRM inquiry from the activation panel and explore the optional Modern theme.

= 2.5.2 =

* Show the CRM activation code field on the dashboard and highlight when ready-made listing and agent views are off.

= 2.5.1 =

* Add listing photos and floor plans, reorder images and choose the featured photo in the listing editor. Existing Rebroker Modern galleries keep working.

= 2.5.0 =

* Preview and enable four responsive listing and agent views in one click. Customize their HTML per theme. Rebroker Modern keeps its own layouts.

= 2.4.0 =

* Connect with a one-time activation code, check the connection or revoke access from the dashboard.

= 2.3.0 =

* Request a CRM import directly from the dashboard. Review annual pricing before sending an inquiry.

= 2.2.3 =

* Restore V1 gallery, floor plan, image upload and agent synchronization.
* Move only the current account's imported listings to the Trash during full imports.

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

== Upgrade Notice ==

= 2.6.1 =
Ready-made views now show saved streets. Before updating, review existing listings and mark sensitive locations as approximate.
