<?php
/**
 * ============================================================
 * EMPLOYEE MANAGEMENT (admin/employes.php)
 * ============================================================
 * Admin page to manage employees:
 * - View all employees in a table
 * - Add new employee (creates Supabase Auth user + profile)
 * - Edit employee info (name, position, role)
 * - Activate / Deactivate accounts
 *
 * SECURITY:
 * - Only admins can access this page
 * - All inputs are sanitized
 * - Blocked accounts cannot log in
 * ============================================================
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// SECURITY: Admin only
require_admin();

// -----------------------------------------------
// Handle Form Actions (POST requests)
// -----------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ---- ACTION: Add New Employee ----
    if (isset($_POST['add_employee'])) {
        $nom = sanitize($_POST['nom'] ?? '');
        $prenom = sanitize($_POST['prenom'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $poste = sanitize($_POST['poste'] ?? '');
        $role = sanitize($_POST['role'] ?? 'employe');

        // Validate inputs
        if (empty($nom) || empty($prenom) || empty($email) || empty($password)) {
            set_flash('error', 'Veuillez remplir tous les champs obligatoires.');
        } elseif (!is_valid_email($email)) {
            set_flash('error', 'Email invalide.');
        } elseif (strlen($password) < 6) {
            set_flash('error', 'Le mot de passe doit contenir au moins 6 caracteres.');
        } elseif (!in_array($role, ['admin', 'employe'])) {
            set_flash('error', 'Role invalide.');
        } else {
            // Step 1: Create user in Supabase Auth
            $auth_result = supabase_create_user($email, $password);

            if (isset($auth_result['id'])) {
                // Step 2: Create employee profile in our table
                $profile_result = supabase_insert('employes', [
                    'user_id' => $auth_result['id'],
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'poste' => $poste,
                    'role' => $role,
                    'actif' => true
                ]);

                if (isset($profile_result['error'])) {
                    set_flash('error', 'Utilisateur cree mais erreur profil: ' . $profile_result['error']);
                } else {
                    set_flash('success', 'Employe "' . $prenom . ' ' . $nom . '" ajoute avec succes !');
                }
            } else {
                $error_msg = $auth_result['msg'] ?? $auth_result['error_description'] ?? $auth_result['message'] ?? 'Erreur inconnue';
                set_flash('error', 'Erreur creation utilisateur: ' . $error_msg);
            }
        }

        header('Location: employes.php');
        exit;
    }

    // ---- ACTION: Edit Employee ----
    if (isset($_POST['edit_employee'])) {
        $id = sanitize($_POST['employe_id'] ?? '');
        $nom = sanitize($_POST['nom'] ?? '');
        $prenom = sanitize($_POST['prenom'] ?? '');
        $poste = sanitize($_POST['poste'] ?? '');
        $role = sanitize($_POST['role'] ?? 'employe');

        if (empty($id) || empty($nom) || empty($prenom)) {
            set_flash('error', 'Veuillez remplir tous les champs obligatoires.');
        } elseif (!in_array($role, ['admin', 'employe'])) {
            set_flash('error', 'Role invalide.');
        } else {
            $result = supabase_update('employes', 'id=eq.' . $id, [
                'nom' => $nom,
                'prenom' => $prenom,
                'poste' => $poste,
                'role' => $role
            ]);

            if (isset($result['error'])) {
                set_flash('error', 'Erreur lors de la modification.');
            } else {
                set_flash('success', 'Employe modifie avec succes !');
            }
        }

        header('Location: employes.php');
        exit;
    }

    // ---- ACTION: Toggle Active Status ----
    if (isset($_POST['toggle_status'])) {
        $id = sanitize($_POST['employe_id'] ?? '');
        $new_status = ($_POST['new_status'] === 'true');

        $result = supabase_update('employes', 'id=eq.' . $id, [
            'actif' => $new_status
        ]);

        if (isset($result['error'])) {
            set_flash('error', 'Erreur lors du changement de statut.');
        } else {
            $status_text = $new_status ? 'active' : 'desactive';
            set_flash('success', 'Compte ' . $status_text . ' avec succes !');
        }

        header('Location: employes.php');
        exit;
    }
}

// -----------------------------------------------
// Fetch All Employees
// -----------------------------------------------
$employes = get_all_employes();
if (isset($employes['error'])) {
    $employes = [];
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Employes - Admin</title>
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
                <a href="employes.php" class="active">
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

        <!-- MAIN CONTENT -->
        <main class="main-content">
            <div class="page-header d-flex justify-between align-center flex-wrap gap-2">
                <div>
                    <h1>&#128101; Gestion des Employes</h1>
                    <p>Ajoutez, modifiez et gerez les comptes employes</p>
                </div>
                <!-- Add Employee Button (opens modal) -->
                <button class="btn btn-primary" data-modal="add-modal">
                    + Ajouter un Employe
                </button>
            </div>

            <!-- Flash Message -->
            <?php if ($flash): ?>
                <div class="alert alert-<?php echo $flash['type']; ?>">
                    <?php echo $flash['type'] === 'success' ? '&#10004;' : '&#10060;'; ?>
                    <?php echo htmlspecialchars($flash['message']); ?>
                </div>
            <?php endif; ?>

            <!-- ================================================
                 EMPLOYEES TABLE
                 ================================================ -->
            <div class="card">
                <div class="card-header">
                    <h2>Liste des Employes</h2>
                    <span class="text-muted"><?php echo count($employes); ?> employe(s)</span>
                </div>

                <div class="table-container">
                    <?php if (empty($employes)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">&#128101;</div>
                            <p>Aucun employe enregistre. Cliquez sur "Ajouter" pour commencer.</p>
                        </div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Nom Complet</th>
                                    <th>Poste</th>
                                    <th>Role</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($employes as $emp): ?>
                                    <tr>
                                        <!-- Name -->
                                        <td>
                                            <strong><?php echo htmlspecialchars($emp['prenom'] . ' ' . $emp['nom']); ?></strong>
                                        </td>

                                        <!-- Position -->
                                        <td><?php echo htmlspecialchars($emp['poste'] ?? '-'); ?></td>

                                        <!-- Role Badge -->
                                        <td>
                                            <?php if ($emp['role'] === 'admin'): ?>
                                                <span class="status-badge" style="background: #EEF2FF; color: #6C63FF;">
                                                    Admin
                                                </span>
                                            <?php else: ?>
                                                <span class="status-badge" style="background: #F3F4F6; color: #374151;">
                                                    Employe
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Active/Inactive Status -->
                                        <td>
                                            <?php if ($emp['actif']): ?>
                                                <span class="status-badge present">
                                                    <span class="status-dot green"></span> Actif
                                                </span>
                                            <?php else: ?>
                                                <span class="status-badge inactive">
                                                    <span class="status-dot gray"></span> Inactif
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Action Buttons -->
                                        <td>
                                            <div class="d-flex gap-1">
                                                <!-- Edit Button -->
                                                <button class="btn btn-outline btn-sm"
                                                        onclick="openEditModal(
                                                            '<?php echo $emp['id']; ?>',
                                                            '<?php echo htmlspecialchars($emp['nom'], ENT_QUOTES); ?>',
                                                            '<?php echo htmlspecialchars($emp['prenom'], ENT_QUOTES); ?>',
                                                            '<?php echo htmlspecialchars($emp['poste'] ?? '', ENT_QUOTES); ?>',
                                                            '<?php echo $emp['role']; ?>'
                                                        )">
                                                    Modifier
                                                </button>

                                                <!-- Activate/Deactivate -->
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="employe_id" value="<?php echo $emp['id']; ?>">
                                                    <input type="hidden" name="new_status" value="<?php echo $emp['actif'] ? 'false' : 'true'; ?>">
                                                    <?php if ($emp['actif']): ?>
                                                        <button type="submit" name="toggle_status"
                                                                class="btn btn-danger btn-sm"
                                                                onclick="return confirmAction('Desactiver ce compte ?')">
                                                            Desactiver
                                                        </button>
                                                    <?php else: ?>
                                                        <button type="submit" name="toggle_status"
                                                                class="btn btn-success btn-sm">
                                                            Activer
                                                        </button>
                                                    <?php endif; ?>
                                                </form>
                                            </div>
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

    <!-- ================================================
         MODAL: Add New Employee
         ================================================ -->
    <div id="add-modal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h2>Ajouter un Employe</h2>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <!-- First Name -->
                    <div class="form-group">
                        <label>Prenom *</label>
                        <input type="text" name="prenom" class="form-control" 
                               placeholder="Ex: Jean" required>
                    </div>

                    <!-- Last Name -->
                    <div class="form-group">
                        <label>Nom *</label>
                        <input type="text" name="nom" class="form-control" 
                               placeholder="Ex: Dupont" required>
                    </div>

                    <!-- Email -->
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" class="form-control" 
                               placeholder="Ex: jean@example.com" required>
                    </div>

                    <!-- Password -->
                    <div class="form-group">
                        <label>Mot de Passe * (min 6 caracteres)</label>
                        <input type="password" name="password" class="form-control" 
                               placeholder="Mot de passe temporaire" minlength="6" required>
                    </div>

                    <!-- Position -->
                    <div class="form-group">
                        <label>Poste</label>
                        <input type="text" name="poste" class="form-control" 
                               placeholder="Ex: Developpeur, Designer, Manager...">
                    </div>

                    <!-- Role -->
                    <div class="form-group">
                        <label>Role *</label>
                        <select name="role" class="form-control" required>
                            <option value="employe">Employe</option>
                            <option value="admin">Administrateur</option>
                        </select>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline btn-sm" data-close-modal>Annuler</button>
                    <button type="submit" name="add_employee" class="btn btn-primary btn-sm">
                        Ajouter l'Employe
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================================================
         MODAL: Edit Employee
         ================================================ -->
    <div id="edit-modal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h2>Modifier l'Employe</h2>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="employe_id" id="edit-id">
                <div class="modal-body">
                    <!-- First Name -->
                    <div class="form-group">
                        <label>Prenom *</label>
                        <input type="text" name="prenom" id="edit-prenom" class="form-control" required>
                    </div>

                    <!-- Last Name -->
                    <div class="form-group">
                        <label>Nom *</label>
                        <input type="text" name="nom" id="edit-nom" class="form-control" required>
                    </div>

                    <!-- Position -->
                    <div class="form-group">
                        <label>Poste</label>
                        <input type="text" name="poste" id="edit-poste" class="form-control">
                    </div>

                    <!-- Role -->
                    <div class="form-group">
                        <label>Role *</label>
                        <select name="role" id="edit-role" class="form-control" required>
                            <option value="employe">Employe</option>
                            <option value="admin">Administrateur</option>
                        </select>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline btn-sm" data-close-modal>Annuler</button>
                    <button type="submit" name="edit_employee" class="btn btn-primary btn-sm">
                        Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="../assets/js/app.js"></script>
    <script>
        /**
         * Open the edit modal and fill in the employee's current data
         * Called when clicking "Modifier" button on a row
         */
        function openEditModal(id, nom, prenom, poste, role) {
            document.getElementById('edit-id').value = id;
            document.getElementById('edit-nom').value = nom;
            document.getElementById('edit-prenom').value = prenom;
            document.getElementById('edit-poste').value = poste;
            document.getElementById('edit-role').value = role;

            // Show the modal
            document.getElementById('edit-modal').classList.add('active');
        }
    </script>
</body>
</html>
