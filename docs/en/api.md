[English](../en/api.md) · [Polski](../pl/api.md) · [Project](../../README.md)

# Rebroker REST API

[Setup and hosting](README.md) · [Fields and values](fields.md) · [Developer guide](developers.md)

In WordPress, call `rest_url('rebroker/v1/')` in PHP to get the API base URL. Use HTTPS with a dedicated WordPress account and a separate application password using HTTP Basic authentication. Keep credentials out of code, URLs and logs. All routes, including reads, require authorization. Public pages of published posts remain available.

Paths below are relative to `rebroker/v1`. For example, use `/wp-json/rebroker/v1/add-agent` with pretty permalinks or `/?rest_route=/rebroker/v1/add-agent` with plain permalinks. Send JSON with `Content-Type: application/json`.

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/connection` | Tests a code-based connection using its dedicated account and exact application password. Returns site URL, login and password UUID. |
| POST | `/add-agent`, `/add-offer` | Import or update by CRM identifier |
| POST | `/media-from-url` | Import one image by WordPress post ID |
| POST | `/update-offer-meta` | Update one allowed listing field |
| GET, POST | `/agents`, `/offers` | List up to 10 items per page (`?page=2`) or publish with `title`, `content` and `meta` |
| GET, POST, PUT, PATCH, DELETE | `/agents/{id}`, `/offers/{id}` | Read, update or permanently delete by WordPress post ID |
| GET | `/offers/count` | Count published listings |
| DELETE | `/delete-all-offers` | Move published listings imported by this account to the Trash |

## Example import

Use a disposable site. The first two calls publish real posts. Each successful create or update returns a WordPress `post_id`. Keep it separate from the external ID.

1. Send `POST /add-agent` with a stable `idAgent`.

```json
{"idAgent":"A-17","name":"Anna","surname":"Testowa","phone":"+48 000 000 000","email":"anna@example.invalid"}
```

2. Send `POST /add-offer`. Include the CRM listing ID, the exact category value in Polish and the agent's external ID. The importer looks up the agent and stores the WordPress profile ID in the listing's `idAgent` field.

```json
{
  "details": {
    "id": "L-42",
    "idCategory": "Mieszkania",
    "idAgent": "A-17",
    "title": "Mieszkanie w Krakowie",
    "description": "Trzy pokoje z balkonem.",
    "cityName": "Kraków",
    "price": "725000",
    "idCurrency": "PLN",
    "area": "62.5",
    "rooms": "3"
  }
}
```

3. Send `POST /media-from-url` once for each image. Replace `456` with the returned listing `post_id` and the example URL with a direct URL to your own public image. Use `featured: true` for the cover. For an agent portrait, use the profile's `post_id`.

```json
{"post_id":456,"url":"https://images.example.invalid/photo.jpg","alt_text":"Salon z balkonem","featured":true}
```

4. To update the price alone, send `POST /update-offer-meta`. This avoids replacing images. A full `/add-offer` update removes eligible previously imported images, so follow it with the complete image set. Include the full title and description to avoid overwriting them with fallback values.

```json
{"post_id":456,"meta_key":"price","meta_value":"710000"}
```

**Withdrawal is explicit.** Omitting a listing from a request does not delete it. Sending `details.action` equal to `delete` with `details.id` to `/add-offer` permanently deletes the matching listing. Confirm how the CRM signals withdrawals before connecting the live export.

## Permissions

Assign only **Rebroker Integrator** to the dedicated user. Activation or upgrade registers the role without creating users or changing their assignments. The role can list, publish, edit and delete all listings and agent profiles, including manually entered posts by other users. It can replace images through this API. It does not grant general Media Library, page, blog post or site administration access. The dashboard and settings require `manage_options`.

Administrators and editors can manage both post types. For custom roles, use the `rebroker_offers` and `rebroker_agents` capability groups. Listing offers requires `edit_rebroker_offers` and `edit_others_rebroker_offers`. Imports also require `publish_rebroker_offers` and `edit_published_rebroker_offers`. Individual operations check access to the target post. Image imports require edit access plus `manage_rebroker_images` or `upload_files`.

## V1 synchronization since 2.2.3

The current Rebroker client uses `/wp-json/` paths. Check these paths before enabling imports and enable pretty permalinks if necessary. Use a separate account for each feed.

- `PUT /offers/{id}` with `meta.id` treats `meta.idAgent` as an external agent ID. A missing match preserves the current assignment. An empty string clears it.
- Rebroker Integrators can send a multipart `POST /wp-json/wp/v2/media` with a single image `file` and the `post` ID of an editable listing or agent. The same formats and limits apply as for URL imports. Rebroker marks this file as imported.
- After uploading, send `POST /update-offer-meta` with `_offer_photos` or `_offer_plans`. For example, send `{"post_id":456,"meta_key":"_offer_photos","meta_value":"78|79"}`. Only images attached to the listing are accepted. Invalid lists return HTTP 400 and preserve the previous value. Reads include valid galleries and floor plans in `meta`.
- `DELETE /delete-all-offers` requires listing management and deletion permissions plus `sync_rebroker_imports` (Rebroker Integrator) or `manage_options`. Only published listings marked for this account on their first successful `/add-offer` import since 2.2.3 move to the Trash. Manual, unmarked and other accounts' listings are retained. The API returns HTTP 409 if the Trash is disabled.
- A full import moves listings to the Trash before importing the next batch. Reimporting the same CRM ID restores the listing. If an import stops, check the Trash before it empties. After upgrading or changing accounts, also review older listings missing from the feed.

## Fields and matching

- Read responses include the WordPress `id`, rendered title and content and saved [Rebroker fields](fields.md) in `meta`, each as a list of values. Listings also allow `id` (CRM identifier inside `meta`), `title`, `district` and `areaFlat`. Filter profiles with `GET /agents?meta_key=idAgent&meta_value=A-17`. Filtering on an unlisted key returns 403.
- Imports and generic `meta` writes skip unknown fields, protected keys, fields for another type and unauthorized changes. Imported arrays become pipe-separated strings. Only `/add-agent` sets the profile's external `idAgent` and only `/add-offer` sets the external listing ID. A successful response does not imply that every extra CRM field was saved. For one field use its exact case with `/update-offer-meta`.
- From 2.2.1, supply `price`, `pricePM` and `rent` as finite numbers or numeric strings with a decimal point if needed. Zero is valid. Supply a valid agent `email`. Use an empty string to clear a field. An invalid value returns HTTP 400 before the post or its photos change.
- When linking a listing, Rebroker looks for an exact, case-sensitive CRM ID among published agent profiles. Multiple published matches return HTTP 409.
- A matching CRM ID updates the same post. If no agent ID matches, a single unlinked profile with a matching first and last name can be linked. Existing profiles keep their description and publication status. New profiles and imported listings are published. Keep names and contact information current in the CRM.
- Multiple matches, including duplicate CRM IDs in the Trash, result in 409. Resolve the duplicates before retrying. Other common responses include 400 for an invalid field, missing data or unsupported category, 401 for unauthenticated access, 403 for insufficient permission and 404 for a missing post. Check the returned error code and message before resending data.

## Photos and deletion

Use a public HTTPS image URL ending in .jpg, .jpeg, .png, .gif or .webp. HTTP is also accepted. Credentials, query strings and fragments are rejected. The file format must match the extension. Each file is limited to 10 MiB and 40 million pixels. An 8000 × 6000 image is too large even at 8 MiB. Reduce the file size or dimensions, or fix the format before retrying.

Reimporting a listing or an agent with a photo, or permanently deleting a post, can remove images marked as imported for that post. Manual uploads, documents, unmarked legacy files and thumbnails of other posts are retained. The next featured image can replace the existing one. Check for duplicate legacy images and other uses of each file before removing it yourself.

Trashed posts keep their photos. Changing settings does not empty the Trash. A single matching external ID can restore the same WordPress post on import. The listing is republished. The agent keeps its prior status and description. A name alone cannot restore a profile. Restore requires permission to edit and delete, plus publication rights to publish. Disable the CRM export for that item to prevent its return. Deactivating the plugin leaves data in WordPress.

## Privacy and external connections

WordPress holds listings, agent contact information, locations and media. Review which details the theme makes public. Never put passwords or confidential notes into post fields. For requested image imports, the image host receives the path and the WordPress server's IP address. WordPress stores the source URL in attachment metadata. Keep credentials and tokens out of image URLs.

After you order managed synchronization and enable the CRM export, the CRM sends selected listings, agent information and photos to Rebroker. The service processes the files and receives identifiers and operation results from the authenticated REST API. Review your agreement and exported data before enabling the service. [Pricing](https://rebroker.pl/cennik/) · [Website privacy policy](https://rebroker.pl/polityka-prywatnosci/) · [Contact](https://rebroker.pl/kontakt/)
