<?php
declare(strict_types=1);

const REQUEST_TYPES = [
    'pickup'          => 'Waste pickup',
    'water_filtration'=> 'Water filtration setup',
    'product_enquiry' => 'Product enquiry',
];
const WASTE_TYPES = ['General household waste', 'Recyclables', 'Organic / garden waste', 'E-waste', 'Hazardous waste', 'Medical / sharps', 'Bulky items / furniture', 'Construction debris', 'Mixed / not sure'];
const ISSUE_TYPES = ['Illegal dumping', 'Overflowing bin / missed collection', 'Blocked drain with waste', 'Burning of waste', 'Hazardous waste left in the open', 'Poor water quality / contaminated source', 'Other'];
const REQUEST_STATUSES = ['new', 'scheduled', 'in_progress', 'completed', 'cancelled'];
const REPORT_STATUSES = ['new', 'investigating', 'resolved', 'dismissed'];

/**
 * Create a service request OR a waste report from the public Services form.
 * Returns [ok(bool), errors(array), refCode(string)].
 */
function submit_service_form(array $in): array
{
    $errors = [];
    $kind = (string) ($in['request_type'] ?? '');
    $isReport = $kind === 'report';
    if (!$isReport && !array_key_exists($kind, REQUEST_TYPES)) {
        $errors['request_type'] = 'Please choose what we can help with.';
    }
    $contact = validate_contact($in, $errors);
    $loc = validate_location_fields($in, $errors);
    $details = clean_multiline((string) ($in['details'] ?? ''), 1500);

    $wasteType = clean_text((string) ($in['waste_type'] ?? ''), 60);
    $date = trim((string) ($in['preferred_date'] ?? ''));
    $issue = clean_text((string) ($in['issue_type'] ?? ''), 60);

    if ($kind === 'pickup') {
        if (!in_array($wasteType, WASTE_TYPES, true)) $errors['waste_type'] = 'Select the type of waste to collect.';
        if ($date !== '') {
            $dt = DateTime::createFromFormat('Y-m-d', $date);
            if (!$dt || $dt->format('Y-m-d') !== $date) $errors['preferred_date'] = 'Pick a valid date.';
            elseif ($dt < new DateTime('today')) $errors['preferred_date'] = 'The date cannot be in the past.';
        }
    }
    if ($isReport) {
        if (!in_array($issue, ISSUE_TYPES, true)) $errors['issue_type'] = 'Select the type of problem.';
        if (mb_strlen($details) < 10) $errors['details'] = 'Please describe the problem (at least 10 characters).';
    }
    if ($errors) {
        return [false, $errors, ''];
    }

    $now = now();
    if ($isReport) {
        $ref = make_ref('RP');
        db_insert('waste_reports', array_merge($contact, $loc, [
            'ref_code' => $ref, 'issue_type' => $issue, 'description' => $details,
            'status' => 'new', 'created_at' => $now, 'updated_at' => $now,
        ]));
    } else {
        $ref = make_ref($kind === 'pickup' ? 'PU' : ($kind === 'water_filtration' ? 'WF' : 'PE'));
        db_insert('service_requests', array_merge($contact, $loc, [
            'ref_code' => $ref, 'request_type' => $kind,
            'waste_type' => $kind === 'pickup' ? $wasteType : null,
            'preferred_date' => ($kind === 'pickup' && $date !== '') ? $date : null,
            'details' => $details !== '' ? $details : null,
            'status' => 'new', 'created_at' => $now, 'updated_at' => $now,
        ]));
    }
    return [true, [], $ref];
}

function users_for_assignment(): array
{
    return db_all('SELECT id, full_name FROM users WHERE is_active = 1 ORDER BY full_name');
}
