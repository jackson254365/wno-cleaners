<?php
declare(strict_types=1);

const PRODUCT_CATEGORIES = ['Waste tools', 'Sanitary care', 'Health & safety', 'Water care'];

function category_blurbs(): array
{
    return [
        'Waste tools'     => 'Sort, store and carry waste safely',
        'Sanitary care'   => 'Hygiene and cleaning essentials',
        'Health & safety' => 'Protective gear and hazard handling',
        'Water care'      => 'Treat, filter and store safe water',
    ];
}

function get_products(bool $onlyAvailable = true): array
{
    $sql = 'SELECT * FROM products' . ($onlyAvailable ? ' WHERE is_available = 1' : '') . ' ORDER BY category, unit_price, name';
    return db_all($sql);
}

function get_product(int $id): ?array
{
    return db_one('SELECT * FROM products WHERE id = ?', [$id]);
}

/** Validate an admin product form. Price must stay within the KES 20 - 2,500 affordability band. */
function validate_product(array $in): array
{
    $errors = [];
    $d = [
        'name'         => clean_text((string) ($in['name'] ?? ''), 120),
        'category'     => (string) ($in['category'] ?? ''),
        'purpose'      => clean_text((string) ($in['purpose'] ?? ''), 160),
        'description'  => clean_text((string) ($in['description'] ?? ''), 255),
        'unit_price'   => (int) ($in['unit_price'] ?? 0),
        'stock'        => max(0, (int) ($in['stock'] ?? 0)),
        'is_available' => isset($in['is_available']) ? 1 : 0,
        'color'        => in_array($in['color'] ?? '', ['mint', 'blue', 'yellow', 'sky', 'aqua', 'peach'], true) ? $in['color'] : 'mint',
        'icon'         => in_array($in['icon'] ?? '', icon_choices(), true) ? $in['icon'] : 'package',
    ];
    if ($d['name'] === '') $errors['name'] = 'Name is required.';
    if (!in_array($d['category'], PRODUCT_CATEGORIES, true)) $errors['category'] = 'Choose a category.';
    if ($d['purpose'] === '') $errors['purpose'] = 'Say what the product is used for.';
    if ($d['description'] === '') $errors['description'] = 'Description is required.';
    if ($d['unit_price'] < PRODUCT_MIN_PRICE || $d['unit_price'] > PRODUCT_MAX_PRICE) {
        $errors['unit_price'] = sprintf('Price must be between KES %s and KES %s to keep products affordable.', number_format(PRODUCT_MIN_PRICE), number_format(PRODUCT_MAX_PRICE));
    }
    return [$d, $errors];
}

/* ---------------- Education topics ---------------- */
function get_topics(bool $onlyPublished = true): array
{
    $sql = 'SELECT * FROM education_topics' . ($onlyPublished ? ' WHERE is_published = 1' : '') . ' ORDER BY sort_order, id';
    return db_all($sql);
}

function topic_tips(array $topic): array
{
    return array_values(array_filter(array_map('trim', explode("\n", (string) $topic['content'])), fn($l) => $l !== ''));
}

function validate_topic(array $in): array
{
    $errors = [];
    $d = [
        'title'        => clean_text((string) ($in['title'] ?? ''), 140),
        'category'     => clean_text((string) ($in['category'] ?? ''), 40),
        'icon'         => in_array($in['icon'] ?? '', icon_choices(), true) ? $in['icon'] : 'recycle',
        'summary'      => clean_text((string) ($in['summary'] ?? ''), 255),
        'content'      => clean_multiline((string) ($in['content'] ?? ''), 6000),
        'is_hazard'    => isset($in['is_hazard']) ? 1 : 0,
        'is_published' => isset($in['is_published']) ? 1 : 0,
        'sort_order'   => (int) ($in['sort_order'] ?? 100),
        'updated_at'   => now(),
    ];
    foreach (['title' => 'Title', 'category' => 'Category', 'summary' => 'Summary', 'content' => 'Tips'] as $k => $label) {
        if ($d[$k] === '') $errors[$k] = "$label is required.";
    }
    return [$d, $errors];
}

/** Reference table "Overview of household waste categories" from the E-waste management guide. */
function waste_streams(): array
{
    return [
        ['Electronic waste (e-waste)', 'Old smartphones, laptops, televisions, monitors, chargers, cables, kitchen appliances, LED bulbs, worn-out batteries', 'Specialised e-waste drop-off centres, retailer take-back, scheduled e-waste pickups', 'hazard'],
        ['Organic and biodegradable', 'Fruit and vegetable peels, food leftovers, coffee grounds, eggshells, yard trimmings, dry leaves, grass clippings', 'Home composting, green-waste carts, private organic collection', ''],
        ['Paper and cardboard', 'Newspapers, magazines, office paper, mail, corrugated boxes, paperboard packaging, clean paper bags', 'Recycling bins or community drop-off points (kept dry, no grease)', ''],
        ['Recyclable plastics', 'PET bottles, HDPE jugs, detergent containers, rigid food tubs, clean plastic packaging', 'Recycling collection or plastic recovery facilities after rinsing', ''],
        ['Glass and metal containers', 'Glass jars and bottles, aluminium cans, steel/tin cans, clean foil', 'Mixed-recycling bins or bottle deposit centres', ''],
        ['Residual / general waste', 'Non-recyclable wrappers, contaminated paper, diapers, sanitary products, vacuum dust, broken ceramics', 'Regular household bins collected by municipal or private haulers', ''],
        ['Household hazardous waste', 'Paints, solvents, motor oil, pesticides, cleaners, pool chemicals, mercury thermometers, fluorescent tubes', 'Hazardous-waste collection events or licensed depots (never regular trash)', 'hazard'],
        ['Textiles and bulky items', 'Worn clothing, shoes, bedding, curtains, mattresses, broken furniture, carpets', 'Charity bins, textile recycling, scheduled bulky-item pickup', ''],
        ['Medical waste and sharps', 'Expired medicines, needles, syringes, lancets, home test kits', 'Pharmacy take-back and approved puncture-proof sharps programmes', 'hazard'],
    ];
}
