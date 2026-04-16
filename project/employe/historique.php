<?php
/**
 * ============================================================
 * EMPLOYEE HISTORY PAGE (employe/historique.php)
 * ============================================================
 * Shows the employee's attendance history in a table.
 * 
 * Features:
 * - Filter by period: week, month, or all
 * - Show total worked time for the selected period
 * - Each row shows: date, entry time, exit time, duration
 * ============================================================
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// SECURITY: Only employees
require_employe();

// -----------------------------------------------
// Get filter from query string
// -----------------------------------------------
$filter = $_GET['filter'] ?? 'month'; // Default: show last 30 days

// Validate the filter value (security: only allow known values)
if (!in_array($filter, ['week', 'month', 'all'])) {
    $filter = 'month';
}

// -----------------------------------------------
// Fetch attendance history
// -----------------------------------------------
$employe_id = get_employe_id();
$history = get_employe_history($employe_id, $filter);

// Handle errors
if (isset($history['error'])) {
    $history = [];
}

// Calculate total worked time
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
    <title>Mon Historique - Employe</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

    <div class="dashboard">
        <!-- Mobile sidebar toggle -->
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
                <div class="user-role">Employe</div>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php">
                    <span class="nav-icon">&#127968;</span>
                    Tableau de Bord
                </a>
                <a href="historique.php" class="active">
                    <span class="nav-icon">&#128197;</span>
                    Mon Historique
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
                <h1>&#128197; Mon Historique</h1>
                <p>Consultez votre historique de pointage</p>
            </div>

            <!-- ================================================
                 FILTER BAR
                 ================================================ -->
            <div class="filter-bar">
                <div class="form-group">
                    <label>Periode</label>
                    <select class="form-control" onchange="window.location.href='historique.php?filter='+this.value">
                        <option value="week" <?php echo $filter === 'week' ? 'selected' : ''; ?>>
                            Cette Semaine (7 jours)
                        </option>
                        <option value="month" <?php echo $filter === 'month' ? 'selected' : ''; ?>>
                            Ce Mois (30 jours)
                        </option>
                        <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>
                            Tout l'Historique
                        </option>
                    </select>
                </div>

                <!-- Total Summary -->
                <div class="form-group" style="margin-left: auto;">
                    <label>Total Travaille</label>
                    <div style="font-size: 1.3rem; font-weight: 700; color: var(--primary);">
                        <?php echo minutes_to_hours($total_minutes); ?>
                    </div>
                </div>
            </div>

            <!-- ================================================
                 ATTENDANCE TABLE
                 ================================================ -->
            <div class="card">
                <div class="card-header">
                    <h2>Historique de Pointage</h2>
                    <span class="text-muted"><?php echo count($history); ?> enregistrement(s)</span>
                </div>

                <div class="table-container">
                    <?php if (empty($history)): ?>
                        <!-- No records found -->
                        <div class="empty-state">
                            <div class="empty-icon">&#128197;</div>
                            <p>Aucun enregistrement pour cette periode.</p>
                        </div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Heure Entree</th>
                                    <th>Heure Sortie</th>
                                    <th>Duree</th>
                                    <th>Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($history as $record): ?>
                                    <tr>
                                        <!-- Date -->
                                        <td>
                                            <strong><?php echo format_date_fr($record['date']); ?></strong>
                                        </td>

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

                                        <!-- Status Badge -->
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
