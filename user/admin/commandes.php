<?php
session_start();
require_once '../../inc/connexion.php';

// Sécurité : Seuls les admins (idRole = 2) ont accès
if (!isset($_SESSION['id_role']) || $_SESSION['id_role'] != 2) {
    die("Accès refusé. Vous devez être administrateur.");
}

$con = connect();
$message = "";

// ==========================================
// TRAITEMENT DU CHANGEMENT DE STATUT
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['modifier_statut'])) {
    $idCommande = intval($_POST['id_commande']);
    $nouveauStatut = mysqli_real_escape_string($con, $_POST['statut']);

    // Liste des statuts autorisés dans ton ENUM SQL
    $statutsAutorises = ['EN_ATTENTE', 'PAYEE', 'LIVREE', 'ANNULEE'];

    if (in_array($nouveauStatut, $statutsAutorises)) {
        
        // 1. Récupérer le statut actuel avant la mise à jour
        $sqlCheck = "SELECT statut FROM commande WHERE idCommande = $idCommande";
        $resCheck = mysqli_query($con, $sqlCheck);
        $commandeActuelle = mysqli_fetch_assoc($resCheck);
        $statutAncien = $commandeActuelle['statut'] ?? '';

        // 2. Mettre à jour le statut dans la base de données
        $sqlUpdate = "UPDATE commande SET statut = '$nouveauStatut' WHERE idCommande = $idCommande";
        
        if (mysqli_query($con, $sqlUpdate)) {
            $message = "<p class='success'>Statut de la commande #$idCommande mis à jour en '$nouveauStatut' !</p>";

            // NOTE : le stock est déduit à la création de la commande (panier -> commande).
            // On ne re-déduit donc PAS le stock ici, pour éviter une double déduction.

            // =============================================================
            // CAS : La commande passe à "ANNULEE" (quelle que soit l'origine)
            // Il faut rendre les produits au stock (déduits à la création).
            // =============================================================
            if ($nouveauStatut == 'ANNULEE' && $statutAncien != 'ANNULEE') {
                $sqlDetails = "SELECT idProduit, quantite FROM detailCommande WHERE idCommande = $idCommande";
                $resDetails = mysqli_query($con, $sqlDetails);
                
                while ($ligne = mysqli_fetch_assoc($resDetails)) {
                    $idProd = $ligne['idProduit'];
                    $qte = intval($ligne['quantite']);
                    
                    // Restitution du stock
                    $sqlRestock = "UPDATE produit SET stock = stock + $qte WHERE idProduit = $idProd";
                    mysqli_query($con, $sqlRestock);
                }
                $message .= "<p class='error' style='margin-top:-10px;'><i class='fas fa-sync-alt'></i> Articles restitués au stock suite à l'annulation.</p>";
            }
        } else {
            $message = "<p class='error'>Erreur lors de la modification : " . mysqli_error($con) . "</p>";
        }
    }
}
// ==========================================
// TRAITEMENT : VÉRIFICATION DU PAIEMENT
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['verifier_paiement'])) {
    $idCommande = intval($_POST['id_commande']);

    // Vérifier qu'un paiement est bien associé à cette commande
    $sqlCheck = "SELECT idPaiement, statut FROM paiement WHERE idCommande = $idCommande ORDER BY idPaiement DESC LIMIT 1";
    $resCheck = mysqli_query($con, $sqlCheck);
    $paiement = mysqli_fetch_assoc($resCheck);

    if (!$paiement) {
        $message = "<p class='error'>Aucun paiement enregistré pour la commande #$idCommande. Impossible de vérifier.</p>";
    } elseif ($paiement['statut'] === 'VERIFIE' || $paiement['statut'] === 'PAYE') {
        $message = "<p class='error'>Le paiement de la commande #$idCommande a déjà été vérifié.</p>";
    } else {
        $sqlVerif = "UPDATE paiement SET statut = 'VERIFIE' WHERE idPaiement = {$paiement['idPaiement']}";
        if (mysqli_query($con, $sqlVerif)) {
            // Le paiement est vérifié : la commande est considérée payée
            mysqli_query($con, "UPDATE commande SET statut = 'PAYEE' WHERE idCommande = $idCommande");
            $message = "<p class='success'><i class='fas fa-check-circle'></i> Paiement de la commande #$idCommande vérifié et validé !</p>";
        } else {
            $message = "<p class='error'>Erreur lors de la vérification : " . mysqli_error($con) . "</p>";
        }
    }
}

// ==========================================
// TRAITEMENT : STATUT DE LIVRAISON
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['modifier_livraison'])) {
    $idCommande = intval($_POST['id_commande']);
    $nouveauStatutLivraison = mysqli_real_escape_string($con, $_POST['statut_livraison']);

    $statutsLivraisonAutorises = ['EN_ATTENTE', 'LIVRAISON_EN_COURS', 'LIVREE'];
    if (in_array($nouveauStatutLivraison, $statutsLivraisonAutorises)) {
        $sqlUpdate = "UPDATE commande SET statutLivraison = '$nouveauStatutLivraison' WHERE idCommande = $idCommande";
        if (mysqli_query($con, $sqlUpdate)) {
            $message = "<p class='success'><i class='fas fa-truck'></i> Statut de livraison de la commande #$idCommande mis à jour !</p>";
        } else {
            $message = "<p class='error'>Erreur lors de la modification : " . mysqli_error($con) . "</p>";
        }
    }
}
// ==========================================
// RÉCUPÉRATION DES COMMANDES + INFOS CLIENTS
// ==========================================
$recherche = isset($_GET['recherche']) ? trim($_GET['recherche']) : '';
$sql = "SELECT c.idCommande, c.total, c.dateCommande, c.statut, c.statutLivraison, c.lieuLivraison,
               u.nom as nom_client, u.email as email_client,
               p.modePaiement, p.referenceTransaction, p.statut as statutPaiement
        FROM commande c
        JOIN utilisateur u ON c.idUtilisateur = u.idUtilisateur
        LEFT JOIN paiement p ON p.idCommande = c.idCommande";

if ($recherche !== '') {
    $rechercheEsc = mysqli_real_escape_string($con, $recherche);
    $sql .= " WHERE u.nom LIKE '%$rechercheEsc%' OR u.email LIKE '%$rechercheEsc%'";
}

$sql .= " ORDER BY c.dateCommande DESC";

$resultats = mysqli_query($con, $sql);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin | Gestion des Commandes</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/admin.css'); ?>">
    <style>
        .statut-EN_ATTENTE { background: #fef9e7; color: #f39c12; }
        .statut-PAYEE { background: #e8f8f5; color: #2ecc71; }
        .statut-LIVREE { background: #eaf2f8; color: #2980b9; }
        .statut-ANNULEE { background: #fadbd8; color: #e74c3c; }
        .statut-EN_ATTENTE_VERIFICATION { background: #fef9e7; color: #f39c12; }
        .statut-VERIFIE { background: #e8f8f5; color: #2ecc71; }
        .statut-ECHOUE { background: #fadbd8; color: #e74c3c; }
        .client-info { font-size: 0.9rem; color: #666; }
        .btn-verifier { padding: 6px 10px; background: #27ae60; color: #fff; border: none; border-radius: 5px; cursor: pointer; font-size: 12px; }
        .btn-verifier:hover { background: #219653; }
        .btn-livrer { padding: 6px 10px; background: #2980b9; color: #fff; border: none; border-radius: 5px; cursor: pointer; font-size: 12px; }
        .btn-livrer:hover { background: #1f618d; }
    </style>
</head>
<body>

    <?php include('../../inc/admin_sidebar.php'); ?>

    <div class="content">
        <h1>Suivi des Commandes Clients</h1>
        
        <?php echo $message; ?>

        <div class="table-container">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h2 style="border: none; margin: 0;">Toutes les commandes passées</h2>
                <?php $placeholder = 'Rechercher par nom ou email...'; include('../../inc/admin_search_bar.php'); ?>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>ID Cdm</th>
                        <th>Client</th>
                        <th>Date</th>
                        <th>Montant Total</th>
                        <th>Statut</th>
                        <th>Paiement</th>
                        <th>Livraison</th>
                        <th>Changer le statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($resultats) > 0): ?>
                        <?php while ($commande = mysqli_fetch_assoc($resultats)): ?>
                            <tr>
                                <td>#<?php echo $commande['idCommande']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($commande['nom_client']); ?></strong><br>
                                    <span class="client-info"><?php echo htmlspecialchars($commande['email_client']); ?></span>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($commande['dateCommande'])); ?></td>
                                <td style="font-weight: bold; color: #2c3e50;">
                                    <?php echo number_format($commande['total'], 2, ',', ' '); ?> Ar
                                </td>
                                <td>
                                    <span class="badge statut-<?php echo $commande['statut']; ?>">
                                        <?php echo str_replace('_', ' ', $commande['statut']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($commande['statutPaiement'])): ?>
                                        <span class="badge statut-<?php echo $commande['statutPaiement']; ?>">
                                            <?php echo str_replace('_', ' ', $commande['statutPaiement']); ?>
                                        </span>
                                        <?php if ($commande['statutPaiement'] == 'EN_ATTENTE_VERIFICATION'): ?>
                                            <form action="" method="POST" style="margin-top: 6px;">
                                                <input type="hidden" name="id_commande" value="<?php echo $commande['idCommande']; ?>">
                                                <button type="submit" name="verifier_paiement" class="btn-verifier">
                                                    <i class="fas fa-check"></i> Vérifier
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color: #999;">Aucun paiement</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form action="" method="POST" style="display: flex; gap: 8px; align-items: center;">
                                        <input type="hidden" name="id_commande" value="<?php echo $commande['idCommande']; ?>">
                                        <select name="statut_livraison" class="select-statut">
                                            <option value="EN_ATTENTE" <?php if($commande['statutLivraison'] == 'EN_ATTENTE') echo 'selected'; ?>>En attente</option>
                                            <option value="LIVRAISON_EN_COURS" <?php if($commande['statutLivraison'] == 'LIVRAISON_EN_COURS') echo 'selected'; ?>>Livraison en cours</option>
                                            <option value="LIVREE" <?php if($commande['statutLivraison'] == 'LIVREE') echo 'selected'; ?>>Livrée</option>
                                        </select>
                                        <button type="submit" name="modifier_livraison" class="btn-livrer">
                                            <i class="fas fa-truck"></i>
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <form action="" method="POST" style="display: flex; gap: 8px; align-items: center;">
                                        <input type="hidden" name="id_commande" value="<?php echo $commande['idCommande']; ?>">
                                        <select name="statut" class="select-statut">
                                            <option value="EN_ATTENTE" <?php if($commande['statut'] == 'EN_ATTENTE') echo 'selected'; ?>>En attente</option>
                                            <option value="PAYEE" <?php if($commande['statut'] == 'PAYEE') echo 'selected'; ?>>Payée</option>
                                            <option value="LIVREE" <?php if($commande['statut'] == 'LIVREE') echo 'selected'; ?>>Livrée</option>
                                            <option value="ANNULEE" <?php if($commande['statut'] == 'ANNULEE') echo 'selected'; ?>>Annulée</option>
                                        </select>
                                        <button type="submit" name="modifier_statut" class="btn-update">OK</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; color: #999; padding: 20px;">Aucune commande enregistrée pour le moment.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>