<?php
session_start();
require_once '../../inc/fonction.php';
$con = connect();

if (!estAdmin()) {
    die("Accès refusé. Vous devez être administrateur.");
}

$idRoleVendeur = obtenirIdRoleVendeur();
$idUser = (int) ($_GET['id'] ?? 0);

$res = mysqli_query($con, "SELECT u.* FROM utilisateur u WHERE u.idUtilisateur = $idUser AND u.idRole = $idRoleVendeur");
$vendeur = $res ? mysqli_fetch_assoc($res) : null;
if (!$vendeur) {
    die("Vendeur introuvable.");
}

// ---- Actions POST ----
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';

    if ($action === 'valider') {
        mysqli_query($con, "UPDATE utilisateur SET statutVendeur = 'ACTIF' WHERE idUtilisateur = $idUser");
    }
    if ($action === 'suspendre') {
        mysqli_query($con, "UPDATE utilisateur SET statutVendeur = 'SUSPENDU' WHERE idUtilisateur = $idUser");
    }
    if ($action === 'reactiver') {
        mysqli_query($con, "UPDATE utilisateur SET statutVendeur = 'ACTIF' WHERE idUtilisateur = $idUser");
    }
    if ($action === 'toggle_produit') {
        $idProduit = (int) ($_POST['idProduit'] ?? 0);
        mysqli_query($con, "UPDATE produit SET actif = 1 - actif WHERE idProduit = $idProduit AND idVendeur = $idUser");
    }
    header('Location: gerer_vendeur.php?id=' . $idUser);
    exit;
}

$produits = mysqli_query($con, "SELECT * FROM produit WHERE idVendeur = $idUser ORDER BY dateCreation DESC");
$stats = getStatsVendeur($con, $idUser);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin | Gérer le vendeur</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/admin.css'); ?>">
    <style>
        .statut-enattente { background: #fef9e7; color: #f39c12; }
        .statut-actif { background: #e8f8f5; color: #27ae60; }
        .statut-suspendu { background: #fadbd8; color: #e74c3c; }
        .stat-box { border-top-color: #e74c3c; }
    </style>
</head>
<body>

    <?php include('../../inc/admin_sidebar.php'); ?>

    <div class="content">
        <a href="gestion_vendeurs.php" style="color:#e74c3c;text-decoration:none;font-weight:700;">&larr; Retour aux vendeurs</a>
        <h1>Gérer : <?php echo htmlspecialchars($vendeur['nom']); ?></h1>

        <div class="table-container">
            <h2>Informations du compte vendeur</h2>
            <table>
                <tbody>
                    <tr>
                        <td style="width:220px;"><strong>Statut</strong></td>
                        <td>
                            <?php if ($vendeur['statutVendeur'] === 'ACTIF'): ?>
                                <span class="badge statut-actif">Actif</span>
                            <?php elseif ($vendeur['statutVendeur'] === 'SUSPENDU'): ?>
                                <span class="badge statut-suspendu">Suspendu</span>
                            <?php else: ?>
                                <span class="badge statut-enattente">En attente de validation</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Email</strong></td>
                        <td><?php echo htmlspecialchars($vendeur['email']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Téléphone</strong></td>
                        <td><?php echo htmlspecialchars($vendeur['telephone'] ?: '—'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Boutique</strong></td>
                        <td>
                            <strong><?php echo htmlspecialchars($vendeur['boutiqueNom'] ?: '—'); ?></strong><br>
                            <small><?php echo htmlspecialchars($vendeur['boutiqueDescription'] ?: ''); ?></small><br>
                            <small><?php echo htmlspecialchars($vendeur['boutiqueAdresse'] ?: ''); ?></small>
                        </td>
                    </tr>
                </tbody>
            </table>

            <div style="margin-top:16px;display:flex;gap:8px;flex-wrap:wrap;">
                <?php if ($vendeur['statutVendeur'] === 'EN_ATTENTE'): ?>
                    <form method="POST">
                        <button type="submit" name="action" value="valider" class="btn-update">Valider ce vendeur</button>
                    </form>
                <?php endif; ?>
                <?php if ($vendeur['statutVendeur'] === 'ACTIF'): ?>
                    <form method="POST" onsubmit="return confirm('Suspendre ce compte vendeur ?');">
                        <button type="submit" name="action" value="suspendre" class="btn-update" style="background:#e67e22;">Suspendre</button>
                    </form>
                <?php endif; ?>
                <?php if ($vendeur['statutVendeur'] === 'SUSPENDU'): ?>
                    <form method="POST">
                        <button type="submit" name="action" value="reactiver" class="btn-update" style="background:#27ae60;">Réactiver</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="table-container">
            <h2>Statistiques</h2>
            <p>
                <strong><?php echo $stats['produits']; ?></strong> produits ·
                <strong><?php echo $stats['commandes']; ?></strong> commandes ·
                <strong><?php echo number_format($stats['ventes'], 0, ',', ' '); ?> Ar</strong> de ventes
            </p>
        </div>

        <div class="table-container">
            <h2>Produits du vendeur</h2>
            <table>
                <thead>
                    <tr>
                        <th>Produit</th>
                        <th>Prix</th>
                        <th>Stock</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($produits && mysqli_num_rows($produits) > 0): ?>
                        <?php while ($p = mysqli_fetch_assoc($produits)): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($p['libelle']); ?></strong></td>
                                <td><?php echo number_format((float) $p['prix'], 0, ',', ' '); ?> Ar</td>
                                <td><?php echo (int) $p['stock']; ?></td>
                                <td>
                                    <?php if ((int) $p['actif']): ?>
                                        <span class="badge statut-actif">En vente</span>
                                    <?php else: ?>
                                        <span class="badge statut-suspendu">Retiré</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="toggle_produit">
                                        <input type="hidden" name="idProduit" value="<?php echo $p['idProduit']; ?>">
                                        <button type="submit" class="btn-outline"><?php echo (int) $p['actif'] ? 'Retirer' : 'Remettre en vente'; ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center;color:#999;">Ce vendeur n'a aucun produit.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>