<?php
/**
 * ============================================================
 * GLOBAL ATTENDANCE HISTORY (admin/historique.php)
 * ============================================================
 * Admin page showing all attendance records across all employees.
 * 
 * Features:
 * - Table of all attendance records
 * - Filter by employee (dropdown)
 * - Filter by date range (from/to)
 * - Shows employee name, date, times, duration
 * ============================================================
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// SECURITY: Admin only
require_admin();

// -----------------------------------------------
// Get Filters from Query String
// -----------------------------------------------
$filter_employe = $_GET['employe'] ?? 'all';
$filter_from = $_GET['date_from'] ?? '';
$filter_to = $_GET['date_to'] ?? '';

// Sanitize filter inputs
$filter_employe = sanitize($filter_employe);
$filter_from = sanitize($filter_from);
$filter_to = sanitize($filter_to);

// Validate date format (basic check)
if ($filter_from && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filter_from)) {
    $filter_from = '';
}
if ($filter_to && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filter_to)) {
    $filter_to = '';
}

// -----------------------------------------------
// Fetch Data
// -----------------------------------------------
// Get all employees for the filter dropdown
$all_employes = get_all_employes();
if (isset($all_employes['error'])) $all_employes = [];

// Get filtered attendance history
$history = get_all_history($filter_employe, $filter_from, $filter_to);
if (isset($history['error'])) $history = [];

// Calculate total minutes for the filtered results
$total_minutes = 0;
foreach ($history as $record) {
    $total_minutes += ($record['duree_minutes'] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique Global - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

    <div class="dashboard">
        <button class="sidebar-toggle" aria-label="Menu">
            <span></span><span></span><span></span>
        </button>
        <div class="sidebar-overlay"></div>

        <!-- SIDEBAR -->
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
                <a href="dashboard.php">
                    <span class="nav-icon">&#127968;</span>
                    Tableau de Bord
                </a>
                <a href="employes.php">
                    <span class="nav-icon">&#128101;</span>
                    Gestion Employes
                </a>
                <a href="historique.php" class="active">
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

        <!-- MAIN CONTENT -->
        <main class="main-content">
            <div class="page-header">
                <h1>&#128202; Historique Global</h1>
                <p>Consultez l'historique de pointage de tous les employes</p>
            </div>

            <!-- ================================================
                 FILTER BAR
                 ================================================ -->
            <form method="GET" class="filter-bar">
                <!-- Filter by Employee -->
                <div class="form-group">
                    <label>Employe</label>
                    <select name="employe" class="form-control">
                        <option value="all">Tous les employes</option>
                        <?php foreach ($all_employes as $emp): ?>
                            <option value="<?php echo $emp['id']; ?>"
                                    <?php echo $filter_employe === $emp['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($emp['prenom'] . ' ' . $emp['nom']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Filter by Date From -->
                <div class="form-group">
                    <label>Date Debut</label>
                    <input type="date" name="date_from" class="form-control"
                           value="<?php echo htmlspecialchars($filter_from); ?>">
                </div>

                <!-- Filter by Date To -->
                <div class="form-group">
                    <label>Date Fin</label>
                    <input type="date" name="date_to" class="form-control"
                           value="<?php echo htmlspecialchars($filter_to); ?>">
                </div>

                <!-- Filter Button -->
                <div class="form-group">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary btn-sm">
                        &#128269; Filtrer
                    </button>
                </div>

                <!-- Reset Link -->
                <div class="form-group">
                    <label>&nbsp;</label>
                    <a href="historique.php" class="btn btn-outline btn-sm">Reinitialiser</a>
                </div>
            </form>

            <!-- ================================================
                 SUMMARY STATS
                 ================================================ -->
            <div class="stats-grid mb-3">
                <div class="stat-card">
                    <div class="stat-icon blue">&#128196;</div>
                    <div class="stat-info">
                        <h3><?php echo count($history); ?></h3>
                        <p>Enregistrements</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green">&#9202;</div>
                    <div class="stat-info">
                        <h3><?php echo minutes_to_hours($total_minutes); ?></h3>
                        <p>Total Heures Travaillees</p>
                    </div>
                </div>
            </div>

            <!-- ================================================
                 HISTORY TABLE
                 ================================================ -->
            <div class="card">
                <div class="card-header">
                    <h2>Enregistrements de Pointage</h2>
                    <span class="text-muted"><?php echo count($history); ?> resultat(s)</span>
                </div>

                <div class="table-container">
                    <?php if (empty($history)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">&#128269;</div>
                            <p>Aucun enregistrement trouve pour ces criteres.</p>
                        </div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Employe</th>
                                    <th>Poste</th>
                                    <th>Date</th>
                                    <th>Entree</th>
                                    <th>Sortie</th>
                                    <th>Duree</th>
                                    <th>Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($history as $record): ?>
                                    <tr>
                                        <!-- Employee Name (from joined data) -->
                                        <td>
                                            <strong>
                                                <?php echo htmlspecialchars(
                                                    ($record['employes']['prenom'] ?? '') . ' ' . 
                                                    ($record['employes']['nom'] ?? '')
                                                ); ?>
                                            </strong>
                                        </td>

                                        <!-- Position -->
                                        <td><?php echo htmlspecialchars($record['employes']['poste'] ?? '-'); ?></td>

                                        <!-- Date -->
                                        <td><?php echo format_date_fr($record['date']); ?></td>

                                        <!-- Entry Time -->
                                        <td>
                                            <span class="text-success">
                                                <?php echo format_time($record['heure_entree']); ?>
                                            </span>
                                        </td>

                                        <!-- Exit Time -->
                                        <td>
                                            <?php if ($record['heure_sortie']): ?>
                                                <span class="text-danger">
                                                    <?php echo format_time($record['heure_sortie']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">--:--</span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Duration -->
                                        <td>
                                            <strong>
                                                <?php echo $record['duree_minutes'] ? minutes_to_hours($record['duree_minutes']) : '-'; ?>
                                            </strong>
                                        </td>

                                        <!-- Status -->
                                        <td>
                                            <?php if ($record['heure_sortie']): ?>
                                                <span class="status-badge present">
                                                    <span class="status-dot green"></span>
                                                    Complet
                                                </span>
                                            <?php else: ?>
                                                <span class="status-badge" style="background: var(--warning-light); color: #92400E;">
                                                    <span class="status-dot" style="background: var(--warning);"></span>
                                                    En cours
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

        </main>
    </div>

    <script src="../assets/js/app.js"></script>
</body>
</html>
