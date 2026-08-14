<?php
/**
 * Educational Center Management System
 * Root Index Page: Intelligent Redirector
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';

// Enforce login state
require_login();

// Redirect based on user role
redirect_by_role();
