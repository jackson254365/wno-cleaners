<?php
/** Sign out: destroys the session. POST + CSRF is preferred; a GET link also works but only clears the session. */
require_once __DIR__ . '/../../src/bootstrap.php';
logout_user();
start_secure_session();
flash('success', 'You have been signed out.');
redirect('admin/login.php');
