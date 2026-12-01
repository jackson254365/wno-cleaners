<?php
declare(strict_types=1);

/**
 * Server-side validation. The browser also validates (assets/js/site.js) but the
 * server NEVER trusts it. Each validator returns [cleanValues, errors].
 */

/** Normalise a Kenyan mobile number to 2547XXXXXXXX / 2541XXXXXXXX. Returns null when invalid. */
function normalize_phone(string $raw): ?string
{
    $digits = preg_replace('/[\s\-().]/', '', $raw);
    if (preg_match('/^(?:\+?254|0)?([17]\d{8})$/', (string) $digits, $m)) {
        return '254' . $m[1];
    }
    return null;
}

function display_phone(string $msisdn): string
{
    return preg_match('/^254(\d{3})(\d{3})(\d{3})$/', $msisdn, $m) ? "+254 {$m[1]} {$m[2]} {$m[3]}" : $msisdn;
}

function valid_email(string $email): bool
{
    return $email === '' || (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

function clean_text(string $value, int $max): string
{
    $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    return mb_substr($value, 0, $max);
}

function clean_multiline(string $value, int $max): string
{
    $value = trim(str_replace("\r\n", "\n", $value));
    return mb_substr($value, 0, $max);
}

/** Validate that county/sub-county/location/ward is a real combination from the locations table. */
function validate_location_fields(array $in, array &$errors): array
{
    $loc = [
        'county'     => clean_text((string) ($in['county'] ?? ''), 60),
        'sub_county' => clean_text((string) ($in['sub_county'] ?? ''), 80),
        'location'   => clean_text((string) ($in['location'] ?? ''), 80),
        'ward'       => clean_text((string) ($in['ward'] ?? ''), 80),
        'specifics'  => clean_text((string) ($in['specifics'] ?? ''), 200),
    ];
    foreach (['county' => 'county', 'sub_county' => 'district (sub-county)', 'location' => 'location', 'ward' => 'ward'] as $k => $label) {
        if ($loc[$k] === '') {
            $errors[$k] = "Please choose a $label.";
        }
    }
    if (!$errors && !location_exists($loc['county'], $loc['sub_county'], $loc['location'], $loc['ward'])) {
        $errors['ward'] = 'That county / district / location / ward combination is not recognised.';
    }
    if ($loc['specifics'] === '') {
        $errors['specifics'] = 'Add a landmark, estate, street or plot number so our crew can find you.';
    }
    return $loc;
}

function validate_contact(array $in, array &$errors): array
{
    $c = [
        'full_name' => clean_text((string) ($in['full_name'] ?? ''), 120),
        'phone'     => '',
        'email'     => clean_text((string) ($in['email'] ?? ''), 160),
    ];
    if (mb_strlen($c['full_name']) < 2) {
        $errors['full_name'] = 'Please enter your full name.';
    }
    $phone = normalize_phone((string) ($in['phone'] ?? ''));
    if ($phone === null) {
        $errors['phone'] = 'Enter a valid Kenyan mobile number, e.g. 0712 345 678.';
    } else {
        $c['phone'] = $phone;
    }
    if (!valid_email($c['email'])) {
        $errors['email'] = 'That email address does not look right.';
    }
    return $c;
}
