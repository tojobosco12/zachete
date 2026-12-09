<?php
session_start();
require_once '../../inc/fonction.php';
$con = connect();

if (!estAdmin()) {
    die("Accès refusé. Vous devez être administrateur.");
}

$idRoleVendeur = obtenirIdRoleVendeur();
$idRoleClient = (int) getRoleIdByLibelle('client');

// ---- Actions POST ----
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $idUser = intval($_POST['id_utilisateur'] ?? 0);

    // --- Accepter une demande (client -> vendeur) ---
    if (isset($_POST['accepter_demande'])) {
        mysqli_query($con, "UPDATE utilisateur SET idRole = $idRoleVendeur, statutVendeur = 'ACTIF' WHERE idUtilisateur = $idUser AND idRole = $idRoleClient");
    }
    // --- Refuser une demande ---
    if (isset($_POST['refuser_demande'])) {
        $motif = mysqli_real_escape_string($con, trim($_POST['motif_refus'] ?? ''));
        if ($motif === '') {
            $motif = 'Non spécifié';
        }
        mysqli_query($con, "UPDATE utilisateur SET statutVendeur = 'REFUSE', motifRefus = '$motif' WHERE idUtilisateur = $idUser AND idRole = $idRoleClient");
    }
    // --- Valider un vendeur existant ---
    if (isset($_POST['valider_vendeur'])) {
        mysqli_query($con, "UPDATE utilisateur SET statutVendeur = 'ACTIF' WHERE idUtilisateur = $idUser AND idRole = $idRoleVendeur");
    }
    if (isset($_POST['suspendre_vendeur'])) {
        mysqli_query($con, "UPDATE utilisateur SET statutVendeur = 'SUSPENDU' WHERE idUtilisateur = $idUser AND idRole = $idRoleVendeur");
    }
    if (isset($_POST['reactiver_vendeur'])) {
        mysqli_query($con, "UPDATE utilisateur SET statutVendeur = 'ACTIF' WHERE idUtilisateur = $idUser AND idRole = $idRoleVendeur");
    }
    if (isset($_POST['retrograder'])) {
        mysqli_query($con, "UPDATE produit SET actif = 0 WHERE idVendeur = $idUser");
        mysqli_query($con, "UPDATE utilisateur SET idRole = $idRoleClient, statutVendeur = NULL WHERE idUtilisateur = $idUser");
    }
    header('Location: gestion_vendeurs.php');
    exit;
}

$vendeurs = mysqli_query($con, "SELECT u.* FROM utilisateur u WHERE u.idRole = $idRoleVendeur ORDER BY u.nom ASC");
$demandes = mysqli_query($con, "SELECT u.* FROM utilisateur u WHERE u.idRole = $idRoleClient AND u.statutVendeur = 'EN_ATTENTE' ORDER BY u.dateCreation DESC");
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $idUser = intval($_POST['id_utilisateur'] ?? 0);

    if (isset($_POST['valider_vendeur'])) {
        mysqli_query($con, "UPDATE utilisateur SET statutVendeur = 'ACTIF' WHERE idUtilisateur = $idUser AND idRole = $idRoleVendeur");
    }
    if (isset($_POST['suspendre_vendeur'])) {
        mysqli_query($con, "UPDATE utilisateur SET statutVendeur = 'SUSPENDU' WHERE idUtilisateur = $idUser AND idRole = $idRoleVendeur");
    }
    if (isset($_POST['reactiver_vendeur'])) {
        mysqli_query($con, "UPDATE utilisateur SET statutVendeur = 'ACTIF' WHERE idUtilisateur = $idUser AND idRole = $idRoleVendeur");
    }
    if (isset($_POST['retrograder'])) {
        mysqli_query($con, "UPDATE produit SET actif = 0 WHERE idVendeur = $idUser");
        mysqli_query($con, "UPDATE utilisateur SET idRole = " . (int) getRoleIdByLibelle('client') . ", statutVendeur = NULL WHERE idUtilisateur = $idUser");
    }
    header('Location: gestion_vendeurs.php');
    exit;
}

$vendeurs = mysqli_query($con, "SELECT u.* FROM utilisateur u WHERE u.idRole = $idRoleVendeur ORDER BY u.nom ASC");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin | Gestion des Vendeurs</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/admin.css'); ?>">
    <style>
        .statut-enattente { background: #fef9e7; color: #f39c12; }
        .statut-actif { background: #e8f8f5; color: #27ae60; }
        .statut-suspendu { background: #fadbd8; color: #e74c3c; }
    </style>
</head>
<body>

    <?php include('../../inc/admin_sidebar.php'); ?>

    <div class="content">
        <h1>Gestion des Vendeurs</h1>

        <!-- Demandes en attente (clients qui veulent devenir vendeurs) -->
        <div class="table-container">
            <h2>Demandes en attente</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Candidat</th>
                        <th>Boutique</th>
                        <th>Type produits</th>
                        <th>Date demande</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($demandes && mysqli_num_rows($demandes) > 0): ?>
                        <?php while ($d = mysqli_fetch_assoc($demandes)): ?>
                            <tr>
                                <td>#<?php echo $d['idUtilisateur']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($d['nom']); ?></strong><br>
                                    <small><?php echo htmlspecialchars($d['email']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($d['boutiqueNom'] ?: '—'); ?></td>
                                <td><?php echo htmlspecialchars($d['typeProduits'] ?: '—'); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($d['dateCreation'])); ?></td>
                                <td>
                                    <a href="voir_demande_vendeur.php?id=<?php echo $d['idUtilisateur']; ?>" class="btn-outline">Voir la demande</a>
                                    <form method="POST" style="display:inline-block;">
                                        <input type="hidden" name="id_utilisateur" value="<?php echo $d['idUtilisateur']; ?>">
                                        <button type="submit" name="accepter_demande" class="btn-outline green" onclick="return confirm('Accepter cette demande ? Le compte deviendra vendeur actif.');">Accepter</button>
                                    </form>
                                    <form method="POST" style="display:inline-block;" onsubmit="return confirm('Refuser cette demande ?');">
                                        <input type="hidden" name="id_utilisateur" value="<?php echo $d['idUtilisateur']; ?>">
                                        <input type="hidden" name="motif_refus" value="">
                                        <button type="submit" name="refuser_demande" class="btn-outline red">Refuser</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align:center;color:#999;">Aucune demande en attente.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="table-container">
            <h2>Comptes vendeurs</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Vendeur</th>
                        <th>Boutique</th>
                        <th>Produits</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($vendeurs && mysqli_num_rows($vendeurs) > 0): ?>
                        <?php while ($v = mysqli_fetch_assoc($vendeurs)): ?>
                            <?php
                                $resP = mysqli_query($con, "SELECT COUNT(*) AS nb FROM produit WHERE idVendeur = " . (int) $v['idUtilisateur']);
                                $nbProduits = $resP ? (int) mysqli_fetch_assoc($resP)['nb'] : 0;
                            ?>
                            <tr>
                                <td>#<?php echo $v['idUtilisateur']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($v['nom']); ?></strong><br>
                                    <small><?php echo htmlspecialchars($v['email']); ?></small>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($v['boutiqueNom'] ?: '—'); ?><br>
                                    <?php if (!empty($v['boutiqueAdresse'])): ?>
                                        <small><?php echo htmlspecialchars($v['boutiqueAdresse']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $nbProduits; ?></td>
                                <td>
                                    <?php if ($v['statutVendeur'] === 'ACTIF'): ?>
                                        <span class="badge statut-actif">Actif</span>
                                    <?php elseif ($v['statutVendeur'] === 'SUSPENDU'): ?>
                                        <span class="badge statut-suspendu">Suspendu</span>
                                    <?php else: ?>
                                        <span class="badge statut-enattente">En attente</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="gerer_vendeur.php?id=<?php echo $v['idUtilisateur']; ?>" class="btn-outline">Gérer</a>
                                    <?php if ($v['statutVendeur'] === 'EN_ATTENTE'): ?>
                                        <form method="POST" style="display:inline-block;">
                                            <input type="hidden" name="id_utilisateur" value="<?php echo $v['idUtilisateur']; ?>">
                                            <button type="submit" name="valider_vendeur" class="btn-outline green">Valider</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($v['statutVendeur'] === 'ACTIF'): ?>
                                        <form method="POST" style="display:inline-block;" onsubmit="return confirm('Suspendre ce compte vendeur ?');">
                                            <input type="hidden" name="id_utilisateur" value="<?php echo $v['idUtilisateur']; ?>">
                                            <button type="submit" name="suspendre_vendeur" class="btn-outline orange">Suspendre</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($v['statutVendeur'] === 'SUSPENDU'): ?>
                                        <form method="POST" style="display:inline-block;">
                                            <input type="hidden" name="id_utilisateur" value="<?php echo $v['idUtilisateur']; ?>">
                                            <button type="submit" name="reactiver_vendeur" class="btn-outline green">Réactiver</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="POST" style="display:inline-block;" onsubmit="return confirm('Rétrograder ce vendeur en client ? Ses produits seront retirés de la vente.');">
                                        <input type="hidden" name="id_utilisateur" value="<?php echo $v['idUtilisateur']; ?>">
                                        <button type="submit" name="retrograder" class="btn-outline red">Rétrograder</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align:center;color:#999;">Aucun vendeur enregistré.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>