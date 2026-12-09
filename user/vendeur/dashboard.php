<?php
session_start();
require_once '../../inc/fonction.php';
$con = connect();

// Sécurité : connecté en tant que vendeur (tous statuts confondus, le statut
// exact est géré ci-dessous).
if (!estVendeurConnecte()) {
    die("Accès refusé. Vous devez être connecté en tant que vendeur.");
}

$idVendeur = (int) $_SESSION['id_utilisateur'];
$statut = getStatutVendeur($con, $idVendeur);

// Compte non validé / suspendu / refusé : page d'information, aucun accès à l'espace.
if ($statut !== 'ACTIF') {
    if ($statut === 'SUSPENDU') {
        $titre = 'Compte vendeur suspendu';
        $message = 'Votre compte vendeur a été suspendu par l\'administrateur. Contactez l\'administration pour toute question.';
        $icone = 'fa-ban';
    } elseif ($statut === 'REFUSE') {
        $titre = 'Demande refusée';
        $message = 'Votre demande de compte vendeur a été refusée par l\'administrateur. Vous pouvez en faire une nouvelle depuis votre profil.';
        $icone = 'fa-xmark-circle';
    } else {
        $titre = 'Compte vendeur en attente de validation';
        $message = 'Votre demande de compte vendeur est en attente de validation par un administrateur. Vous aurez accès à votre espace dès qu\'elle sera approuvée.';
        $icone = 'fa-hourglass-half';
    }
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo $titre; ?> | Zachète</title>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
        <link rel="stylesheet" href="<?php echo url('css/vendeur.css'); ?>">
        <link rel="icon" type="image/png" size="32*32" href="favicon.png">
    </head>
    <body>
        <div class="gate-page">
            <div class="gate-card">
                <div class="gate-icon"><i class="fas <?php echo $icone; ?>"></i></div>
                <h2><?php echo $titre; ?></h2>
                <p><?php echo htmlspecialchars($message); ?></p>
                <a href="<?php echo url('acceuil/'); ?>" class="btn-submit"><i class="fas fa-home"></i> Retour à l'accueil</a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

$stats = getStatsVendeur($con, $idVendeur);
$ventesProduits = getVentesParProduitVendeur($con, $idVendeur, 5);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord | Espace vendeur</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/vendeur.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('css/toast.css'); ?>">
</head>
<body>

    <?php include('../../inc/vendeur_sidebar.php'); ?>

    <div class="content">
        <h1><i class="fas fa-gauge-high"></i> Tableau de bord</h1>
        <p>Bienvenue dans votre espace vendeur, <?php echo htmlspecialchars($_SESSION['nom_utilisateur'] ?? ''); ?> !</p>

        <div class="stats-grid">
            <div class="stat-box">
                <i class="fas fa-box stat-icon"></i>
                <div class="stat-label">Produits</div>
                <div class="stat-value"><?php echo $stats['produits']; ?></div>
                <div class="stat-sub">au total</div>
            </div>
            <div class="stat-box">
                <i class="fas fa-check-circle stat-icon"></i>
                <div class="stat-label">Produits actifs</div>
                <div class="stat-value"><?php echo $stats['produits_actifs']; ?></div>
                <div class="stat-sub">en vente</div>
            </div>
            <div class="stat-box">
                <i class="fas fa-exclamation-triangle stat-icon"></i>
                <div class="stat-label">Stock faible</div>
                <div class="stat-value"><?php echo $stats['stock_faible']; ?></div>
                <div class="stat-sub">≤ 5 unités</div>
            </div>
            <div class="stat-box">
                <i class="fas fa-bag-shopping stat-icon"></i>
                <div class="stat-label">Commandes</div>
                <div class="stat-value"><?php echo $stats['commandes']; ?></div>
                <div class="stat-sub">contenant vos produits</div>
            </div>
            <div class="stat-box">
                <i class="fas fa-coins stat-icon"></i>
                <div class="stat-label">Ventes</div>
                <div class="stat-value"><?php echo number_format($stats['ventes'], 0, ',', ' '); ?> Ar</div>
                <div class="stat-sub"><?php echo $stats['ventes_count']; ?> article(s) vendu(s)</div>
            </div>
        </div>

        <div class="table-container">
            <h2>Top de vos produits vendus</h2>
            <?php if (!empty($ventesProduits)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Produit</th>
                            <th>Quantité vendue</th>
                            <th>Chiffre d'affaires</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ventesProduits as $vp): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($vp['libelle']); ?></strong></td>
                                <td><?php echo (int) $vp['qte']; ?></td>
                                <td><?php echo number_format((float) $vp['ca'], 0, ',', ' '); ?> Ar</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color: #999;">Aucune vente enregistrée pour le moment.</p>
            <?php endif; ?>
        </div>
    </div>

    <?php afficherFlash(); ?>
    <script src="<?php echo url('inc/toast.js'); ?>"></script>
</body>
</html>