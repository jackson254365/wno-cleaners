<?php
/** Admin: service requests (pickups, water-filtration set-ups, product enquiries). Read / update / delete / export. */
require_once __DIR__ . '/../../src/bootstrap.php';
require_once SRC_PATH . '/views/admin_cases.php';

admin_case_page([
    'table' => 'service_requests', 'script' => 'admin/requests.php', 'title' => 'Service requests', 'active' => 'requests',
    'statuses' => REQUEST_STATUSES, 'type_col' => 'request_type', 'type_options' => REQUEST_TYPES, 'type_label' => 'Service',
]);
