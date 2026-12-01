<?php
/** Admin: improper-disposal / waste-service problem reports. Read / update / delete / export. */
require_once __DIR__ . '/../../src/bootstrap.php';
require_once SRC_PATH . '/views/admin_cases.php';

admin_case_page([
    'table' => 'waste_reports', 'script' => 'admin/problem-reports.php', 'title' => 'Problem reports', 'active' => 'reports',
    'statuses' => REPORT_STATUSES, 'type_col' => 'issue_type', 'type_options' => array_combine(ISSUE_TYPES, ISSUE_TYPES), 'type_label' => 'Problem',
]);
