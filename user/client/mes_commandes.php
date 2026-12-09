<?php
session_start();

include("../../inc/connexion.php");
include("../../inc/fonction.php");

$con = connect();

// Sécurité : utilisateur connecté
if (!isset($_SESSION['id_utilisateur'])) {
    header("Location: ../page/login.php");
    exit();
}
$idUser = (int) $_SESSION['id_utilisateur'];

// =========================================
// RÉCUPÉRATION DES COMMANDES (paiement vérifié/validé uniquement)
// =========================================
$sqlCommandes = "SELECT c.idCommande, c.total, c.dateCommande, c.statut,
                        c.lieuLivraison, c.coordonneesLivraison, c.statutLivraison,
                        p.modePaiement, p.referenceTransaction
                 FROM commande c
                 JOIN paiement p ON p.idCommande = c.idCommande
                 WHERE c.idUtilisateur = $idUser
                   AND p.statut IN ('VERIFIE', 'PAYE')
                 ORDER BY c.dateCommande DESC";
$resCommandes = mysqli_query($con, $sqlCommandes);

$commandes = [];
while ($row = mysqli_fetch_assoc($resCommandes)) {
    $row['produits'] = [];
    $commandes[$row['idCommande']] = $row;
}

// Charger les produits de chaque commande
if (!empty($commandes)) {
    $ids = implode(',', array_keys($commandes));
    $sqlDetails = "SELECT d.idCommande, d.quantite, d.prixUnitaire,
                          pr.libelle, pr.urlPhoto
                   FROM detailCommande d
                   JOIN produit pr ON pr.idProduit = d.idProduit
                   WHERE d.idCommande IN ($ids)
                   ORDER BY d.idCommande DESC, d.idDetailCommande";
    $resDetails = mysqli_query($con, $sqlDetails);
    while ($d = mysqli_fetch_assoc($resDetails)) {
        $commandes[$d['idCommande']]['produits'][] = $d;
    }
}

$modesPaiement = [
    'MVOLA'         => 'Mvola',
    'AIRTEL_MONEY'  => 'Airtel Money',
    'ORANGE_MONEY'  => 'Orange Money',
    'CARTE'         => 'Carte bancaire',
    'MOBILE_MONEY'  => 'Mobile Money',
    'VIREMENT'      => 'Virement',
    'ESPECES'       => 'Espèces',
];

$statutsLivraison = [
    'EN_ATTENTE'        => 'En attente',
    'LIVRAISON_EN_COURS' => 'Livraison en cours',
    'LIVREE'            => 'Livrée',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes commandes | Zachète</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/shop.css'); ?>?v=9">
    <link rel="stylesheet" href="<?php echo url('css/toast.css'); ?>?v=9">
    <link rel="icon" type="image/png" size="32*32" href="favicon.png">
    <style>
        .mes-commandes { max-width: 860px; margin: 30px auto; }
        .mes-commandes h2 { color: #2f3542; display: flex; align-items: center; gap: 10px; }
        .mes-commandes h2 i { color: #ff4757; }
        .cmd-empty { text-align: center; padding: 40px 10px; color: #7f8c8d; }
        .cmd-empty a { color: #ff4757; font-weight: bold; }
        .cmd-card { background: #fff; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); margin-bottom: 22px; overflow: hidden; }
        .cmd-head { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; padding: 16px 20px; background: #2f3542; color: #fff; }
        .cmd-head .cmd-num { font-size: 16px; font-weight: 700; }
        .cmd-head .cmd-date { font-size: 13px; color: #ced6e0; }
        .cmd-badge { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; }
        .cmd-badge.EN_ATTENTE { background: #fef9e7; color: #f39c12; }
        .cmd-badge.LIVRAISON_EN_COURS { background: #eaf2f8; color: #2980b9; }
        .cmd-badge.LIVREE { background: #e8f8f5; color: #2ecc71; }
        .cmd-body { padding: 18px 20px; }
        .cmd-produit { display: flex; align-items: center; gap: 14px; padding: 10px 0; border-bottom: 1px solid #f0f0f0; }
        .cmd-produit:last-child { border-bottom: none; }
        .cmd-produit img { width: 56px; height: 56px; object-fit: cover; border-radius: 8px; border: 1px solid #eee; flex-shrink: 0; }
        .cmd-produit .p-nom { font-weight: 600; color: #2f3542; }
        .cmd-produit .p-detail { font-size: 13px; color: #7f8c8d; }
        .cmd-produit .p-prix { margin-left: auto; font-weight: 700; color: #2f3542; white-space: nowrap; }
        .cmd-meta { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-top: 16px; padding-top: 14px; border-top: 2px solid #f0f0f0; }
        .cmd-meta .meta-item { font-size: 13px; }
        .cmd-meta .meta-lbl { color: #7f8c8d; display: block; margin-bottom: 2px; }
        .cmd-meta .meta-val { font-weight: 700; color: #2f3542; }
        .cmd-total { margin-top: 16px; font-size: 20px; font-weight: 700; color: #ff4757; text-align: right; }
        @media (max-width: 520px) {
            .cmd-produit { flex-wrap: wrap; }
            .cmd-produit .p-prix { margin-left: 0; width: 100%; text-align: right; }
        }
    </style>
</head>
<body>

<?php $cart_count = getCartCountForCurrentUser($con); include('../../inc/header_nav.php'); ?>

<div class="mes-commandes">
    <h2><i class="fas fa-box-open"></i> Mes commandes</h2>

    <?php if (empty($commandes)): ?>
        <div class="cmd-empty">
            <i class="fas fa-box-open" style="font-size: 40px; color: #ccc; margin-bottom: 12px;"></i>
            <p>Aucune commande validée pour le moment.</p>
            <a href="<?php echo url('page/produit.php'); ?>">Voir les produits</a>
        </div>
    <?php else: ?>
        <?php foreach ($commandes as $cmd): ?>
            <div class="cmd-card">
                <div class="cmd-head">
                    <div>
                        <span class="cmd-num">Commande #<?php echo $cmd['idCommande']; ?></span>
                        <span class="cmd-date"> - <?php echo date('d/m/Y H:i', strtotime($cmd['dateCommande'])); ?></span>
                    </div>
                    <span class="cmd-badge <?php echo $cmd['statutLivraison']; ?>">
                        <i class="fas fa-truck"></i>
                        <?php echo $statutsLivraison[$cmd['statutLivraison']] ?? $cmd['statutLivraison']; ?>
                    </span>
                </div>

                <div class="cmd-body">
                    <?php foreach ($cmd['produits'] as $prod): ?>
                        <div class="cmd-produit">
                            <?php if (!empty($prod['urlPhoto'])): ?>
                                <img src="../../<?php echo htmlspecialchars($prod['urlPhoto']); ?>" alt="<?php echo htmlspecialchars($prod['libelle']); ?>">
                            <?php else: ?>
                                <img src="https://placehold.co/56x56?text=+&font=roboto" alt="">
                            <?php endif; ?>
                            <div>
                                <div class="p-nom"><?php echo htmlspecialchars($prod['libelle']); ?></div>
                                <div class="p-detail">Quantité : <?php echo (int) $prod['quantite']; ?> x <?php echo number_format($prod['prixUnitaire'], 0, '.', ' '); ?> Ar</div>
                            </div>
                            <div class="p-prix"><?php echo number_format($prod['quantite'] * $prod['prixUnitaire'], 0, '.', ' '); ?> Ar</div>
                        </div>
                    <?php endforeach; ?>

                    <div class="cmd-meta">
                        <div class="meta-item">
                            <span class="meta-lbl">Mode de paiement</span>
                            <span class="meta-val"><?php echo $modesPaiement[$cmd['modePaiement']] ?? $cmd['modePaiement']; ?></span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-lbl">Référence de transaction</span>
                            <span class="meta-val"><?php echo htmlspecialchars($cmd['referenceTransaction'] ?? '—'); ?></span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-lbl">Lieu de livraison</span>
                            <span class="meta-val"><?php echo htmlspecialchars($cmd['lieuLivraison'] ?? '—'); ?></span>
                        </div>
                    </div>

                    <div class="cmd-total">Total payé : <?php echo number_format($cmd['total'], 0, '.', ' '); ?> Ar</div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php afficherFlash(); ?>
<script src="../../inc/toast.js"></script>
</body>
</html>