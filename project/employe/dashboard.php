<?php
/**
 * ============================================================
 * EMPLOYEE DASHBOARD (employe/dashboard.php)
 * ============================================================
 * This is the main page for employees after login.
 * 
 * What it shows:
 * - Employee name and current date
 * - Live clock display
 * - Present/Absent status indicator
 * - Clock In ("Pointer Entree") button
 * - Clock Out ("Pointer Sortie") button
 * - Today's worked hours summary
 *
 * RULES:
 * - Only ONE entry per day (can't clock in twice)
 * - Must clock in before clocking out
 * - Duration is calculated automatically
 * ============================================================
 */

// Include helpers and authenticate
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// SECURITY: Only employees can access this page
require_employe();

// -----------------------------------------------
// Handle Clock In / Clock Out Actions
// -----------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employe_id = get_employe_id();

    if (isset($_POST['clock_in'])) {
        // Employee clicked "Pointer Entree"
        $result = clock_in($employe_id);
        if (isset($result['success'])) {
            set_flash('success', $result['success']);
        } else {
            set_flash('error', $result['error']);
        }
    }

    if (isset($_POST['clock_out'])) {
        // Employee clicked "Pointer Sortie"
        $result = clock_out($employe_id);
        if (isset($result['success'])) {
            set_flash('success', $result['success']);
        } else {
            set_flash('error', $result['error']);
        }
    }

    // Redirect to avoid form resubmission (PRG pattern)
    header('Location: dashboard.php');
    exit;
}

// -----------------------------------------------
// Fetch Today's Data
// -----------------------------------------------
$employe_id = get_employe_id();
$today_record = get_today_pointage($employe_id);

// Determine current status
$is_present = ($today_record !== null);
$has_clocked_out = ($today_record && $today_record['heure_sortie']);

// Get flash message if any
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord - Employe</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

    <div class="dashboard">
        <!-- Mobile sidebar toggle button -->
        <button class="sidebar-toggle" aria-label="Menu">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <!-- Overlay for mobile sidebar -->
        <div class="sidebar-overlay"></div>

        <!-- ================================================
             SIDEBAR NAVIGATION
             ================================================ -->
        <aside class="sidebar">
            <div class="sidebar-brand">
                <span class="logo-icon">&#9201;</span>
                Pointage
            </div>

            <!-- User info -->
            <div class="sidebar-user">
                <div class="user-name"><?php echo htmlspecialchars(get_user_name()); ?></div>
                <div class="user-role">Employe</div>
            </div>

            <!-- Navigation links -->
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="active">
                    <span class="nav-icon">&#127968;</span>
                    Tableau de Bord
                </a>
                <a href="historique.php">
                    <span class="nav-icon">&#128197;</span>
                    Mon Historique
                </a>
            </nav>

            <!-- Logout link -->
            <div class="sidebar-footer">
                <a href="../logout.php">
                    <span>&#128682;</span>
                    Deconnexion
                </a>
            </div>
        </aside>

        <!-- ================================================
             MAIN CONTENT
             ================================================ -->
        <main class="main-content">
            <!-- Page Title -->
            <div class="page-header">
                <h1>Bonjour, <?php echo htmlspecialchars($_SESSION['prenom']); ?> &#128075;</h1>
                <p>Bienvenue sur votre espace de pointage</p>
            </div>

            <!-- Flash Messages (success/error from clock in/out) -->
            <?php if ($flash): ?>
                <div class="alert alert-<?php echo $flash['type']; ?>">
                    <?php echo $flash['type'] === 'success' ? '&#10004;' : '&#10060;'; ?>
                    <?php echo htmlspecialchars($flash['message']); ?>
                </div>
            <?php endif; ?>

            <!-- ================================================
                 STATUS CARDS
                 ================================================ -->
            <div class="stats-grid">
                <!-- Status Card: Present or Absent -->
                <div class="stat-card">
                    <div class="stat-icon <?php echo $is_present ? 'green' : 'red'; ?>">
                        <?php echo $is_present ? '&#10004;' : '&#10060;'; ?>
                    </div>
                    <div class="stat-info">
                        <h3>
                            <span class="status-badge <?php echo $is_present ? 'present' : 'absent'; ?>">
                                <span class="status-dot <?php echo $is_present ? 'green' : 'red'; ?>"></span>
                                <?php echo $is_present ? 'Present' : 'Absent'; ?>
                            </span>
                        </h3>
                        <p>Statut du jour</p>
                    </div>
                </div>

                <!-- Entry Time -->
                <div class="stat-card">
                    <div class="stat-icon blue">&#9201;</div>
                    <div class="stat-info">
                        <h3><?php echo $today_record ? format_time($today_record['heure_entree']) : '--:--'; ?></h3>
                        <p>Heure d'entree</p>
                    </div>
                </div>

                <!-- Exit Time -->
                <div class="stat-card">
                    <div class="stat-icon purple">&#128682;</div>
                    <div class="stat-info">
                        <h3><?php echo ($today_record && $today_record['heure_sortie']) ? format_time($today_record['heure_sortie']) : '--:--'; ?></h3>
                        <p>Heure de sortie</p>
                    </div>
                </div>

                <!-- Duration -->
                <div class="stat-card">
                    <div class="stat-icon green">&#9202;</div>
                    <div class="stat-info">
                        <h3><?php echo ($today_record && $today_record['duree_minutes']) ? minutes_to_hours($today_record['duree_minutes']) : '0h 0min'; ?></h3>
                        <p>Duree travaillee</p>
                    </div>
                </div>
            </div>

            <!-- ================================================
                 CLOCK IN / CLOCK OUT SECTION
                 ================================================ -->
            <div class="clock-section">
                <!-- Live Clock (updated by JavaScript) -->
                <div class="live-clock" id="live-clock">--:--:--</div>
                <div class="live-date" id="live-date">Chargement...</div>

                <!-- Action Buttons -->
                <div class="clock-buttons">
                    <form method="POST" style="display: inline;">
                        <!-- CLOCK IN Button -->
                        <!-- Disabled if already clocked in today -->
                        <button type="submit" name="clock_in" 
                                class="btn btn-success btn-lg"
                                <?php echo $is_present ? 'disabled' : ''; ?>>
                            &#9989; Pointer Entree
                        </button>
                    </form>

                    <form method="POST" style="display: inline;">
                        <!-- CLOCK OUT Button -->
                        <!-- Disabled if not clocked in, or already clocked out -->
                        <button type="submit" name="clock_out" 
                                class="btn btn-danger btn-lg"
                                <?php echo (!$is_present || $has_clocked_out) ? 'disabled' : ''; ?>>
                            &#128308; Pointer Sortie
                        </button>
                    </form>
                </div>

                <!-- Today's Summary -->
                <div class="today-summary">
                    <div class="summary-item">
                        <div class="label">Date</div>
                        <div class="value"><?php echo format_date_fr(today()); ?></div>
                    </div>
                    <div class="summary-item">
                        <div class="label">Poste</div>
                        <div class="value"><?php echo htmlspecialchars($_SESSION['poste'] ?? 'Non defini'); ?></div>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <script src="../assets/js/app.js"></script>
</body>
</html>
