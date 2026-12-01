<?php
declare(strict_types=1);

/** Full active location tree as nested arrays: county => sub_county => location => [wards]. */
function location_tree(): array
{
    $tree = [];
    $rows = db_all('SELECT county, sub_county, location, ward FROM locations WHERE is_active = 1 ORDER BY county, sub_county, location, ward');
    foreach ($rows as $r) {
        $tree[$r['county']][$r['sub_county']][$r['location']][] = $r['ward'];
    }
    return $tree;
}

function location_exists(string $county, string $sub, string $location, string $ward): bool
{
    return (bool) db_val(
        'SELECT 1 FROM locations WHERE county = ? AND sub_county = ? AND location = ? AND ward = ? AND is_active = 1',
        [$county, $sub, $location, $ward]
    );
}

function location_label(array $row): string
{
    return trim(sprintf('%s, %s, %s, %s - %s', $row['specifics'] ?? '', $row['ward'], $row['location'], $row['sub_county'], $row['county']), ' ,-');
}

/**
 * Renders the five cascading selects (County > District > Location > Ward > Specifics).
 * The tree is embedded as JSON; assets/js/site.js wires the dropdowns together.
 */
function location_picker(string $prefix = ''): string
{
    $tree = location_tree();
    $json = json_encode($tree, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    $fields = [
        ['county', 'County', 'Select county'],
        ['sub_county', 'District (sub-county)', 'Select district'],
        ['location', 'Location', 'Select location'],
        ['ward', 'Ward', 'Select ward'],
    ];
    ob_start();
    echo '<div class="location-picker" data-tree="' . e($json) . '">';
    echo '<div class="form-row">';
    foreach (array_slice($fields, 0, 2) as [$name, $label, $placeholder]) {
        echo location_select($name, $label, $placeholder);
    }
    echo '</div><div class="form-row">';
    foreach (array_slice($fields, 2) as [$name, $label, $placeholder]) {
        echo location_select($name, $label, $placeholder);
    }
    echo '</div>';
    $err = field_error('specifics');
    echo '<label>Specifics (estate, street, landmark or plot no.)'
        . '<input name="specifics" required maxlength="200" placeholder="e.g. Next to Kerugoya Level 5 Hospital gate, blue gate" value="' . e(old('specifics')) . '">'
        . ($err ? '<em class="field-error">' . e($err) . '</em>' : '') . '</label>';
    echo '</div>';
    return (string) ob_get_clean();
}

function location_select(string $name, string $label, string $placeholder): string
{
    $err = field_error($name);
    return '<label>' . e($label)
        . '<select name="' . e($name) . '" required data-old="' . e(old($name)) . '"' . ($name === 'county' ? '' : ' disabled') . '>'
        . '<option value="">' . e($placeholder) . '</option></select>'
        . ($err ? '<em class="field-error">' . e($err) . '</em>' : '') . '</label>';
}
