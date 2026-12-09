<?php
session_start();

include("../../inc/connexion.php");
include("../../inc/fonction.php");
include("../../inc/payment_gateways.php");

$con = connect();

// Sécurité : utilisateur connecté
if (!isset($_SESSION['id_utilisateur'])) {
    header("Location: ../page/login.php");
    exit();
}
$idUser = (int) $_SESSION['id_utilisateur'];

// Créneaux horaires de livraison proposés (3h minimum chacun)
$creneauxLivraison = ['08h00 - 12h00', '12h00 - 16h00', '16h00 - 20h00'];

// =========================================
// CRÉATION DE LA COMMANDE DEPUIS LE PANIER
// =========================================
function creerCommandeDepuisPanier($con, $idUser) {
    $idUser = (int) $idUser;

    $sqlPanier = "SELECT pa.idProduit, p.prix, pa.quantite, p.stock, p.libelle
                  FROM panier pa
                  JOIN produit p ON pa.idProduit = p.idProduit
                  WHERE pa.idUtilisateur = $idUser";
    $resPanier = mysqli_query($con, $sqlPanier);

    if (!$resPanier || mysqli_num_rows($resPanier) == 0) {
        set_flash_and_redirect("Votre panier est vide, impossible de générer une commande.", './panier_vue.php');
    }

    mysqli_begin_transaction($con);
    try {
        $total_general = 0;
        $articles_commande = [];

        while ($row = mysqli_fetch_assoc($resPanier)) {
            if ($row['quantite'] > $row['stock']) {
                set_flash_and_redirect(
                    "Stock insuffisant pour l'article : " . $row['libelle'] . " (Disponible : " . $row['stock'] . ")",
                    './panier_vue.php'
                );
            }
            $total_general += $row['prix'] * $row['quantite'];
            $articles_commande[] = $row;
        }

        $sqlCommande = "INSERT INTO commande (total, idUtilisateur, statut) VALUES ($total_general, $idUser, 'EN_ATTENTE')";
        if (!mysqli_query($con, $sqlCommande)) {
            set_flash_and_redirect("Erreur lors de la création de la commande.", './panier_vue.php');
        }
        $idCommande = mysqli_insert_id($con);

        foreach ($articles_commande as $article) {
            $idProd = (int) $article['idProduit'];
            $qty = (int) $article['quantite'];
            $prixUnit = (float) $article['prix'];

            $sqlDetail = "INSERT INTO detailCommande (quantite, prixUnitaire, idProduit, idCommande)
                          VALUES ($qty, $prixUnit, $idProd, $idCommande)";
            if (!mysqli_query($con, $sqlDetail)) {
                set_flash_and_redirect("Erreur lors de l'enregistrement des détails de la commande.", './panier_vue.php');
            }

            if (!mysqli_query($con, "UPDATE produit SET stock = stock - $qty WHERE idProduit = $idProd")) {
                set_flash_and_redirect("Erreur lors de la mise à jour des stocks produits.", './panier_vue.php');
            }

            if (!mysqli_query($con, "INSERT INTO mouvementStock (quantite, typeMouvement, idProduit) VALUES ($qty, 'SORTIE', $idProd)")) {
                set_flash_and_redirect("Erreur lors de la journalisation du mouvement de stock.", './panier_vue.php');
            }
        }

        mysqli_commit($con);
        return $idCommande;
    } catch (Exception $e) {
        mysqli_rollback($con);
        set_flash_and_redirect("Échec de la validation : " . $e->getMessage(), './panier_vue.php');
    }
}

// =========================================
// FLUX PRINCIPAL
// =========================================
$idCommande = isset($_SESSION['id_commande']) ? (int) $_SESSION['id_commande'] : 0;

// Retour depuis l'étape 2 : repartir au choix du mode de paiement
if (isset($_GET['action']) && $_GET['action'] === 'retour') {
    unset($_SESSION['paiement_etape'], $_SESSION['paiement_method'], $_SESSION['paiement_phone']);
    header("Location: paiement.php");
    exit();
}

// Fin de paiement : réinitialise complètement la page de paiement puis retourne à l'accueil
if (isset($_GET['action']) && $_GET['action'] === 'terminer') {
    unset(
        $_SESSION['id_commande'],
        $_SESSION['paiement_etape'], $_SESSION['paiement_method'], $_SESSION['paiement_phone'],
        $_SESSION['paiement_lieu'], $_SESSION['paiement_coords'],
        $_SESSION['paiement_date'], $_SESSION['paiement_creneau'], $_SESSION['paiement_tel_contact'],
        $_SESSION['paiement_confirme']
    );
    header("Location: " . url('acceuil/'));
    exit();
}

// 1. Première visite (GET) : créer la commande depuis le panier, puis recharger (PRG)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $idCommande <= 0) {
    // Si une confirmation de paiement traîne alors qu'un nouveau panier est en cours,
    // on réinitialise l'état pour pouvoir lancer un nouveau cycle de paiement.
    if (isset($_SESSION['paiement_confirme'])) {
        $resPanier = mysqli_query($con, "SELECT COUNT(*) c FROM panier WHERE idUtilisateur = $idUser");
        $panierNonVide = $resPanier ? (int) mysqli_fetch_assoc($resPanier)['c'] > 0 : false;
        if ($panierNonVide) {
            unset($_SESSION['paiement_confirme']);
        }
    }

    if (!isset($_SESSION['paiement_confirme'])) {
        $idCommande = creerCommandeDepuisPanier($con, $idUser);
        $_SESSION['id_commande'] = $idCommande;
        header("Location: paiement.php");
        exit();
    }
}

// 2. Charger la commande en cours
$commande = null;
if ($idCommande > 0) {
    $resCmd = mysqli_query($con, "SELECT * FROM commande WHERE idCommande = $idCommande AND idUtilisateur = $idUser");
    $commande = mysqli_fetch_assoc($resCmd);
}

// 3. Traitement du formulaire (POST)
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $etapePost = isset($_POST['etape']) ? (int) $_POST['etape'] : 1;

    if ($etapePost === 2) {
        // ÉTAPE 2 : confirmation - saisie de la référence de transaction
        $referenceSaisie = isset($_POST['reference']) ? trim($_POST['reference']) : '';

        if ($referenceSaisie === '') {
            $errors[] = "Veuillez saisir la référence de transaction.";
        }

        if (empty($errors)) {
            if (!$commande) {
                $errors[] = "Votre session de paiement a expiré. Veuillez recommencer.";
            } elseif (!operateurPaiementValide($_SESSION['paiement_method'] ?? '') || empty($_SESSION['paiement_phone'])) {
                $errors[] = "Votre session de paiement a expiré. Veuillez recommencer.";
            } else {
                $op = getOperateursPaiement()[$_SESSION['paiement_method']];
                mysqli_begin_transaction($con);
                try {
                    $tel  = mysqli_real_escape_string($con, normaliserTelephoneMalagasy($_SESSION['paiement_phone']));
                    $dest = mysqli_real_escape_string($con, $op['numeroDestinataire']);
                    $ref  = mysqli_real_escape_string($con, $referenceSaisie);
                    $mode = mysqli_real_escape_string($con, $_SESSION['paiement_method']);

                    // Le paiement reste "en attente de vérification" : pas de mise à jour du statut de la commande.
                    $sqlPaiement = "INSERT INTO paiement
                                        (montantPaye, modePaiement, numeroTelephone, numeroDestinataire, referenceTransaction, statut, idCommande)
                                    VALUES ({$commande['total']}, '$mode', '$tel', '$dest', '$ref', 'EN_ATTENTE_VERIFICATION', {$commande['idCommande']})";
                    if (!mysqli_query($con, $sqlPaiement)) {
                        throw new Exception("Erreur lors de l'enregistrement du paiement.");
                    }

                    // Le paiement est enregistré : on vide le panier de l'utilisateur.
                    if (!mysqli_query($con, "DELETE FROM panier WHERE idUtilisateur = $idUser")) {
                        throw new Exception("Erreur lors de la suppression du panier.");
                    }
                    mysqli_commit($con);
                } catch (Exception $e) {
                    mysqli_rollback($con);
                    $errors[] = $e->getMessage();
                }

                if (empty($errors)) {
                    $_SESSION['paiement_confirme'] = $referenceSaisie;
                    unset($_SESSION['id_commande'], $_SESSION['paiement_etape'], $_SESSION['paiement_method'], $_SESSION['paiement_phone'], $_SESSION['paiement_lieu'], $_SESSION['paiement_coords'], $_SESSION['paiement_date'], $_SESSION['paiement_creneau'], $_SESSION['paiement_tel_contact']);
                    header("Location: paiement.php");
                    exit();
                }
            }
        }
    } else {
        // ÉTAPE 1 : choix du mode + numéro de téléphone + livraison
        $selectedOperateur = isset($_POST['operateur']) ? $_POST['operateur'] : '';
        $telephone = isset($_POST['telephone']) ? trim($_POST['telephone']) : '';
        $lieuLivraison = isset($_POST['lieu_livraison']) ? trim($_POST['lieu_livraison']) : '';
        $coordonnees = isset($_POST['coordonnees_livraison']) ? trim($_POST['coordonnees_livraison']) : '';
        $dateLivraison = isset($_POST['date_livraison']) ? trim($_POST['date_livraison']) : '';
        $creneau = isset($_POST['creneau']) ? trim($_POST['creneau']) : '';
        $telephoneContact = isset($_POST['telephone_contact']) ? trim($_POST['telephone_contact']) : '';

        // Normalisation des numéros en forme nationale (10 chiffres, ex : 0345612358)
        $telephone = normaliserTelephoneMalagasy($telephone) ?? $telephone;
        $telephoneContact = normaliserTelephoneMalagasy($telephoneContact) ?? $telephoneContact;

        // Conserver les valeurs soumises en session pour réafficher le formulaire
        // avec les champs déjà remplis si la validation échoue.
        $_SESSION['paiement_method'] = $selectedOperateur;
        $_SESSION['paiement_phone'] = $telephone;
        $_SESSION['paiement_lieu'] = $lieuLivraison;
        $_SESSION['paiement_coords'] = $coordonnees;
        $_SESSION['paiement_date'] = $dateLivraison;
        $_SESSION['paiement_creneau'] = $creneau;
        $_SESSION['paiement_tel_contact'] = $telephoneContact;

        if (!operateurPaiementValide($selectedOperateur)) {
            $errors[] = "Veuillez choisir un mode de paiement.";
        } elseif ($telephone === '') {
            $errors[] = "Veuillez saisir votre numéro de téléphone.";
        } elseif (!validerTelephoneMalagasy($telephone)) {
            $errors[] = "Numéro invalide. Format attendu (ex : 034 12 345 67, +261 34 12 345 67).";
        } elseif (!validerTelephonePourOperateur($telephone, $selectedOperateur)) {
            $op = getOperateursPaiement()[$selectedOperateur]['libelle'];
            $prefixes = implode(' / ', prefixesParOperateur()[$selectedOperateur]);
            $errors[] = "Numéro invalide pour " . $op . ". Préfixes autorisés : " . $prefixes . ".";
        } elseif ($lieuLivraison === '') {
            $errors[] = "Veuillez indiquer votre lieu de livraison.";
        } elseif ($dateLivraison === '') {
            $errors[] = "Veuillez choisir une date de livraison souhaitée.";
        } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateLivraison) || $dateLivraison < date('Y-m-d')) {
            $errors[] = "La date de livraison ne peut pas être une date passée.";
        } elseif (!in_array($creneau, $creneauxLivraison, true)) {
            $errors[] = "Veuillez choisir un créneau horaire de livraison.";
        } elseif ($telephoneContact === '') {
            $errors[] = "Veuillez saisir le numéro de téléphone à contacter.";
        } elseif (!validerTelephoneMalagasy($telephoneContact)) {
            $errors[] = "Numéro de contact invalide. Un numéro malgache comporte 10 chiffres (ex : 0345612358).";
        } elseif ($coordonnees !== '') {
            // Coordonnées optionnelles mais, si fournies, format "lat, lng" attendu
            if (!preg_match('/^(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)$/', $coordonnees, $m) || mb_strlen($coordonnees) > 60) {
                $errors[] = "Coordonnées de livraison invalides. Rechoisissez le lieu sur la carte.";
            } else {
                $latVal = (float) $m[1];
                $lngVal = (float) $m[2];
                if ($latVal < -90 || $latVal > 90 || $lngVal < -180 || $lngVal > 180) {
                    $errors[] = "Coordonnées de livraison invalides. Rechoisissez le lieu sur la carte.";
                }
            }
        }

        if (empty($errors)) {
            if (!$commande) {
                $errors[] = "Votre session de paiement a expiré. Veuillez recommencer.";
            } else {
                // Enregistrer la livraison avec la commande
                $lieu = mysqli_real_escape_string($con, $lieuLivraison);
                $coords = mysqli_real_escape_string($con, $coordonnees);
                $dateLiv = mysqli_real_escape_string($con, $dateLivraison);
                $creneauEsc = mysqli_real_escape_string($con, $creneau);
                $telContact = mysqli_real_escape_string($con, $telephoneContact);
                mysqli_query($con, "UPDATE commande
                                    SET lieuLivraison = '$lieu',
                                        coordonneesLivraison = '$coords',
                                        dateLivraisonSouhaitee = '$dateLiv',
                                        creneauLivraison = '$creneauEsc',
                                        telephoneContact = '$telContact'
                                    WHERE idCommande = {$commande['idCommande']}");

                $_SESSION['paiement_etape'] = 2;
                header("Location: paiement.php");
                exit();
            }
        }
    }
}

// 4. Vérifications de sécurité (hors confirmation déjà affichée)
if (!isset($_SESSION['paiement_confirme'])) {
    if (!$commande) {
        unset($_SESSION['id_commande']);
        set_flash_and_redirect("Commande introuvable.", './panier_vue.php');
    }
    if ($commande['statut'] === 'PAYEE') {
        unset($_SESSION['id_commande']);
        set_flash_and_redirect("Cette commande a déjà été payée. Commande #" . $commande['idCommande'], '../../acceuil/');
    }
}

// 5. État d'affichage
$confirme = isset($_SESSION['paiement_confirme']) ? $_SESSION['paiement_confirme'] : null;
$etape = isset($_SESSION['paiement_etape']) ? (int) $_SESSION['paiement_etape'] : 1;
$selectedOperateur = isset($_SESSION['paiement_method']) ? $_SESSION['paiement_method'] : '';
$telephone = isset($_SESSION['paiement_phone']) ? $_SESSION['paiement_phone'] : '';
$lieuLivraison = isset($_SESSION['paiement_lieu']) ? $_SESSION['paiement_lieu'] : '';
$coordonnees = isset($_SESSION['paiement_coords']) ? $_SESSION['paiement_coords'] : '';
$dateLivraison = isset($_SESSION['paiement_date']) ? $_SESSION['paiement_date'] : '';
$creneau = isset($_SESSION['paiement_creneau']) ? $_SESSION['paiement_creneau'] : '';
$telephoneContact = isset($_SESSION['paiement_tel_contact']) ? $_SESSION['paiement_tel_contact'] : '';

if ($etape === 2 && !operateurPaiementValide($selectedOperateur)) {
    $etape = 1;
}

$operateurChoisi = null;
if ($etape === 2 && operateurPaiementValide($selectedOperateur)) {
    $operateurChoisi = getOperateursPaiement()[$selectedOperateur];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paiement | Zachète</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="<?php echo url('css/shop.css'); ?>?v=9">
    <link rel="stylesheet" href="<?php echo url('css/toast.css'); ?>?v=9">
    <link rel="icon" type="image/png" size="32*32" href="favicon.png">
    <style>
        .paiement-container { max-width: 620px; margin: 30px auto; background: white; padding: 25px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); }
        .paiement-container h2 { color: #2f3542; margin-top: 0; display: flex; align-items: center; gap: 10px; margin-bottom: 22px; }
        .paiement-container h2 i { color: #ff4757; }
        .recap { background: #f8f9fa; border: 1px solid #eee; border-radius: 8px; padding: 15px 18px; margin-bottom: 22px; display: flex; justify-content: space-between; align-items: center; }
        .recap .lbl { color: #7f8c8d; font-size: 14px; }
        .recap .val { font-size: 24px; font-weight: bold; color: #ff4757; }
        .champ { margin-bottom: 20px; }
        .champ label { display: flex; font-weight: 600; color: #2f3542; margin-bottom: 10px; }
        .champ label .req { color: #ff4757; font-weight: 700; margin-left: 5px; }
        .op-group { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
        .op-card { position: relative; }
        .op-card input { position: absolute; opacity: 0; width: 100%; height: 100%; cursor: pointer; margin: 0; }
        .op-card .op-box { border: 2px solid #e0e0e0; border-radius: 8px; padding: 14px 8px; text-align: center; transition: 0.2s; width: 100%; }
        .op-card input:checked ~ .op-box { border-color: #ff4757; background: #fff5f5; }
        .op-card .op-logo { display: block; max-width: 85%; max-height: 26px; margin: 0 auto 8px; object-fit: contain; }
        .op-card .op-box i { display: block; font-size: 22px; color: #ff4757; margin-bottom: 6px; }
        .op-card .op-box span { font-size: 13px; font-weight: 600; color: #2f3542; }
        .input-tel { position: relative; }
        .input-tel i { position: absolute; left: 12px; top: 24px; transform: translateY(-50%); color: #bbb; }
        .input-tel input { width: 100%; padding: 12px 12px 12px 40px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 15px; box-sizing: border-box; transition: 0.2s; }
        .input-tel input:focus { border-color: #ff4757; outline: none; }
        .input-tel .help { font-size: 12px; color: #7f8c8d; margin-top: 6px; }
        .btn-payer { width: 100%; padding: 14px; background: #ff4757; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; transition: 0.3s; display: inline-flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-payer:hover { background: #e63946; }
        .err-box { background: #fdecea; color: #e74c3c; border: 1px solid #f5c6cb; border-radius: 8px; padding: 12px 15px; margin-bottom: 18px; font-size: 14px; }
        .err-box p { margin: 4px 0; }
        .btn-back { display: inline-flex; align-items: center; gap: 6px; color: #7f8c8d; text-decoration: none; font-size: 14px; margin-bottom: 16px; }
        .btn-back:hover { color: #ff4757; }
        .dest-box { border: 1px solid #eee; border-radius: 8px; padding: 15px 16px; margin-bottom: 20px; background: #f8f9fa; }
        .dest-box .dest-lbl { font-size: 12px; text-transform: uppercase; color: #7f8c8d; letter-spacing: 0.5px; margin-bottom: 8px; }
        .dest-nom { font-weight: 700; color: #2f3542; display: block; margin-bottom: 8px; }
        .dest-num { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .dest-num code { font-size: 18px; font-weight: 700; color: #2f3542; background: #fff; border: 1px solid #e0e0e0; padding: 4px 12px; border-radius: 6px; }
        .btn-copy { background: #ff4757; color: #fff; border: none; border-radius: 6px; padding: 7px 12px; font-size: 13px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; transition: 0.2s; }
        .btn-copy:hover { background: #e63946; }
        .btn-copy.copied { background: #27ae60; }
        .ref-input { width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 15px; box-sizing: border-box; letter-spacing: 1px; transition: 0.2s; }
        .ref-input:focus { border-color: #ff4757; outline: none; }
        .ref-input .help { font-size: 12px; color: #7f8c8d; margin-top: 6px; }
        .success-box { background: #e8f8f5; border: 1px solid #b2dfdb; border-radius: 8px; padding: 22px; text-align: center; }
        .success-box i { font-size: 42px; color: #27ae60; margin-bottom: 10px; }
        .success-box h3 { margin: 0 0 8px; color: #0e7a64; }
        .success-box p { color: #0e7a64; margin: 4px 0; }
        .success-box .ref { font-size: 20px; font-weight: 700; color: #0e7a64; }
        .btn-home-ok { display: inline-block; margin-top: 16px; padding: 12px 22px; background: #27ae60; color: #fff; border-radius: 6px; text-decoration: none; font-weight: bold; }
        .btn-home-ok:hover { background: #219653; }
        .btn-map { display: inline-flex; align-items: center; gap: 8px; margin-top: 10px; padding: 10px 16px; background: #2f3542; color: #fff; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; transition: 0.3s; }
        .btn-map:hover { background: #ff4757; }
        .map-modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 2000; align-items: center; justify-content: center; padding: 20px; }
        .map-modal.open { display: flex; }
        .map-modal-box { background: #fff; border-radius: 12px; width: 100%; max-width: 720px; box-shadow: 0 10px 40px rgba(0,0,0,0.3); overflow: hidden; }
        .map-modal-head { display: flex; justify-content: space-between; align-items: center; padding: 14px 18px; border-bottom: 1px solid #eee; }
        .map-modal-head h3 { margin: 0; font-size: 16px; color: #2f3542; display: flex; align-items: center; gap: 8px; }
        .map-modal-head h3 i { color: #ff4757; }
        .map-modal-close { border: none; background: transparent; font-size: 26px; cursor: pointer; color: #7f8c8d; line-height: 1; }
        .map-modal-close:hover { color: #ff4757; }
        #mapLivraison { height: 380px; width: 100%; }
        .map-search { display: flex; align-items: center; gap: 8px; padding: 10px 18px; border-bottom: 1px solid #eee; }
        .map-search .fa-search { color: #bbb; }
        .map-search input { flex: 1; padding: 9px 12px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px; box-sizing: border-box; outline: none; transition: 0.2s; }
        .map-search input:focus { border-color: #ff4757; }
        .map-search button { background: #ff4757; color: #fff; border: none; border-radius: 8px; padding: 9px 14px; cursor: pointer; transition: 0.3s; }
        .map-search button:hover { background: #e63946; }
        .map-search button:disabled { opacity: 0.6; cursor: not-allowed; }
        .map-modal-foot { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 12px 18px; border-top: 1px solid #eee; flex-wrap: wrap; }
        .map-coord { font-size: 13px; color: #7f8c8d; }
        .btn-map-ok { padding: 10px 18px; background: #27ae60; color: #fff; border: none; border-radius: 8px; font-weight: 700; cursor: pointer; transition: 0.3s; }
        .btn-map-ok:hover { background: #219653; }
        .livraison-block { border: 2px solid #e0e0e0; border-radius: 10px; padding: 18px 18px 6px; margin: 24px 0 20px; }
        .livraison-block legend { font-weight: 700; font-size: 15px; color: #2f3542; padding: 0 8px; display: flex; align-items: center; gap: 8px; }
        .livraison-block legend i { color: #ff4757; }
        .livraison-block .champ { margin-bottom: 18px; }
        .creneau-group { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px; }
        .creneau-card { position: relative; }
        .creneau-card input { position: absolute; opacity: 0; width: 100%; height: 100%; cursor: pointer; margin: 0; }
        .creneau-box { display: flex; align-items: center; justify-content: center; gap: 8px; border: 2px solid #e0e0e0; border-radius: 8px; padding: 12px 8px; text-align: center; font-size: 13px; font-weight: 600; color: #2f3542; transition: 0.2s; width: 100%; }
        .creneau-box i { color: #bbb; }
        .creneau-card input:checked ~ .creneau-box { border-color: #ff4757; background: #fff5f5; color: #ff4757; }
        .creneau-card input:checked ~ .creneau-box i { color: #ff4757; }
        input[type="date"].input-tel-date { width: 100%; }
        @media (max-width: 480px) { .op-group { grid-template-columns: 1fr; } #mapLivraison { height: 300px; } .creneau-group { grid-template-columns: 1fr; } .livraison-block { padding: 14px 12px 4px; } }
    </style>
</head>
<body>

<?php $cart_count = getCartCountForCurrentUser($con); include('../../inc/header_nav.php'); ?>

<div class="paiement-container">
    <h2><i class="fas fa-credit-card"></i> Paiement</h2>

    <?php if (!empty($errors)): ?>
        <div class="err-box">
            <?php foreach ($errors as $err): ?><p><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($err); ?></p><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($confirme !== null): ?>
        <!-- ============ CONFIRMATION ENVOYÉE ============ -->
        <div class="success-box">
            <i class="fas fa-check-circle"></i>
            <h3>Paiement envoyé, en attente de vérification</h3>
            <p>Votre paiement a bien été enregistré avec la référence :</p>
            <div class="ref"><?php echo htmlspecialchars($confirme); ?></div>
            <p>Un administrateur vérifiera la transaction avant de valider la commande.</p>
            <a href="paiement.php?action=terminer" class="btn-home-ok"><i class="fas fa-home"></i> Retour à l'accueil</a>
        </div>
    <?php elseif ($etape === 2 && $operateurChoisi !== null): ?>
        <!-- ============ ÉTAPE 2 : CONFIRMATION ============ -->
        <a href="paiement.php?action=retour" class="btn-back"><i class="fas fa-arrow-left"></i> Retour au mode de paiement</a>

        <div class="recap">
            <span class="lbl">Total à payer</span>
            <span class="val"><?php echo number_format($commande['total'], 0, '.', ' '); ?> Ar</span>
        </div>

        <div class="dest-box">
            <div class="dest-lbl"><?php echo htmlspecialchars($operateurChoisi['libelle']); ?> - Destinataire</div>
            <span class="dest-nom"><?php echo htmlspecialchars($operateurChoisi['destinataire']); ?></span>
            <div class="dest-num">
                <code><?php echo htmlspecialchars($operateurChoisi['numeroDestinataire']); ?></code>
                <button type="button" class="btn-copy" data-label="Copier"
                        onclick="copierNumero(this, '<?php echo htmlspecialchars($operateurChoisi['numeroDestinataire'], ENT_QUOTES); ?>')">
                    <i class="fas fa-copy"></i> Copier
                </button>
            </div>
        </div>

        <form method="post" action="paiement.php">
            <input type="hidden" name="etape" value="2">
            <div class="champ reference">
                <label for="reference">Référence de transaction <span class="req">*</span></label>
                <input type="text" id="reference" name="reference" class="ref-input"
                       placeholder="45862486" autocomplete="off">
                <div class="help">Saisissez la référence de votre transaction (ex : 45862486).</div>
            </div>
            <button type="submit" class="btn-payer">
                <i class="fas fa-check"></i> Confirmer le paiement
            </button>
        </form>
    <?php else: ?>
        <!-- ============ ÉTAPE 1 : MODE + TÉLÉPHONE ============ -->
        <div class="recap">
            <span class="lbl">Total à payer</span>
            <span class="val"><?php echo number_format($commande['total'], 0, '.', ' '); ?> Ar</span>
        </div>

        <form method="post" action="paiement.php" onsubmit="return validerFormulaireLivraison()">
            <input type="hidden" name="etape" value="1">
            <div class="champ">
                <label>Mode de paiement <span class="req">*</span></label>
                <div class="op-group">
                    <?php foreach (getOperateursPaiement() as $code => $op): ?>
                        <label class="op-card">
                            <input type="radio" name="operateur" value="<?php echo $code; ?>" <?php echo $selectedOperateur === $code ? 'checked' : ''; ?>>
                            <span class="op-box">
                                <?php if (!empty($op['logo'])): ?>
                                    <img class="op-logo" src="<?php echo $op['logo']; ?>" alt="<?php echo $op['libelle']; ?>">
                                <?php else: ?>
                                    <i class="fas <?php echo $op['icone']; ?>"></i>
                                <?php endif; ?>
                                <span><?php echo $op['libelle']; ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="champ">
                <label for="telephone">Numéro de téléphone <span class="req">*</span></label>
                <div class="input-tel">
                    <i class="fas fa-phone"></i>
                    <input type="tel" id="telephone" name="telephone" placeholder="034 12 345 67"
                           value="<?php echo htmlspecialchars($telephone); ?>" autocomplete="tel">
                    <div class="help">Numéros malgaches. Préfixes : Mvola 034/038, Airtel 033, Orange Money 032/037.</div>
                </div>
            </div>

            <div class="champ">
                <label for="lieu_livraison">Lieu de livraison <span class="req">*</span></label>
                <div class="input-tel">
                    <i class="fas fa-location-dot"></i>
                    <input type="text" id="lieu_livraison" name="lieu_livraison" placeholder="Ex : Analakely, Antananarivo"
                           value="<?php echo htmlspecialchars($lieuLivraison); ?>" autocomplete="street-address">
                    <div class="help">Indiquez l'adresse de livraison ou choisissez-la sur la carte.</div>
                </div>
                <input type="hidden" name="coordonnees_livraison" id="coordonnees_livraison" value="<?php echo htmlspecialchars($coordonnees); ?>">
                <button type="button" class="btn-map" onclick="ouvrirCarte()"><i class="fas fa-map-marker-alt"></i> Choisir sur la carte</button>
            </div>

            <fieldset class="livraison-block">
                <legend><i class="fas fa-truck-fast"></i> Livraison</legend>

                <div class="champ">
                    <label for="date_livraison">Date de livraison souhaitée <span class="req">*</span></label>
                    <div class="input-tel">
                        <i class="fas fa-calendar-days"></i>
                        <input type="date" id="date_livraison" name="date_livraison"
                               min="<?php echo date('Y-m-d'); ?>"
                               value="<?php echo htmlspecialchars($dateLivraison); ?>" required>
                        <div class="help">Choisissez une date (aujourd'hui ou plus tard).</div>
                    </div>
                </div>

                <div class="champ">
                    <label>Créneau horaire souhaité <span class="req">*</span></label>
                    <div class="creneau-group">
                        <?php foreach ($creneauxLivraison as $creneauOption): ?>
                            <label class="creneau-card">
                                <input type="radio" name="creneau" value="<?php echo htmlspecialchars($creneauOption); ?>"
                                       <?php echo $creneau === $creneauOption ? 'checked' : ''; ?>>
                                <span class="creneau-box"><i class="fas fa-clock"></i> <?php echo htmlspecialchars($creneauOption); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="champ">
                    <label for="telephone_contact">Numéro de téléphone à contacter <span class="req">*</span></label>
                    <div class="input-tel">
                        <i class="fas fa-phone-volume"></i>
                        <input type="tel" id="telephone_contact" name="telephone_contact" placeholder="0345612358"
                               value="<?php echo htmlspecialchars($telephoneContact); ?>" autocomplete="tel">
                        <div class="help">Numéro malgache de 10 chiffres (ex : 0345612358).</div>
                    </div>
                </div>
            </fieldset>

            <button type="submit" class="btn-payer">
                <i class="fas fa-arrow-right"></i> Poursuivre le paiement
            </button>
        </form>
    <?php endif; ?>
</div>

<!-- Modal : choix du lieu de livraison sur la carte -->
<div class="map-modal" id="mapModal">
    <div class="map-modal-box">
        <div class="map-modal-head">
            <h3><i class="fas fa-map-marker-alt"></i> Choisir votre lieu de livraison</h3>
            <button type="button" class="map-modal-close" onclick="fermerCarte()">&times;</button>
        </div>
        <div class="map-search">
            <i class="fas fa-search"></i>
            <input type="text" id="mapSearchInput" placeholder="Rechercher une adresse ou un lieu..." autocomplete="off">
            <button type="button" id="btnMapSearch" onclick="rechercherLieu()" aria-label="Rechercher">
                <i class="fas fa-arrow-right"></i>
            </button>
        </div>
        <div id="mapLivraison"></div>
        <div class="map-modal-foot">
            <span class="map-coord" id="mapCoord">Position non définie</span>
            <button type="button" class="btn-map-ok" onclick="validerPosition()"><i class="fas fa-check"></i> Confirmer ce lieu</button>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
// =========================================
// CARTE DE LIVRAISON (Leaflet + OpenStreetMap)
// Centrée sur Antananarivo. Clic sur la carte = positionner le marqueur.
// =========================================
var mapLivraison = null;
var marqueurLivraison = null;
var positionChoisie = null;

function ouvrirCarte() {
    document.getElementById('mapModal').classList.add('open');
    if (mapLivraison === null) {
        mapLivraison = L.map('mapLivraison').setView([-18.8792, 47.5079], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(mapLivraison);

        // Marqueur initial : précédente position ou centre Antananarivo
        var coordsAvant = document.getElementById('coordonnees_livraison').value;
        var latInit = -18.8792, lngInit = 47.5079;
        if (coordsAvant.indexOf(',') !== -1) {
            var parts = coordsAvant.split(',');
            latInit = parseFloat(parts[0]);
            lngInit = parseFloat(parts[1]);
        }
        marqueurLivraison = L.marker([latInit, lngInit], { draggable: true }).addTo(mapLivraison);
        positionChoisie = { lat: latInit, lng: lngInit };
        mapLivraison.setView([latInit, lngInit], 15);
        afficherPosition();

        mapLivraison.on('click', function (e) {
            marqueurLivraison.setLatLng(e.latlng);
            positionChoisie = { lat: e.latlng.lat, lng: e.latlng.lng };
            afficherPosition();
        });
        marqueurLivraison.on('dragend', function () {
            var p = marqueurLivraison.getLatLng();
            positionChoisie = { lat: p.lat, lng: p.lng };
            afficherPosition();
        });
    }
    setTimeout(function () { if (mapLivraison) mapLivraison.invalidateSize(); }, 100);
}

function fermerCarte() {
    document.getElementById('mapModal').classList.remove('open');
}

function afficherPosition() {
    var el = document.getElementById('mapCoord');
    if (positionChoisie) {
        el.textContent = 'Latitude : ' + positionChoisie.lat.toFixed(6) + ' — Longitude : ' + positionChoisie.lng.toFixed(6);
    } else {
        el.textContent = 'Position non définie';
    }
}

function validerPosition() {
    if (!positionChoisie) { alert("Placez d'abord le marqueur sur la carte."); return; }
    var coordStr = positionChoisie.lat.toFixed(6) + ', ' + positionChoisie.lng.toFixed(6);
    document.getElementById('coordonnees_livraison').value = coordStr;
    var champ = document.getElementById('lieu_livraison');
    var remplirTexte = champ.value.trim() === '' || champ.value.indexOf('Latitude') === 0;
    if (remplirTexte) {
        champ.value = 'Latitude ' + positionChoisie.lat.toFixed(5) + ', Longitude ' + positionChoisie.lng.toFixed(5);
    }
    fermerCarte();
    // Recherche inverse : remplir l'adresse exacte si possible (sinon on garde les coordonnées)
    if (remplirTexte) {
        fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=' + positionChoisie.lat + '&lon=' + positionChoisie.lng + '&zoom=16')
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.display_name) {
                    champ.value = data.display_name;
                }
            })
            .catch(function () {});
    }
    champ.focus();
}

// =========================================
// RECHERCHE D'UNE ADRESSE / LIEU (Nominatim - OpenStreetMap)
// =========================================
function rechercherLieu() {
    var input = document.getElementById('mapSearchInput');
    var btn = document.getElementById('btnMapSearch');
    var q = (input.value || '').trim();
    if (!q) return;
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>'; }
    fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=5&countrycodes=mg&q=' + encodeURIComponent(q))
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (!data || data.length === 0) {
                alert("Aucun lieu trouvé. Essayez avec une adresse plus précise.");
                return;
            }
            var res = data[0];
            var lat = parseFloat(res.lat), lng = parseFloat(res.lon);
            mapLivraison.setView([lat, lng], 16);
            marqueurLivraison.setLatLng([lat, lng]);
            positionChoisie = { lat: lat, lng: lng };
            afficherPosition();
            if (res.display_name) input.value = res.display_name;
        })
        .catch(function () {
            alert("Erreur lors de la recherche. Vérifiez votre connexion internet.");
        })
        .finally(function () {
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-arrow-right"></i>'; }
        });
}
document.addEventListener('DOMContentLoaded', function () {
    var input = document.getElementById('mapSearchInput');
    if (input) {
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); rechercherLieu(); }
        });
    }
});
</script>

<script>
// =========================================
// VALIDATION CÔTÉ CLIENT DU BLOC LIVRAISON
// =========================================
function validerFormulaireLivraison() {
    var date = document.getElementById('date_livraison');
    var creneau = document.querySelector('input[name="creneau"]:checked');
    var telContact = document.getElementById('telephone_contact');
    var erreurs = [];

    // 1. Date de livraison : obligatoire et non passée
    if (!date.value) {
        erreurs.push('Veuillez choisir une date de livraison souhaitée.');
    } else {
        var aujourdHui = new Date();
        aujourdHui.setHours(0, 0, 0, 0);
        var dateChoisie = new Date(date.value + 'T00:00:00');
        if (dateChoisie < aujourdHui) {
            erreurs.push('La date de livraison ne peut pas être une date passée.');
        }
    }

    // 2. Créneau horaire : un seul choix obligatoire
    if (!creneau) {
        erreurs.push('Veuillez choisir un créneau horaire de livraison.');
    }

    // 3. Téléphone de contact : 10 chiffres malgache (normalisation identique au serveur)
    var tel = telContact.value.replace(/[\s\-.]/g, '');
    if (tel.indexOf('+261') === 0) tel = '0' + tel.slice(4);
    else if (tel.indexOf('00261') === 0) tel = '0' + tel.slice(5);
    if (!tel) {
        erreurs.push('Veuillez saisir le numéro de téléphone à contacter.');
    } else if (!/^03[2-9][0-9]{7}$/.test(tel)) {
        erreurs.push('Numéro de contact invalide. Un numéro malgache comporte 10 chiffres (ex : 0345612358).');
    }

    // 4. Coordonnées de livraison : si renseignées, format "lat, lng" valide
    var coordField = document.getElementById('coordonnees_livraison');
    if (coordField && coordField.value.trim() !== '') {
        if (!/^-?\d{1,2}(\.\d+)?\s*,\s*-?\d{1,3}(\.\d+)?$/.test(coordField.value.trim())) {
            erreurs.push('Coordonnées de livraison invalides. Rechoisissez le lieu sur la carte.');
        }
    }

    if (erreurs.length > 0) {
        alert(erreurs.join('\n'));
        return false;
    }
    return true;
}
</script>

<script>
// Copie un numéro dans le presse-papiers et affiche brièvement « Numéro copié ».
function copierNumero(btn, numero) {
    var restore = function () {
        var label = btn.getAttribute('data-label') || 'Copier';
        btn.innerHTML = '<i class="fas fa-copy"></i> ' + label;
        btn.classList.remove('copied');
    };
    var done = function () {
        btn.innerHTML = '<i class="fas fa-check"></i> Numéro copié';
        btn.classList.add('copied');
        setTimeout(restore, 1500);
    };
    function fallback() {
        var ta = document.createElement('textarea');
        ta.value = numero;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.focus();
        ta.select();
        try { document.execCommand('copy'); } catch (e) {}
        document.body.removeChild(ta);
        done();
    }
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(numero).then(done).catch(fallback);
    } else {
        fallback();
    }
}
</script>

<?php afficherFlash(); ?>
<script src="../../inc/toast.js"></script>
</body>
</html>