<?php
/**
 * ============================================================
 * LOGIN PAGE (login.php)
 * ============================================================
 * Handles user authentication:
 * 1. Shows a login form (email + password)
 * 2. On submit, authenticates with Supabase Auth
 * 3. Fetches the employee profile from our database
 * 4. Stores user info in PHP session
 * 5. Redirects to the appropriate dashboard based on role
 *
 * SECURITY:
 * - Inputs are sanitized before processing
 * - Passwords are handled by Supabase Auth (bcrypt)
 * - Inactive accounts are blocked from logging in
 * ============================================================
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// If already logged in, redirect to dashboard
if (is_logged_in()) {
    $role = get_user_role();
    if ($role === 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: employe/dashboard.php');
    }
    exit;
}

// -----------------------------------------------
// Handle Login Form Submission
// -----------------------------------------------
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and sanitize input
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? ''; // Don't sanitize password (might change it)

    // Basic validation
    if (empty($email) || empty($password)) {
        $error = 'Veuillez remplir tous les champs.';
    } elseif (!is_valid_email($email)) {
        $error = 'Veuillez entrer un email valide.';
    } else {
        // Try to log in
        $result = process_login($email, $password);

        if (isset($result['success'])) {
            // Login successful! Redirect based on role
            if ($result['role'] === 'admin') {
                header('Location: admin/dashboard.php');
            } else {
                header('Location: employe/dashboard.php');
            }
            exit;
        } else {
            // Login failed
            $error = $result['error'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Systeme de Pointage</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <div class="login-page">
        <div class="login-card">
            <!-- Logo -->
            <div class="login-logo">
                <div class="logo-icon">&#9201;</div>
            </div>

            <!-- Title -->
            <h1>Connexion</h1>
            <p class="subtitle">Connectez-vous a votre espace</p>

            <!-- Error Message -->
            <?php if ($error): ?>
                <div class="alert alert-error">
                    &#10060; <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="POST" action="login.php">
                <!-- Email -->
                <div class="form-group">
                    <label for="email">Adresse Email</label>
                    <input type="email" name="email" id="email" class="form-control"
                           placeholder="votre@email.com"
                           value="<?php echo htmlspecialchars($email ?? ''); ?>"
                           required autofocus>
                </div>

                <!-- Password -->
                <div class="form-group">
                    <label for="password">Mot de Passe</label>
                    <input type="password" name="password" id="password" class="form-control"
                           placeholder="Votre mot de passe"
                           required>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn btn-primary w-100 btn-lg mt-2">
                    &#128274; Se Connecter
                </button>
            </form>

            <!-- Back to homepage link -->
            <div class="text-center mt-3">
                <a href="index.php" style="color: var(--gray-500); font-size: 0.9rem;">
                    &larr; Retour a l'accueil
                </a>
            </div>
        </div>
    </div>

    <script src="assets/js/app.js"></script>
</body>
</html>
