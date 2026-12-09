<?php
session_start();
require_once '../../inc/fonction.php';
$con = connect();

if (!estVendeurConnecte()) {
    die("Accès refusé.");
}
if (getStatutVendeur($con, (int) $_SESSION['id_utilisateur']) !== 'ACTIF') {
    die("Compte vendeur non actif.");
}

$idVendeur = (int) $_SESSION['id_utilisateur'];

// ---- Mise à jour du stock ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'maj_stock') {
    $idProduit = (int) ($_POST['idProduit'] ?? 0);
    $nouveauStock = (int) ($_POST['stock'] ?? -1);
    if (produitAppartientAVendeur($con, $idProduit, $idVendeur)) {
        if ($nouveauStock >= 0) {
            mysqli_query($con, "UPDATE produit SET stock = $nouveauStock WHERE idProduit = $idProduit AND idVendeur = $idVendeur");
            flash('Stock mis à jour.', 'success');
        } else {
            flash('Valeur de stock invalide.', 'error');
        }
    } else {
        flash('Produit introuvable ou non autorisé.', 'error');
    }
    header('Location: stocks.php');
    exit;
}

$produits = getProduitsVendeur($con, $idVendeur);
$stockFaible = [];
$res = mysqli_query($con, "SELECT * FROM produit WHERE idVendeur = $idVendeur AND stock <= 5 AND actif = 1 ORDER BY stock ASC");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $stockFaible[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stocks | Espace vendeur</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/vendeur.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('css/toast.css'); ?>">
</head>
<body>

    <?php include('../../inc/vendeur_sidebar.php'); ?>

    <div class="content">
        <h1><i class="fas fa-warehouse"></i> Gestion des stocks</h1>

        <div class="table-container">
            <h2>Alertes stock faible (≤ 5 unités)</h2>
            <?php if (!empty($stockFaible)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Produit</th>
                            <th>Stock actuel</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stockFaible as $p): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($p['libelle']); ?></strong></td>
                                <td><?php echo (int) $p['stock']; ?></td>
                                <td>
                                    <?php if ((int) $p['stock'] === 0): ?>
                                        <span class="stock-badge stock-low">Rupture de stock</span>
                                    <?php else: ?>
                                        <span class="stock-badge stock-low">Stock faible</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color:#999;">Aucune alerte : tous vos produits en vente ont un stock suffisant.</p>
            <?php endif; ?>
        </div>

        <div class="table-container">
            <h2>Tous mes stocks</h2>
            <?php if ($produits && mysqli_num_rows($produits) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Produit</th>
                            <th>Stock actuel</th>
                            <th>Nouveau stock</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($p = mysqli_fetch_assoc($produits)): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($p['libelle']); ?></strong>
                                    <?php if (!$p['actif']): ?>
                                        <span class="badge badge-inactif">Retiré</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo (int) $p['stock']; ?></td>
                                <td>
                                    <form method="POST" style="display:flex;gap:6px;">
                                        <input type="hidden" name="action" value="maj_stock">
                                        <input type="hidden" name="idProduit" value="<?php echo $p['idProduit']; ?>">
                                        <input type="number" name="stock" min="0" value="<?php echo (int) $p['stock']; ?>"
                                               style="width:90px;padding:7px;border:1px solid #d7dbe0;border-radius:6px;">
                                        <button type="submit" class="btn-update">MAJ</button>
                                    </form>
                                </td>
                                <td>
                                    <?php if ((int) $p['stock'] === 0): ?>
                                        <span class="stock-badge stock-low">Rupture</span>
                                    <?php elseif ((int) $p['stock'] <= 5): ?>
                                        <span class="stock-badge stock-low">Faible</span>
                                    <?php else: ?>
                                        <span class="stock-badge stock-ok">OK</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color:#999;">Aucun produit. Ajoutez d'abord des produits.</p>
            <?php endif; ?>
        </div>
    </div>

    <?php afficherFlash(); ?>
    <?php afficherFlash(); ?>
    <script src="<?php echo url('inc/toast.js'); ?>"></script>
</body>
</html>