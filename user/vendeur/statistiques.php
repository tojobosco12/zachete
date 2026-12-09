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

$stats = getStatsVendeur($con, $idVendeur);
$ventesProduits = getVentesParProduitVendeur($con, $idVendeur, 10);

// Dernières commandes
$commandes = getCommandesVendeur($con, $idVendeur);
$dernieresCommandes = array_slice($commandes, 0, 8);

// Préparer les données du graphique (labels et valeurs) côté serveur
$labels = [];
$valeurs = [];
$maxCa = 0;
foreach ($ventesProduits as $vp) {
    $labels[] = mb_substr($vp['libelle'], 0, 18);
    $valeurs[] = round((float) $vp['ca']);
    $maxCa = max($maxCa, (float) $vp['ca']);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques | Espace vendeur</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/vendeur.css'); ?>">
</head>
<body>

    <?php include('../../inc/vendeur_sidebar.php'); ?>

    <div class="content">
        <h1><i class="fas fa-chart-line"></i> Statistiques</h1>

        <div class="stats-grid">
            <div class="stat-box">
                <i class="fas fa-coins stat-icon"></i>
                <div class="stat-label">Chiffre d'affaires</div>
                <div class="stat-value"><?php echo number_format($stats['ventes'], 0, ',', ' '); ?> Ar</div>
                <div class="stat-sub"><?php echo $stats['ventes_count']; ?> article(s) vendu(s)</div>
            </div>
            <div class="stat-box">
                <i class="fas fa-bag-shopping stat-icon"></i>
                <div class="stat-label">Commandes</div>
                <div class="stat-value"><?php echo $stats['commandes']; ?></div>
                <div class="stat-sub">avec vos produits</div>
            </div>
            <div class="stat-box">
                <i class="fas fa-box stat-icon"></i>
                <div class="stat-label">Produits actifs</div>
                <div class="stat-value"><?php echo $stats['produits_actifs']; ?></div>
                <div class="stat-sub">sur <?php echo $stats['produits']; ?> au total</div>
            </div>
            <div class="stat-box">
                <i class="fas fa-exclamation-triangle stat-icon"></i>
                <div class="stat-label">Stock faible</div>
                <div class="stat-value"><?php echo $stats['stock_faible']; ?></div>
                <div class="stat-sub">≤ 5 unités</div>
            </div>
        </div>

        <div class="chart-container">
            <h2>Chiffre d'affaires par produit</h2>
            <?php if (!empty($ventesProduits)): ?>
                <div style="display:flex;align-items:flex-end;gap:14px;height:220px;padding-top:20px;">
                    <?php foreach ($ventesProduits as $index => $vp): ?>
                        <?php $hauteur = $maxCa > 0 ? max(6, round(180 * (float) $vp['ca'] / $maxCa)) : 6; ?>
                        <div style="display:flex;flex-direction:column;justify-content:flex-end;align-items:center;flex:1;min-width:0;">
                            <div style="font-weight:700;font-size:12px;color:#ff4757;margin-bottom:4px;">
                                <?php echo number_format((float) $vp['ca'], 0, ',', ' '); ?>
                            </div>
                            <div style="width:80%;max-width:70px;height:<?php echo $hauteur; ?>px;background:linear-gradient(180deg,#ff4757,#ff6b81);border-radius:8px 8px 0 0;"></div>
                            <div style="font-size:11px;color:#7f8c8d;margin-top:8px;text-align:center;word-break:break-word;">
                                <?php echo htmlspecialchars($labels[$index] ?? $vp['libelle']); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p style="color:#999;font-size:12px;margin-top:10px;">Montants en Ariary (Ar).</p>
            <?php else: ?>
                <p style="color:#999;">Aucune vente enregistrée pour le moment.</p>
            <?php endif; ?>
        </div>

        <div class="table-container" style="margin-top:26px;">
            <h2>Dernières commandes</h2>
            <?php if (!empty($dernieresCommandes)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Commande</th>
                            <th>Client</th>
                            <th>Date</th>
                            <th>Total (vos produits)</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dernieresCommandes as $cmd): ?>
                            <tr>
                                <td><strong>#<?php echo $cmd['idCommande']; ?></strong></td>
                                <td><?php echo htmlspecialchars($cmd['nom_client'] ?? ''); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($cmd['dateCommande'])); ?></td>
                                <td><?php echo number_format((float) $cmd['total_vendeur'], 0, ',', ' '); ?> Ar</td>
                                <td>
                                    <span class="badge badge-<?php echo $cmd['statut']; ?>"><?php echo $cmd['statut']; ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color:#999;">Aucune commande pour le moment.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>