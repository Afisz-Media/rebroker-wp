[English](../en/developers.md) · [Polski](../pl/developers.md) · [Project](../../README.md)

# Building a property website

[User guide](README.md) · [REST API](api.md) · [Field reference](fields.md)

Rebroker registers the `oferta` and `agent` post types. In a classic theme, start with `archive-oferta.php`, `single-oferta.php` and `single-agent.php`. A block theme can use the equivalent templates in `templates/`. The Rebroker theme is optional. Leave plugin views disabled when using your own theme templates.

## Editing ready-made views

Open a tab under **Rebroker → Site views** and expand the HTML editor. Each template lists its available placeholders. Keep `{{title}}`. In archives, wrap the repeating card in one `{{#items}}` and `{{/items}}` pair. Agent profiles reuse the listing card. Keep `{{pagination}}` outside the card for access to subsequent pages. WordPress stores edits in the database per theme.

Allowed tags are `article aside section div span p h1–h6 strong em ul ol li small header footer br hr`. Paired tags accept a `class="my-class"` attribute. Add any custom CSS to the theme and scope selectors to `.rbv`. Placeholders go between tags only. The editor does not run PHP, scripts or shortcodes. The limit is 20,000 bytes.

## Display a listing

Use this fragment inside the WordPress Loop in a PHP template. Display only public information, escape values on output and check the agent's publication status before linking to the profile.

```php
<?php
$listing = get_the_ID();
$price   = get_post_meta( $listing, 'price', true );
$agent   = (int) get_post_meta( $listing, 'idAgent', true );

echo '<h2>' . esc_html( get_the_title() ) . '</h2>';
echo '<p>' . esc_html( get_post_meta( $listing, 'cityName', true ) ) . '</p>';
if ( is_numeric( $price ) ) {
    $currency = get_post_meta( $listing, 'idCurrency', true );
    echo '<p>' . esc_html( number_format_i18n( (float) $price, 2 ) . ' ' . $currency ) . '</p>';
}
if ( $agent && 'agent' === get_post_type( $agent ) && 'publish' === get_post_status( $agent ) ) {
    echo '<a href="' . esc_url( get_permalink( $agent ) ) . '">' . esc_html( get_the_title( $agent ) ) . '</a>';
}
?>
```

Use `get_post_meta( $agent, 'idAgent', true )` to get the CRM agent ID. The profile also holds `phone` and `email`. Location detail depends on the export. For example, `cityName` is the locality, `quarterName` is the neighborhood and `districtName` is the county. Check permission before publishing `street`, `mapLatitude` or `mapLongitude`.

## Filter the catalog

Find published three-room listings in Kraków priced between 700,000 and 720,000 PLN. For user input, validate ranges and currency, sanitize the locality and keep the allowed field names fixed in code.

```php
<?php
$listings = new WP_Query( [
    'post_type'   => 'oferta',
    'post_status' => 'publish',
    'meta_query'  => [
        [ 'key' => 'price', 'value' => [ 700000, 720000 ], 'type' => 'NUMERIC', 'compare' => 'BETWEEN' ],
        [ 'key' => 'idCurrency', 'value' => 'PLN' ],
        [ 'key' => 'rooms', 'value' => 3, 'type' => 'NUMERIC' ],
        [ 'key' => 'cityName', 'value' => 'Kraków' ],
    ],
] );
while ( $listings->have_posts() ) {
    $listings->the_post();
    echo '<a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a>';
}
wp_reset_postdata();
?>
```

Use `DECIMAL(12,2)` for fractional areas in `area`. Test query time on a realistic data set. For categories, inspect `offer_type` terms such as `mieszkania`, `domy` and `dzialki`. The stored `idCategory` value uses Polish spelling, for example `Mieszkania`. Check term assignments under the actual integration role before using taxonomy filters.

## ACF and reimports

1. Add an ACF field group to `oferta`. Create a text field named `office_badge` for a local label. Read it with `get_field( 'office_badge', $listing )`. Escape the value before rendering.
2. Keep custom keys separate from [import keys](fields.md). Read imported values with `get_post_meta()`. Rebroker does not register ACF fields or automatically map arbitrary CRM fields to them. To copy an imported value into a separate ACF field, implement the mapping in your site code. On new imports use `wp_after_insert_post`, because `save_post` can run before the metadata is complete. A single-field API update writes post meta directly.
3. Reimport using the same CRM ID. Check the original WordPress ID, price, URL, badge, custom terms and gallery. Updating a matching post preserves its ID. A full import sets the listing title, description, publication status and category input. Your permalink rules, other plugins and hooks can affect URLs and terms. A permanently deleted and recreated listing can get a different ID.
4. `price` contains the current value. Rebroker does not maintain price history or calculate discounts. To display a price drop, record the previous value and currency in your own history before overwriting them.

## Elementor and JetSmartFilters

- Enable listings and agents in Elementor's post type settings. On a test site, open a listing and an agent for editing. With a plan supporting [dynamic tags](https://elementor.com/help/dynamic-tags-pro-2/), try a single listing template with the Post Custom Field tag and the key `price`. Check the published result after a price change.
- With JetSmartFilters, choose a supported results widget querying `oferta`. Add a [range filter](https://crocoblock.com/knowledge-base/jetsmartfilters/jetsmartfilters-how-to-create-range-filter/) with `price` as the query variable and numeric comparison. Match the results provider and query ID. Try `rooms` and `cityName` as [meta field filters](https://crocoblock.com/knowledge-base/jetsmartfilters/how-to-use-meta-field-values-as-data-source-for-filters/). Test pagination, cache invalidation and any index refresh after import.

**Test coverage.** The [optional integration test](../../tests/check-page-builders.php) verifies that the listing ID, URL, a custom taxonomy term and an ACF field survive a price change on reimport. It also checks Elementor document recognition and metadata filtering with `WP_Query` using the free plugins. The paid ACF PRO, Elementor Pro and JetSmartFilters configurations above are suggestions to verify on your site. The test does not cover paid features or visual rendering.
