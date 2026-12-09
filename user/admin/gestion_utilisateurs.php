<?php
session_start();
require_once '../../inc/fonction.php';
$con = connect();

// Sécurité : seuls les admins ont accès
if (!estAdmin()) {
    die("Accès refusé. Vous devez être administrateur.");
}

$idAdminConnecte = (int) $_SESSION['id_utilisateur'];
$idRoleVendeur = obtenirIdRoleVendeur();
$idRoleAdmin = obtenirIdRoleAdmin();
$message = "";

// ==========================================
// ACTION : SUPPRIMER UN UTILISATEUR
// ==========================================
if (isset($_GET['action']) && $_GET['action'] == 'supprimer' && isset($_GET['id'])) {
    $idSub = intval($_GET['id']);
    if ($idSub == $idAdminConnecte) {
        $message = "<p class='error'>Action impossible : Vous ne pouvez pas supprimer votre propre compte admin connecté.</p>";
    } else {
        // Désassocier ses produits (on conserve la plateforme intacte)
        mysqli_query($con, "UPDATE produit SET idVendeur = NULL WHERE idVendeur = $idSub");
        $sqlDelete = "DELETE FROM utilisateur WHERE idUtilisateur = $idSub";
        if (mysqli_query($con, $sqlDelete)) {
            $message = "<p class='success'>L'utilisateur a été supprimé avec succès.</p>";
        } else {
            $message = "<p class='error'>Erreur lors de la suppression : " . mysqli_error($con) . "</p>";
        }
    }
}

// ==========================================
// ACTIONS POST : RÔLE / STATUT VENDEUR
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $idUser = intval($_POST['id_utilisateur'] ?? 0);

    // --- Promouvoir un client en vendeur (en attente de validation) ---
    if (isset($_POST['promouvoir'])) {
        if ($idUser == $idAdminConnecte) {
            $message = "<p class='error'>Action impossible : Vous ne pouvez pas modifier votre propre compte.</p>";
        } else {
            mysqli_query($con, "UPDATE utilisateur SET idRole = $idRoleVendeur, statutVendeur = 'EN_ATTENTE' WHERE idUtilisateur = $idUser");
            $message = "<p class='success'>L'utilisateur est désormais vendeur (en attente de validation).</p>";
        }
    }

    // --- Rétrograder un vendeur en client (désactive ses produits) ---
    if (isset($_POST['retrograder'])) {
        if ($idUser == $idAdminConnecte) {
            $message = "<p class='error'>Action impossible : Vous ne pouvez pas modifier votre propre compte.</p>";
        } else {
            mysqli_query($con, "UPDATE produit SET actif = 0 WHERE idVendeur = $idUser");
            mysqli_query($con, "UPDATE utilisateur SET idRole = " . (int) getRoleIdByLibelle('client') . ", statutVendeur = NULL WHERE idUtilisateur = $idUser");
            $message = "<p class='success'>Ce vendeur a été rétrogradé en client. Ses produits ont été retirés de la vente.</p>";
        }
    }

    // --- Valider un vendeur (EN_ATTENTE -> ACTIF) ---
    if (isset($_POST['valider_vendeur'])) {
        mysqli_query($con, "UPDATE utilisateur SET statutVendeur = 'ACTIF' WHERE idUtilisateur = $idUser AND idRole = $idRoleVendeur");
        $message = "<p class='success'>Compte vendeur validé et activé.</p>";
    }

    // --- Suspendre / Réactiver un vendeur ---
    if (isset($_POST['suspendre_vendeur'])) {
        mysqli_query($con, "UPDATE utilisateur SET statutVendeur = 'SUSPENDU' WHERE idUtilisateur = $idUser AND idRole = $idRoleVendeur");
        $message = "<p class='success'>Compte vendeur suspendu.</p>";
    }
    if (isset($_POST['reactiver_vendeur'])) {
        mysqli_query($con, "UPDATE utilisateur SET statutVendeur = 'ACTIF' WHERE idUtilisateur = $idUser AND idRole = $idRoleVendeur");
        $message = "<p class='success'>Compte vendeur réactivé.</p>";
    }

    // --- Changement de rôle classique (client <-> admin uniquement) ---
    if (isset($_POST['changer_role'])) {
        $nouveauRole = intval($_POST['id_role']);
        if ($idUser == $idAdminConnecte && $nouveauRole != $idRoleAdmin) {
            $message = "<p class='error'>Action impossible : Vous ne pouvez pas retirer vos propres droits administrateur.</p>";
        } else {
            $sqlUpdate = "UPDATE utilisateur SET idRole = $nouveauRole WHERE idUtilisateur = $idUser";
            if (mysqli_query($con, $sqlUpdate)) {
                // Passage client <-> admin : on retire/remet le statut vendeur si nécessaire
                if ($nouveauRole == $idRoleVendeur) {
                    mysqli_query($con, "UPDATE utilisateur SET statutVendeur = 'EN_ATTENTE' WHERE idUtilisateur = $idUser");
                }
                $message = "<p class='success'>Le rôle de l'utilisateur a été mis à jour.</p>";
            } else {
                $message = "<p class='error'>Erreur lors de la mise à jour : " . mysqli_error($con) . "</p>";
            }
        }
    }
}

// ==========================================
// RÉCUPÉRATION DE TOUS LES UTILISATEURS
// ==========================================
$resultats = mysqli_query($con, "SELECT u.*, r.libelle AS nom_role FROM utilisateur u
                                 LEFT JOIN roleUtilisateur r ON u.idRole = r.idRole
                                 ORDER BY u.nom ASC");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin | Gestion des Utilisateurs</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/admin.css'); ?>">
    <style>
        .role-client { background: #eaf2f8; color: #2980b9; }
        .role-admin { background: #fce4d6; color: #d35400; }
        .role-vendeur { background: #fdeaea; color: #e74c3c; }
        .statut-enattente { background: #fef9e7; color: #f39c12; }
        .statut-actif { background: #e8f8f5; color: #27ae60; }
        .statut-suspendu { background: #fadbd8; color: #e74c3c; }
        .btn-delete { margin-left: 15px; }
    </style>
</head>
<body>

    <?php include('../../inc/admin_sidebar.php'); ?>

    <div class="content">
        <h1>Gestion des Utilisateurs</h1>

        <?php echo $message; ?>

        <div class="table-container">
            <h2>Membres enregistrés</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Genre</th>
                        <th>Rôle actuel</th>
                        <th>Statut vendeur</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($resultats) > 0): ?>
                        <?php while ($user = mysqli_fetch_assoc($resultats)): ?>
                            <?php $estVendeur = (int) $user['idRole'] === (int) $idRoleVendeur; ?>
                            <tr>
                                <td>#<?php echo $user['idUtilisateur']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($user['nom']); ?></strong>
                                    <?php if($user['idUtilisateur'] == $idAdminConnecte) echo " <small>(Moi)</small>"; ?>
                                </td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['Genre']); ?></td>
                                <td>
                                    <?php if ((int) $user['idRole'] === (int) $idRoleAdmin): ?>
                                        <span class="badge role-admin">Admin</span>
                                    <?php elseif ($estVendeur): ?>
                                        <span class="badge role-vendeur">Vendeur</span>
                                    <?php else: ?>
                                        <span class="badge role-client">Client</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($estVendeur): ?>
                                        <?php if ($user['statutVendeur'] === 'ACTIF'): ?>
                                            <span class="badge statut-actif">Actif</span>
                                        <?php elseif ($user['statutVendeur'] === 'SUSPENDU'): ?>
                                            <span class="badge statut-suspendu">Suspendu</span>
                                        <?php else: ?>
                                            <span class="badge statut-enattente">En attente</span>
                                        <?php endif; ?>
                                    <?php elseif ($user['statutVendeur'] === 'EN_ATTENTE'): ?>
                                        <span class="badge statut-enattente">En attente</span>
                                    <?php elseif ($user['statutVendeur'] === 'REFUSE'): ?>
                                        <span class="badge statut-suspendu">Refusée</span>
                                    <?php else: ?>
                                        <span style="color:#bbb;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <!-- Sélecteur de rôle Client <-> Admin -->
                                    <?php if (!$estVendeur && $user['statutVendeur'] !== 'EN_ATTENTE'): ?>
                                        <form action="" method="POST" style="display: inline-block;">
                                            <input type="hidden" name="id_utilisateur" value="<?php echo $user['idUtilisateur']; ?>">
                                            <select name="id_role" class="select-role">
                                                <option value="1" <?php if((int) $user['idRole'] === (int) getRoleIdByLibelle('client')) echo 'selected'; ?>>Client</option>
                                                <option value="<?php echo $idRoleAdmin; ?>" <?php if((int) $user['idRole'] === (int) $idRoleAdmin) echo 'selected'; ?>>Admin</option>
                                            </select>
                                            <button type="submit" name="changer_role" class="btn-update">OK</button>
                                        </form>
                                    <?php endif; ?>

                                    <!-- Client -> Vendeur (promotion manuelle) -->
                                    <?php if (!$estVendeur && (int) $user['idRole'] !== (int) $idRoleAdmin && $user['statutVendeur'] !== 'EN_ATTENTE'): ?>
                                        <form action="" method="POST" style="display:inline-block;" onsubmit="return confirm('Promouvoir cet utilisateur en vendeur ? Le compte devra être validé.');">
                                            <input type="hidden" name="id_utilisateur" value="<?php echo $user['idUtilisateur']; ?>">
                                            <button type="submit" name="promouvoir" class="btn-outline red">Promouvoir en vendeur</button>
                                        </form>
                                    <?php endif; ?>

                                    <!-- Demande en attente : lien pour voir la demande -->
                                    <?php if (!$estVendeur && $user['statutVendeur'] === 'EN_ATTENTE'): ?>
                                        <a href="voir_demande_vendeur.php?id=<?php echo $user['idUtilisateur']; ?>" class="btn-outline">Voir la demande</a>
                                    <?php endif; ?>

                                    <!-- Actions vendeur -->
                                    <?php if ($estVendeur): ?>
                                        <a href="gerer_vendeur.php?id=<?php echo $user['idUtilisateur']; ?>" class="btn-outline">Gérer</a>
                                        <?php if ($user['statutVendeur'] === 'EN_ATTENTE'): ?>
                                            <form action="" method="POST" style="display:inline-block;">
                                                <input type="hidden" name="id_utilisateur" value="<?php echo $user['idUtilisateur']; ?>">
                                                <button type="submit" name="valider_vendeur" class="btn-outline green">Valider</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($user['statutVendeur'] === 'ACTIF'): ?>
                                            <form action="" method="POST" style="display:inline-block;" onsubmit="return confirm('Suspendre ce compte vendeur ?');">
                                                <input type="hidden" name="id_utilisateur" value="<?php echo $user['idUtilisateur']; ?>">
                                                <button type="submit" name="suspendre_vendeur" class="btn-outline orange">Suspendre</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($user['statutVendeur'] === 'SUSPENDU'): ?>
                                            <form action="" method="POST" style="display:inline-block;">
                                                <input type="hidden" name="id_utilisateur" value="<?php echo $user['idUtilisateur']; ?>">
                                                <button type="submit" name="reactiver_vendeur" class="btn-outline green">Réactiver</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($user['idUtilisateur'] != $idAdminConnecte): ?>
                                            <form action="" method="POST" style="display:inline-block;" onsubmit="return confirm('Rétrograder ce vendeur en client ? Ses produits seront retirés de la vente.');">
                                                <input type="hidden" name="id_utilisateur" value="<?php echo $user['idUtilisateur']; ?>">
                                                <button type="submit" name="retrograder" class="btn-outline red">Rétrograder</button>
                                            </form>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php if($user['idUtilisateur'] != $idAdminConnecte): ?>
                                        <a href="gestion_utilisateurs.php?action=supprimer&id=<?php echo $user['idUtilisateur']; ?>"
                                           class="btn-delete"
                                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer définitivement cet utilisateur ?');">
                                            <i class="fas fa-trash-alt"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #999;">Aucun utilisateur trouvé.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>