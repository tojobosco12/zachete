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

// ---- Actions POST (statuts vendeur) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $idCommande = (int) ($_POST['idCommande'] ?? 0);

    // Une commande contient des produits d'autres vendeurs/admin : le statut
    // "global" reste géré par l'admin, le vendeur suit simplement ses lignes.
    if ($action === 'detail') {
        // simple bascule de détail, rien à écrire
    }
    if ($action === 'marquer_preparee') {
        flash('Les produits préparés seront confirmés par l\'administrateur lors de la livraison.', 'success');
    }
    if ($action === 'voir') {
        // navigation
    }
    header('Location: commandes.php?id=' . $idCommande);
    exit;
}

$commandes = getCommandesVendeur($con, $idVendeur);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes commandes | Espace vendeur</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/vendeur.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('css/toast.css'); ?>">
</head>
<body>

    <?php include('../../inc/vendeur_sidebar.php'); ?>

    <div class="content">
        <h1><i class="fas fa-bag-shopping"></i> Mes commandes</h1>
        <p style="color:#7f8c8d;">Voici les commandes qui contiennent au moins un de vos produits. Le suivi global (paiement, livraison) est géré par l'administrateur.</p>

        <?php if (empty($commandes)): ?>
            <div class="table-container" style="text-align:center;color:#999;">
                <p>Aucune commande ne contient vos produits pour le moment.</p>
            </div>
        <?php else: ?>
            <?php foreach ($commandes as $cmd): ?>
                <div class="cmd-card">
                    <div class="cmd-card-head">
                        <div>
                            <span class="cmd-num">Commande #<?php echo $cmd['idCommande']; ?></span>
                            <span class="cmd-date"><?php echo date('d/m/Y H:i', strtotime($cmd['dateCommande'])); ?></span>
                        </div>
                        <div>
                            <span class="badge badge-<?php echo $cmd['statut']; ?>"><?php echo $cmd['statut']; ?></span>
                            <?php if (!empty($cmd['statutLivraison'])): ?>
                                <span class="badge badge-<?php echo $cmd['statutLivraison']; ?>"><?php echo $cmd['statutLivraison']; ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="cmd-card-body">
                        <p style="margin-top:0;color:#4a5568;">
                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($cmd['nom_client'] ?? ''); ?>
                            <?php if (!empty($cmd['telephoneContact'])): ?>
                                &nbsp;·&nbsp; <i class="fas fa-phone"></i> <?php echo htmlspecialchars($cmd['telephoneContact']); ?>
                            <?php endif; ?>
                        </p>
                        <?php foreach ($cmd['lignes'] as $ligne): ?>
                            <div class="cmd-ligne">
                                <?php if (!empty($ligne['urlPhoto'])): ?>
                                    <img src="<?php echo url($ligne['urlPhoto']); ?>" alt="Produit">
                                <?php else: ?>
                                    <div style="width:52px;height:52px;border-radius:8px;background:#f0f0f3;"></div>
                                <?php endif; ?>
                                <div class="cmd-ligne-info">
                                    <div class="cmd-ligne-nom"><?php echo htmlspecialchars($ligne['libelle']); ?></div>
                                    <div class="cmd-ligne-meta"><?php echo (int) $ligne['quantite']; ?> × <?php echo number_format((float) $ligne['prixUnitaire'], 0, ',', ' '); ?> Ar</div>
                                </div>
                                <div class="cmd-ligne-prix"><?php echo number_format((int) $ligne['quantite'] * (float) $ligne['prixUnitaire'], 0, ',', ' '); ?> Ar</div>
                            </div>
                        <?php endforeach; ?>
                        <div class="cmd-total-vendeur">Total (vos produits) : <span><?php echo number_format((float) $cmd['total_vendeur'], 0, ',', ' '); ?> Ar</span></div>

                        <div class="cmd-prep">
                            <?php if (!empty($cmd['lieuLivraison'])): ?>
                                <div class="prep-item"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($cmd['lieuLivraison']); ?></div>
                            <?php elseif (!empty($cmd['coordonneesLivraison'])): ?>
                                <div class="prep-item"><i class="fas fa-map-marker-alt"></i> Coordonnées : <?php echo htmlspecialchars($cmd['coordonneesLivraison']); ?></div>
                            <?php endif; ?>
                            <?php if (!empty($cmd['dateLivraisonSouhaitee'])): ?>
                                <div class="prep-item"><i class="fas fa-calendar-day"></i> Livraison souhaitée : <?php echo date('d/m/Y', strtotime($cmd['dateLivraisonSouhaitee'])); ?></div>
                            <?php endif; ?>
                            <?php if (!empty($cmd['creneauLivraison'])): ?>
                                <div class="prep-item"><i class="fas fa-clock"></i> <?php echo htmlspecialchars($cmd['creneauLivraison']); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php afficherFlash(); ?>
    <?php afficherFlash(); ?>
    <script src="<?php echo url('inc/toast.js'); ?>"></script>
</body>
</html>