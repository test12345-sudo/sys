<?php
/**
 * ============================================================
 * LOGOUT PAGE (logout.php)
 * ============================================================
 * Simply destroys the user session and redirects to the homepage.
 * No UI needed - this is just a redirect endpoint.
 * ============================================================
 */

require_once __DIR__ . '/includes/auth.php';

// Destroy the session
process_logout();

// Redirect to homepage
header('Location: index.php');
exit;
