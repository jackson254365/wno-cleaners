<?php
// Default administrator. The password MUST be changed at first login (must_change_password = 1).
const DEFAULT_ADMIN_EMAIL = 'admin@wildnout.co.ke';
const DEFAULT_ADMIN_PASSWORD = 'ChangeMe@2026';

return [[
    'full_name' => 'System Administrator',
    'email' => DEFAULT_ADMIN_EMAIL,
    'phone' => null,
    'password_hash' => password_hash(DEFAULT_ADMIN_PASSWORD, PASSWORD_DEFAULT),
    'role' => 'admin',
    'is_active' => 1,
    'must_change_password' => 1,
    'created_at' => date('Y-m-d H:i:s'),
]];
