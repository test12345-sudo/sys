<?php
/**
 * ============================================================
 * AUTHENTICATION MIDDLEWARE
 * ============================================================
 * This file handles user session management and access control.
 * 
 * HOW IT WORKS:
 * - When a user logs in, we store their info in PHP $_SESSION
 * - On protected pages, we check if the session exists
 * - We also check the user's role (admin vs employe)
 * - If not authorized, we redirect to the login page
 * ============================================================
 */

// Start the PHP session (required for storing login state)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include our Supabase helper
require_once __DIR__ . '/supabase.php';

/**
 * Check if the user is logged in
 * 
 * @return bool - true if logged in, false otherwise
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['access_token']);
}

/**
 * Get the currently logged-in user's role
 * 
 * @return string|null - 'admin', 'employe', or null if not logged in
 */
function get_user_role() {
    return $_SESSION['role'] ?? null;
}

/**
 * Get the currently logged-in employee's ID
 * 
 * @return string|null - The employe table UUID, or null
 */
function get_employe_id() {
    return $_SESSION['employe_id'] ?? null;
}

/**
 * Get the currently logged-in user's full name
 * 
 * @return string - "Prenom Nom" or "Unknown"
 */
function get_user_name() {
    if (isset($_SESSION['prenom']) && isset($_SESSION['nom'])) {
        return $_SESSION['prenom'] . ' ' . $_SESSION['nom'];
    }
    return 'Utilisateur';
}

/**
 * Require the user to be logged in
 * 
 * Call this at the top of any protected page.
 * If not logged in, redirects to login page.
 */
function require_login() {
    if (!is_logged_in()) {
        // Determine the correct path to login.php based on current location
        $login_path = get_base_path() . 'login.php';
        header('Location: ' . $login_path);
        exit;
    }
}

/**
 * Require the user to be an admin
 * 
 * Call this at the top of admin-only pages.
 * Redirects non-admins away.
 */
function require_admin() {
    require_login(); // First, must be logged in

    if (get_user_role() !== 'admin') {
        // Not an admin? Send them to their own dashboard
        $base = get_base_path();
        header('Location: ' . $base . 'employe/dashboard.php');
        exit;
    }
}

/**
 * Require the user to be an employee
 * 
 * Call this at the top of employee-only pages.
 */
function require_employe() {
    require_login();

    if (get_user_role() !== 'employe') {
        // Admins trying to access employee pages go to admin dashboard
        $base = get_base_path();
        header('Location: ' . $base . 'admin/dashboard.php');
        exit;
    }
}

/**
 * Process a login attempt
 * 
 * 1. Authenticates with Supabase Auth
 * 2. Fetches the employee profile
 * 3. Checks if the account is active
 * 4. Stores everything in the session
 *
 * @param string $email
 * @param string $password
 * @return array - ['success' => true] or ['error' => 'message']
 */
function process_login($email, $password) {
    // Step 1: Authenticate with Supabase
    $auth_result = supabase_login($email, $password);

    // Check for authentication errors
    if (isset($auth_result['error'])) {
        return ['error' => 'Email ou mot de passe incorrect.'];
    }

    if (!isset($auth_result['access_token'])) {
        return ['error' => 'Erreur de connexion. Veuillez reessayer.'];
    }

    // Step 2: Get the user's auth ID
    $user_id = $auth_result['user']['id'];
    $access_token = $auth_result['access_token'];

    // Step 3: Fetch the employee profile from our 'employes' table
    $employe = supabase_query('employes', 'user_id=eq.' . $user_id);

    // Check if profile exists
    if (empty($employe) || isset($employe['error'])) {
        return ['error' => 'Profil employe non trouve. Contactez l\'administrateur.'];
    }

    $employe = $employe[0]; // Get the first (and only) result

    // Step 4: Check if the account is active
    if (!$employe['actif']) {
        return ['error' => 'Votre compte est desactive. Contactez l\'administrateur.'];
    }

    // Step 5: Store everything in the session
    $_SESSION['user_id'] = $user_id;
    $_SESSION['access_token'] = $access_token;
    $_SESSION['employe_id'] = $employe['id'];
    $_SESSION['nom'] = $employe['nom'];
    $_SESSION['prenom'] = $employe['prenom'];
    $_SESSION['role'] = $employe['role'];
    $_SESSION['poste'] = $employe['poste'];

    return ['success' => true, 'role' => $employe['role']];
}

/**
 * Log the user out
 * 
 * Destroys the session and redirects to homepage.
 */
function process_logout() {
    // Clear all session data
    $_SESSION = [];

    // Destroy the session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    // Destroy the session
    session_destroy();
}

/**
 * Get the base path for redirects
 * 
 * Since pages are in subdirectories (admin/, employe/),
 * we need to know how far up to go for redirects.
 *
 * @return string - './' or '../'
 */
function get_base_path() {
    // Check if we're in a subdirectory
    $script = $_SERVER['SCRIPT_NAME'];
    if (strpos($script, '/admin/') !== false || strpos($script, '/employe/') !== false) {
        return '../';
    }
    return './';
}
