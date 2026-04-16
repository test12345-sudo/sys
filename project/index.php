<?php
/**
 * ============================================================
 * PUBLIC LANDING PAGE (index.php)
 * ============================================================
 * This is the first page visitors see.
 * It's a one-page layout with three sections:
 * 1. Hero - Title, slogan, and login button
 * 2. About - Features and tech stack
 * 3. Contact - Send a message form
 *
 * No login required to view this page.
 * ============================================================
 */

// Include our helper functions
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// -----------------------------------------------
// Handle Contact Form Submission
// -----------------------------------------------
$contact_success = '';
$contact_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_submit'])) {
    // Get and sanitize the form data
    $nom = sanitize($_POST['nom'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $message = sanitize($_POST['message'] ?? '');

    // Validate the data
    if (empty($nom) || empty($email) || empty($message)) {
        $contact_error = 'Veuillez remplir tous les champs.';
    } elseif (!is_valid_email($email)) {
        $contact_error = 'Veuillez entrer un email valide.';
    } elseif (strlen($message) < 10) {
        $contact_error = 'Le message doit contenir au moins 10 caracteres.';
    } else {
        // Save to Supabase
        $result = supabase_insert('contacts', [
            'nom' => $nom,
            'email' => $email,
            'message' => $message
        ]);

        if (isset($result['error'])) {
            $contact_error = 'Erreur lors de l\'envoi. Veuillez reessayer.';
        } else {
            $contact_success = 'Message envoye avec succes ! Merci pour votre message.';
            // Clear the form values after success
            $nom = $email = $message = '';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Systeme de Pointage - Gestion de Presence</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <!-- ================================================
         NAVIGATION BAR (Fixed at top)
         ================================================ -->
    <nav class="navbar">
        <!-- Brand / Logo -->
        <a href="#" class="navbar-brand">
            <span class="logo-icon">&#9201;</span>
            Pointage
        </a>

        <!-- Navigation Links -->
        <ul class="navbar-links">
            <li><a href="#hero">Accueil</a></li>
            <li><a href="#about">A Propos</a></li>
            <li><a href="#features">Fonctionnalites</a></li>
            <li><a href="#contact">Contact</a></li>
            <li>
                <?php if (is_logged_in()): ?>
                    <!-- If logged in, show dashboard link -->
                    <a href="<?php echo get_user_role() === 'admin' ? 'admin/dashboard.php' : 'employe/dashboard.php'; ?>" 
                       class="btn btn-primary btn-sm">
                        Mon Tableau de Bord
                    </a>
                <?php else: ?>
                    <!-- If not logged in, show login button -->
                    <a href="login.php" class="btn btn-primary btn-sm">Se Connecter</a>
                <?php endif; ?>
            </li>
        </ul>

        <!-- Mobile Menu Toggle Button -->
        <button class="navbar-toggle" aria-label="Menu">
            <span></span>
            <span></span>
            <span></span>
        </button>
    </nav>

    <!-- ================================================
         SECTION 1: HERO
         The first thing visitors see.
         ================================================ -->
    <section id="hero" class="hero">
        <div class="hero-content">
            <!-- Small badge above the title -->
            <div class="hero-badge">&#9889; Solution Moderne de Pointage</div>

            <!-- Main heading with gradient text effect -->
            <h1>
                Gerez la presence de vos<br>
                <span class="gradient-text">employes facilement</span>
            </h1>

            <!-- Subtitle / description -->
            <p>
                Un systeme de pointage simple, rapide et efficace. 
                Suivez les heures d'entree et de sortie, gerez vos equipes, 
                et consultez l'historique en temps reel.
            </p>

            <!-- Call-to-action buttons -->
            <div class="hero-buttons">
                <a href="login.php" class="btn btn-primary btn-lg">
                    &#128274; Commencer Maintenant
                </a>
                <a href="#about" class="btn btn-outline btn-lg">
                    En Savoir Plus &#8595;
                </a>
            </div>
        </div>
    </section>

    <!-- ================================================
         SECTION 2: ABOUT
         Explains what the project is and what it does.
         ================================================ -->
    <section id="about" class="section">
        <div class="container">
            <div class="section-header">
                <h2>A Propos du Projet</h2>
                <p>
                    Un systeme de gestion de presence complet, 
                    concu pour simplifier le suivi des employes au quotidien.
                </p>
            </div>

            <!-- Description card -->
            <div class="card mb-3">
                <div class="card-body" style="padding: 2rem;">
                    <h3 style="margin-bottom: 1rem; font-size: 1.3rem;">Qu'est-ce que le Systeme de Pointage ?</h3>
                    <p style="color: var(--gray-600); line-height: 1.8;">
                        Le <strong>Systeme de Pointage</strong> est une application web qui permet aux entreprises 
                        de gerer la presence de leurs employes de maniere numerique. Fini les feuilles de presence papier ! 
                        Chaque employe peut pointer son entree et sa sortie depuis son navigateur web. 
                        Les administrateurs ont une vue complete sur la presence quotidienne et l'historique de chaque employe.
                    </p>

                    <!-- Tech stack badges -->
                    <div style="margin-top: 1.5rem; display: flex; gap: 0.5rem; flex-wrap: wrap;">
                        <span class="status-badge" style="background: #EEF2FF; color: #6C63FF;">PHP</span>
                        <span class="status-badge" style="background: #ECFDF5; color: #059669;">Supabase</span>
                        <span class="status-badge" style="background: #FEF3C7; color: #D97706;">JavaScript</span>
                        <span class="status-badge" style="background: #FEE2E2; color: #DC2626;">HTML5</span>
                        <span class="status-badge" style="background: #E0E7FF; color: #4338CA;">CSS3</span>
                        <span class="status-badge" style="background: #F3F4F6; color: #374151;">PostgreSQL</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================
         SECTION 3: FEATURES
         Grid of feature cards showing what the app does.
         ================================================ -->
    <section id="features" class="section" style="background: var(--white);">
        <div class="container">
            <div class="section-header">
                <h2>Fonctionnalites</h2>
                <p>Tout ce dont vous avez besoin pour gerer la presence de vos equipes.</p>
            </div>

            <div class="features-grid">
                <!-- Feature 1: Clock In/Out -->
                <div class="feature-card">
                    <div class="feature-icon">&#9201;</div>
                    <h3>Pointage Rapide</h3>
                    <p>Pointez votre entree et sortie en un seul clic. Simple et instantane.</p>
                </div>

                <!-- Feature 2: Dashboard -->
                <div class="feature-card">
                    <div class="feature-icon">&#128202;</div>
                    <h3>Tableau de Bord</h3>
                    <p>Vue d'ensemble en temps reel sur la presence de tous les employes.</p>
                </div>

                <!-- Feature 3: History -->
                <div class="feature-card">
                    <div class="feature-icon">&#128197;</div>
                    <h3>Historique Complet</h3>
                    <p>Consultez l'historique par semaine, mois, ou pour une periode personnalisee.</p>
                </div>

                <!-- Feature 4: Employee Management -->
                <div class="feature-card">
                    <div class="feature-icon">&#128101;</div>
                    <h3>Gestion des Employes</h3>
                    <p>Ajoutez, modifiez, activez ou desactivez les comptes employes.</p>
                </div>

                <!-- Feature 5: Security -->
                <div class="feature-card">
                    <div class="feature-icon">&#128274;</div>
                    <h3>Securise</h3>
                    <p>Authentification securisee avec Supabase Auth et controle d'acces par role.</p>
                </div>

                <!-- Feature 6: Responsive -->
                <div class="feature-card">
                    <div class="feature-icon">&#128241;</div>
                    <h3>Responsive</h3>
                    <p>Fonctionne parfaitement sur ordinateur, tablette et telephone mobile.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================
         SECTION 4: CONTACT FORM
         Visitors can send a message (saved to Supabase).
         ================================================ -->
    <section id="contact" class="section contact-section">
        <div class="container">
            <div class="section-header">
                <h2>Contactez-Nous</h2>
                <p>Une question ? Un besoin ? Envoyez-nous un message.</p>
            </div>

            <form id="contact-form" class="contact-form" method="POST" action="#contact">
                <!-- Success / Error Messages -->
                <?php if ($contact_success): ?>
                    <div class="alert alert-success">&#10004; <?php echo $contact_success; ?></div>
                <?php endif; ?>
                <?php if ($contact_error): ?>
                    <div class="alert alert-error">&#10060; <?php echo $contact_error; ?></div>
                <?php endif; ?>

                <!-- Name Field -->
                <div class="form-group">
                    <label for="nom">Votre Nom</label>
                    <input type="text" name="nom" id="nom" class="form-control" 
                           placeholder="Ex: Jean Dupont"
                           value="<?php echo htmlspecialchars($nom ?? ''); ?>"
                           required>
                </div>

                <!-- Email Field -->
                <div class="form-group">
                    <label for="email">Votre Email</label>
                    <input type="email" name="email" id="email" class="form-control" 
                           placeholder="Ex: jean@example.com"
                           value="<?php echo htmlspecialchars($email ?? ''); ?>"
                           required>
                </div>

                <!-- Message Field -->
                <div class="form-group">
                    <label for="message">Votre Message</label>
                    <textarea name="message" id="message" class="form-control" 
                              placeholder="Ecrivez votre message ici..."
                              required><?php echo htmlspecialchars($message ?? ''); ?></textarea>
                </div>

                <!-- Submit Button -->
                <button type="submit" name="contact_submit" class="btn btn-primary w-100 btn-lg">
                    &#9993; Envoyer le Message
                </button>
            </form>
        </div>
    </section>

    <!-- ================================================
         FOOTER
         ================================================ -->
    <footer class="footer">
        <p>&copy; <?php echo date('Y'); ?> Systeme de Pointage. Tous droits reserves.</p>
    </footer>

    <!-- JavaScript -->
    <script src="assets/js/app.js"></script>
</body>
</html>
