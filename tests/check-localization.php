<?php
/** Verify the shipped translations and the field reference against the installed plugin. */
defined('WP_CLI') && WP_CLI || exit;

use Rebroker\PostTypes\Config\AgentMetaFields;
use Rebroker\PostTypes\Config\OfferMetaFields;

$assert = static function (bool $ok, string $message): void {
    if (!$ok) {
        WP_CLI::error($message);
    }
};
require_once ABSPATH . WPINC . '/pomo/po.php';
$source = new PO();
$assert($source->import_from_file(REBROKER_PLUGIN_DIR . 'languages/rebroker-pl_PL.po'), 'Missing Polish translation source.');
if (!empty($args[0])) {
    $template = new PO();
    $assert($template->import_from_file($args[0]), 'Missing translation template.');
    foreach ($template->entries as $key => $entry) {
        $assert(isset($source->entries[$key]), 'Missing Polish translation for ' . $key);
    }
}
foreach (['en_US' => 'Listings', 'pl_PL' => 'Oferty'] as $locale => $label) {
    $filter = static fn() => $locale;
    add_filter('pre_determine_locale', $filter);
    unload_textdomain('rebroker', true);
    if (version_compare($GLOBALS['wp_version'], '6.1', '<')) {
        // WP 6.0 has no reloadable flag on unload_textdomain().
        load_plugin_textdomain('rebroker', false, 'rebroker/languages');
    }
    $fields = OfferMetaFields::getFields()['basic_info'];
    $info = get_plugin_data(REBROKER_PLUGIN_FILE, false, true);
    $assert($info['PluginURI'] === 'https://rebroker.pl/' && str_contains($info['Description'],
        $locale === 'pl_PL' ? 'Gotowe widoki' : 'Ready-made layouts'), "Wrong plugin metadata for $locale");
    $links = apply_filters('plugin_row_meta', [], plugin_basename(REBROKER_PLUGIN_FILE), ['slug' => 'rebroker'], 'all');
    $assert(str_contains(implode('', $links), 'href="https://rebroker.pl/"')
        && str_contains(implode('', $links), 'href="https://rebroker.pl/kontakt/"')
        && apply_filters('plugin_row_meta', [], 'other/plugin.php', [], 'all') === [], 'Incorrect plugin links');
    ob_start();
    (new Rebroker\Admin\RebrokerPage())->render();
    $html = ob_get_clean();
    $assert(str_contains($html, '<strong>' . $label . '</strong>'), "Incorrect dashboard language for $locale");
    $contact = $locale === 'pl_PL' ? 'Zapytaj o podłączenie CRM' : 'Request CRM setup';
    $pricing = $locale === 'pl_PL' ? 'Sprawdź cennik' : 'View pricing';
    $assert(str_contains($html, 'Rebroker API') && str_contains($html, $contact) && str_contains($html, $pricing),
        "Missing Rebroker import information for $locale");
    $terms = $locale === 'pl_PL'
        ? ['Wypróbuj bezpłatnie', '5 ofert na 14 dni', '16,67 zł netto miesięcznie', 'Wymagana płatność roczna', '200 zł netto rocznie', 'i wiele innych', 'Nie masz kodu aktywacyjnego?', 'Wyślij zapytanie', 'Zapytaj o zakup Modern']
        : ['Try for free', '5 listings for 14 days', '16.67 PLN net per month', 'Annual payment required', '200 PLN net per year', 'and many more', 'No activation code?', 'Send inquiry', 'Ask about buying Modern'];
    foreach ($terms as $term) {
        $assert(str_contains($html, $term), "Missing inquiry text for $locale: $term");
    }
    foreach (['https://rebroker.pl/kontakt/', 'https://rebroker.pl/cennik/'] as $url) {
        $assert(str_contains($html, 'href="' . $url . '"'), "Incorrect service link for $locale");
    }
    $assert(!str_contains($html, 'data-clipboard-target') && !str_contains($html, esc_attr(rest_url('rebroker/v1/'))),
        "Unexpected API address or copy button for $locale");
    $assert($fields['idCategory']['options']['Mieszkania'] === ($locale === 'pl_PL' ? 'Mieszkanie' : 'Apartment'),
        'Translating the category must preserve the CRM value.');
    $assert(array_keys($fields['idAdType']['options']) === ['sprzedaż', 'wynajem'], 'Transaction keys changed.');
    foreach (['Integrator Rebroker', 'Rebroker Integrator'] as $role) {
        $assert(translate_user_role($role) === ($locale === 'pl_PL' ? 'Integrator Rebroker' : 'Rebroker Integrator'),
            'The role name must follow the admin language.');
    }
    if ($locale === 'pl_PL') {
        $compiled = get_translations_for_domain('rebroker');
        foreach ($source->entries as $entry) {
            $assert(!empty($entry->translations[0]) && $compiled->translate($entry->singular) === $entry->translations[0],
                'Recompile the Polish catalog for ' . $entry->singular);
        }
    }
    $doc = file_get_contents(($args[1] ?? 'docs') . '/' . substr($locale, 0, 2) . '/fields.md');
    $fieldCount = 0;
    foreach ([OfferMetaFields::class, AgentMetaFields::class] as $config) {
        foreach ($config::getFields() as $group) {
            foreach ($group as $key => $field) {
                $row = sprintf('| `%s` | %s | `%s` |', $key, $field['label'], $field['type']);
                if ($field['type'] === 'select') {
                    $row .= ' `' . implode('`, `', array_keys($field['options'])) . '`';
                }
                $assert(str_contains($doc, $row), "Missing field in $locale reference: $row");
                ++$fieldCount;
            }
        }
    }
    $assert(preg_match_all('/^\| `/m', $doc) === $fieldCount, "Stale rows in $locale field reference.");
    remove_filter('pre_determine_locale', $filter);
}
WP_CLI::success('English, Polish, compiled translations and field references match.');
