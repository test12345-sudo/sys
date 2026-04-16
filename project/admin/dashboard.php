<?php
/**
 * ============================================================
 * ADMIN DASHBOARD (admin/dashboard.php)
 * ============================================================
 * The main overview page for administrators.
 * 
 * Shows:
 * - Number of present employees today
 * - Number of absent employees today
 * - Total employee count
 * - Real-time attendance table (who's here today)
 * - List of absent employees
 * ============================================================
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// SECURITY: Only admins can access this page
require_admin();

// -----------------------------------------------
// Fetch Dashboard Data
// -----------------------------------------------
$present_today = get_present_today();
if (isset($present_today['error'])) $present_today = [];

$absent_today = get_absent_today();

$all_employes = get_all_employes();
if (isset($all_employes['error'])) $all_employes = [];

// Count active employees
$active_count = 0;
foreach ($all_employes as $emp) {
    if ($emp['actif']) $active_count++;
}

$present_count = count($present_today);
$absent_count = count($absent_today);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

    <div class="dashboard">
        <!-- Mobile toggle -->
        <button class="sidebar-toggle" aria-label="Menu">
            <span></span><span></span><span></span>
        </button>
        <div class="sidebar-overlay"></div>

        <!-- ================================================
             ADMIN SIDEBAR
             ================================================ -->
        <aside class="sidebar">
            <div class="sidebar-brand">
                <span class="logo-icon">&#9201;</span>
                Pointage
            </div>
            <div class="sidebar-user">
                <div class="user-name"><?php echo htmlspecialchars(get_user_name()); ?></div>
                <div class="user-role">Administrateur</div>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="active">
                    <span class="nav-icon">&#127968;</span>
                    Tableau de Bord
                </a>
                <a href="employes.php">
                    <span class="nav-icon">&#128101;</span>
                    Gestion Employes
                </a>
                <a href="historique.php">
                    <span class="nav-icon">&#128202;</span>
                    Historique Global
                </a>
            </nav>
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
            <div class="page-header">
                <h1>Tableau de Bord Administrateur</h1>
                <p><?php echo format_date_fr(today()); ?></p>
            </div>

            <!-- ================================================
                 STATISTICS CARDS
                 ================================================ -->
            <div class="stats-grid">
                <!-- Total Employees -->
                <div class="stat-card">
                    <div class="stat-icon blue">&#128101;</div>
                    <div class="stat-info">
                        <h3><?php echo $active_count; ?></h3>
                        <p>Employes Actifs</p>
                    </div>
                </div>

                <!-- Present Today -->
                <div class="stat-card">
                    <div class="stat-icon green">&#10004;</div>
                    <div class="stat-info">
                        <h3><?php echo $present_count; ?></h3>
                        <p>Presents Aujourd'hui</p>
                    </div>
                </div>

                <!-- Absent Today -->
                <div class="stat-card">
                    <div class="stat-icon red">&#10060;</div>
                    <div class="stat-info">
                        <h3><?php echo $absent_count; ?></h3>
                        <p>Absents Aujourd'hui</p>
                    </div>
                </div>

                <!-- Attendance Rate -->
                <div class="stat-card">
                    <div class="stat-icon purple">&#128202;</div>
                    <div class="stat-info">
                        <h3><?php echo $active_count > 0 ? round(($present_count / $active_count) * 100) : 0; ?>%</h3>
                        <p>Taux de Presence</p>
                    </div>
                </div>
            </div>

            <!-- ================================================
                 TODAY'S ATTENDANCE TABLE
                 ================================================ -->
            <div class="card mb-3">
                <div class="card-header">
                    <h2>&#10004; Employes Presents Aujourd'hui</h2>
                    <span class="status-badge present">
                        <span class="status-dot green"></span>
                        <?php echo $present_count; ?> present(s)
                    </span>
                </div>

                <div class="table-container">
                    <?php if (empty($present_today)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">&#128564;</div>
                            <p>Aucun employe n'a pointe aujourd'hui.</p>
                        </div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Employe</th>
                                    <th>Poste</th>
                                    <th>Heure Entree</th>
                                    <th>Heure Sortie</th>
                                    <th>Duree</th>
                                    <th>Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($present_today as $record): ?>
                                    <tr>
                                        <td>
                                            <strong>
                                                <?php echo htmlspecialchars(
                                                    ($record['employes']['prenom'] ?? '') . ' ' . 
                                                    ($record['employes']['nom'] ?? '')
                                                ); ?>
                                            </strong>
                                        </td>
                                        <td><?php echo htmlspecialchars($record['employes']['poste'] ?? '-'); ?></td>
                                        <td>
                                            <span class="text-success"><?php echo format_time($record['heure_entree']); ?></span>
                                        </td>
                                        <td>
                                            <?php if ($record['heure_sortie']): ?>
                                                <span class="text-danger"><?php echo format_time($record['heure_sortie']); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">--:--</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php echo $record['duree_minutes'] ? minutes_to_hours($record['duree_minutes']) : '-'; ?>
                                        </td>
                                        <td>
                                            <?php if ($record['heure_sortie']): ?>
                                                <span class="status-badge present">
                                                    <span class="status-dot green"></span> Parti
                                                </span>
                                            <?php else: ?>
                                                <span class="status-badge" style="background: #DBEAFE; color: #1E40AF;">
                                                    <span class="status-dot" style="background: #3B82F6;"></span> En poste
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ================================================
                 ABSENT EMPLOYEES
                 ================================================ -->
            <div class="card">
                <div class="card-header">
                    <h2>&#10060; Employes Absents Aujourd'hui</h2>
                    <span class="status-badge absent">
                        <span class="status-dot red"></span>
                        <?php echo $absent_count; ?> absent(s)
                    </span>
                </div>

                <div class="table-container">
                    <?php if (empty($absent_today)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">&#127881;</div>
                            <p>Tous les employes sont presents !</p>
                        </div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Employe</th>
                                    <th>Poste</th>
                                    <th>Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($absent_today as $emp): ?>
                                    <tr>
                                        <td>
                                            <strong>
                                                <?php echo htmlspecialchars($emp['prenom'] . ' ' . $emp['nom']); ?>
                                            </strong>
                                        </td>
                                        <td><?php echo htmlspecialchars($emp['poste'] ?? '-'); ?></td>
                                        <td>
                                            <span class="status-badge absent">
                                                <span class="status-dot red"></span> Absent
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

        </main>
    </div>

    <script src="../assets/js/app.js"></script>
</body>
</html>
