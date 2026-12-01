<?php
/**
 * Kirinyaga and Embu counties.
 * Structure: County -> Sub-county ("district", aligned to the constituency areas) -> Ward -> [locations / market centres].
 * Wards are the 20 IEBC wards of each county. The location -> ward assignments are a best-effort starting
 * point: please verify with county records and adjust in Admin > Locations (full add / edit / delete).
 * Output rows: county, sub_county, location, ward
 */
$tree = [
    'Kirinyaga' => [
        'Mwea' => [
            'Mutithi'    => ['Mutithi', 'Wanguru'],
            'Kangai'     => ['Kangai', 'Kagio'],
            'Thiba'      => ['Thiba', 'Kimbimbi'],
            'Wamumu'     => ['Wamumu'],
            'Nyangati'   => ['Nyangati', 'Ngurubani'],
            'Murinduko'  => ['Murinduko'],
            'Gathigiriri'=> ['Gathigiriri'],
            'Tebere'     => ['Tebere'],
        ],
        'Gichugu' => [
            'Kabare'     => ['Kabare', 'Kianyaga'],
            'Baragwi'    => ['Baragwi', 'Kiamutugu'],
            'Njukiini'   => ['Njukiini'],
            'Ngariama'   => ['Ngariama'],
            'Karumandi'  => ['Karumandi'],
        ],
        'Ndia' => [
            'Mukure'     => ['Mukure'],
            'Kiine'      => ['Kiine', 'Kutus'],
            'Kariti'     => ['Kariti', 'Sagana'],
        ],
        'Kirinyaga Central' => [
            'Mutira'     => ['Mutira'],
            'Kanyekiini' => ['Kanyekiini'],
            'Kerugoya'   => ['Kerugoya Town', 'Kagumo'],
            'Inoi'       => ['Inoi'],
        ],
    ],
    'Embu' => [
        'Manyatta' => [
            'Ruguru/Ngandori' => ['Ruguru', 'Ngandori'],
            'Kithimu'         => ['Kithimu'],
            'Nginda'          => ['Nginda'],
            'Mbeti North'     => ['Mbeti North'],
            'Kirimari'        => ['Embu Town', 'Kirimari'],
            'Gaturi South'    => ['Gaturi South', 'Manyatta'],
        ],
        'Runyenjes' => [
            'Gaturi North'  => ['Gaturi North'],
            'Kagaari South' => ['Kagaari South'],
            'Central'       => ['Runyenjes Town'],
            'Kagaari North' => ['Kagaari North'],
            'Kyeni North'   => ['Kyeni North'],
            'Kyeni South'   => ['Kyeni South'],
        ],
        'Mbeere South' => [
            'Mwea'        => ['Mwea (Mbeere)'],
            'Makima'      => ['Makima'],
            'Mbeti South' => ['Mbeti South', 'Kiritiri'],
            'Mavuria'     => ['Mavuria'],
            'Kiambere'    => ['Kiambere'],
        ],
        'Mbeere North' => [
            'Nthawa'  => ['Nthawa'],
            'Muminji' => ['Muminji', 'Siakago'],
            'Evurore' => ['Evurore', 'Ishiara'],
        ],
    ],
];

$rows = [];
foreach ($tree as $county => $subs) {
    foreach ($subs as $sub => $wards) {
        foreach ($wards as $ward => $locs) {
            foreach ($locs as $loc) {
                $rows[] = ['county' => $county, 'sub_county' => $sub, 'location' => $loc, 'ward' => $ward, 'is_active' => 1];
            }
        }
    }
}
return $rows;
