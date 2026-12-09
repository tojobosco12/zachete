<?php
session_start();
include("../inc/connexion.php");
include("../inc/fonction.php");
$con = connect();

$idProduit = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$idUser = isset($_SESSION['id_utilisateur']) ? (int) $_SESSION['id_utilisateur'] : null;

function flashEtRedirection($msg, $type, $idProduit) {
    $_SESSION['flash'] = $msg;
    $_SESSION['flash_type'] = $type;
    header("Location: detail_produit.php?id=" . (int) $idProduit);
    exit();
}

// Rend des étoiles FontAwesome selon une valeur (supporte les demi-étoiles)
function etoilesHtml($valeur, $max = 5) {
    $valeur = (float) $valeur;
    $html = '';
    for ($i = 1; $i <= $max; $i++) {
        if ($valeur >= $i - 0.25) {
            $cls = 'fa-solid fa-star';
        } elseif ($valeur >= $i - 0.75) {
            $cls = 'fa-solid fa-star-half-stroke';
        } else {
            $cls = 'fa-regular fa-star';
        }
        $html .= '<i class="' . $cls . '"></i>';
    }
    return $html;
}

// --- Traitement des avis (POST) ---
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $idProduit > 0) {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'ajouter' && $idUser !== null) {
        $note = (int) ($_POST['note'] ?? 0);
        $commentaire = trim((string) ($_POST['commentaire'] ?? ''));

        if ($note < 1 || $note > 5) {
            flashEtRedirection("Veuillez choisir une note entre 1 et 5 étoiles.", 'error', $idProduit);
        }
        if (mb_strlen($commentaire) > 1000) {
            flashEtRedirection("Le commentaire ne doit pas dépasser 1000 caractères.", 'error', $idProduit);
        }

        // Vérifier que le produit existe
        $stmt = mysqli_prepare($con, "SELECT idProduit FROM produit WHERE idProduit = ?");
        mysqli_stmt_bind_param($stmt, "i", $idProduit);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if (!mysqli_fetch_assoc($res)) {
            flashEtRedirection("Produit introuvable.", 'error', $idProduit);
        }

        // Avis déjà existant de cet utilisateur pour ce produit ?
        $idAvis = null;
        $stmt = mysqli_prepare($con, "SELECT idAvis FROM avis WHERE idProduit = ? AND idUtilisateur = ?");
        mysqli_stmt_bind_param($stmt, "ii", $idProduit, $idUser);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($row = mysqli_fetch_assoc($res)) {
            $idAvis = (int) $row['idAvis'];
        }

        if ($idAvis !== null) {
            $stmt = mysqli_prepare($con, "UPDATE avis SET note = ?, commentaire = ?, dateAvis = NOW() WHERE idAvis = ?");
            mysqli_stmt_bind_param($stmt, "isi", $note, $commentaire, $idAvis);
        } else {
            $stmt = mysqli_prepare($con, "INSERT INTO avis (note, commentaire, idProduit, idUtilisateur) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "isii", $note, $commentaire, $idProduit, $idUser);
        }

        if (mysqli_stmt_execute($stmt)) {
            flashEtRedirection("Merci, votre avis a été enregistré.", 'success', $idProduit);
        }
        flashEtRedirection("Erreur lors de l'enregistrement de votre avis.", 'error', $idProduit);
    }

    if ($action === 'supprimer' && $idUser !== null) {
        $idAvis = (int) ($_POST['id_avis'] ?? 0);
        if ($idAvis > 0) {
            $stmt = mysqli_prepare($con, "DELETE FROM avis WHERE idAvis = ? AND idUtilisateur = ?");
            mysqli_stmt_bind_param($stmt, "ii", $idAvis, $idUser);
            if (mysqli_stmt_execute($stmt) && mysqli_affected_rows($con) > 0) {
                flashEtRedirection("Votre avis a été supprimé.", 'success', $idProduit);
            }
        }
        flashEtRedirection("Impossible de supprimer cet avis.", 'error', $idProduit);
    }
}

// --- Chargement du produit ---
$produit = null;
$categories = [];
$stats = ['nb' => 0, 'moyenne' => 0.0];
$avisList = [];
$monAvis = null;

if ($idProduit > 0) {
    $stmt = mysqli_prepare($con, "SELECT * FROM produit WHERE idProduit = ?");
    mysqli_stmt_bind_param($stmt, "i", $idProduit);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $produit = mysqli_fetch_assoc($res);

    if ($produit) {
        $categories = getCategoriesForProduct($con, $idProduit);

        // Note moyenne + nombre de notes
        $stmt = mysqli_prepare($con, "SELECT COUNT(*) AS nb, COALESCE(AVG(note), 0) AS moyenne FROM avis WHERE idProduit = ?");
        mysqli_stmt_bind_param($stmt, "i", $idProduit);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($row = mysqli_fetch_assoc($res)) {
            $stats['nb'] = (int) $row['nb'];
            $stats['moyenne'] = (float) $row['moyenne'];
        }

        // Liste des avis (avec le nom du client)
        $stmt = mysqli_prepare($con,
            "SELECT a.idAvis, a.note, a.commentaire, a.dateAvis, a.idUtilisateur, u.nom
             FROM avis a
             INNER JOIN utilisateur u ON u.idUtilisateur = a.idUtilisateur
             WHERE a.idProduit = ?
             ORDER BY a.dateAvis DESC");
        mysqli_stmt_bind_param($stmt, "i", $idProduit);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $avisList[] = $row;
        }

        // Avis de l'utilisateur connecté (pour pré-remplir le formulaire)
        if ($idUser !== null) {
            $stmt = mysqli_prepare($con, "SELECT idAvis, note, commentaire FROM avis WHERE idProduit = ? AND idUtilisateur = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, "ii", $idProduit, $idUser);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if ($row = mysqli_fetch_assoc($res)) {
                $monAvis = $row;
            }
        }
    }
}

$cart_count = getCartCountForCurrentUser($con);

// Liens
$lienPanier = '';
$lienWhatsapp = '';
if ($produit) {
    $lienPanier = url('user/client/ajouter_au_panier.php?id=' . $idProduit . '&quantite=1');
    $msgWhatsapp = "Bonjour, je suis intéressé par le produit " . $produit['libelle'] . ".";
    $lienWhatsapp = "https://wa.me/261345371276?text=" . rawurlencode($msgWhatsapp);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détail produit | Zachète</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/shop.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('css/toast.css'); ?>">
    <link rel="icon" type="image/png" size="32*32" href="favicon.png">
</head>
<body>

    <?php include('../inc/header_nav.php'); ?>

    <?php if (!$produit): ?>
        <section class="detail-error">
            <i class="fas fa-box-open"></i>
            <h2>Produit introuvable</h2>
            <p>Ce produit n'existe pas ou a été retiré de la boutique.</p>
            <a href="<?php echo url('acceuil/'); ?>" class="btn-back-detail">
                <i class="fas fa-arrow-left"></i> Retour à l'accueil
            </a>
        </section>
    <?php else: ?>

    <section class="product-detail">
        <a href="<?php echo url('acceuil/'); ?>" class="btn-back-detail">
            <i class="fas fa-arrow-left"></i> Retour à l'accueil
        </a>

        <div class="product-detail__layout">
            <div class="product-detail__image">
                <?php if (!empty($produit['urlPhoto'])): ?>
                    <img src="<?php echo htmlspecialchars(url($produit['urlPhoto'])); ?>" alt="<?php echo htmlspecialchars($produit['libelle']); ?>">
                <?php else: ?>
                    <div class="detail-no-image"><i class="fas fa-image"></i></div>
                <?php endif; ?>
            </div>

            <div class="product-detail__info">
                <h1><?php echo htmlspecialchars($produit['libelle']); ?></h1>

                <?php if (!empty($categories)): ?>
                    <div class="categories">
                        <?php foreach ($categories as $libelleCat): ?>
                            <span class="categorie-badge"><?php echo htmlspecialchars($libelleCat); ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <p class="product-detail__price"><?php echo number_format((float) $produit['prix'], 0, ',', ' '); ?> Ar</p>

                <p class="product-detail__stock <?php echo $produit['stock'] > 0 ? 'in' : 'out'; ?>">
                    <?php if ($produit['stock'] > 0): ?>
                        <i class="fas fa-check-circle"></i> En stock : <?php echo (int) $produit['stock']; ?> disponible(s)
                    <?php else: ?>
                        <i class="fas fa-times-circle"></i> Rupture de stock
                    <?php endif; ?>
                </p>

                <div class="product-detail__desc">
                    <?php echo nl2br(htmlspecialchars($produit['description'])); ?>
                </div>

                <?php if ($produit['stock'] > 0): ?>
                    <div class="product-detail__buy">
                        <div class="qty-selector">
                            <button type="button" class="qty-btn" id="qtyMinus" aria-label="Diminuer la quantité"><i class="fas fa-minus"></i></button>
                            <input type="number" id="qtyInput" value="1" min="1" max="<?php echo (int) $produit['stock']; ?>">
                            <button type="button" class="qty-btn" id="qtyPlus" aria-label="Augmenter la quantité"><i class="fas fa-plus"></i></button>
                        </div>
                        <a id="addToCartLink" class="add-to-cart" data-max="<?php echo (int) $produit['stock']; ?>" href="<?php echo $lienPanier; ?>">
                            <i class="fas fa-cart-plus"></i> Ajouter au panier
                        </a>
                    </div>
                <?php endif; ?>

                <a class="btn-whatsapp" href="<?php echo $lienWhatsapp; ?>" target="_blank" rel="noopener">
                    <i class="fab fa-whatsapp"></i> Contacter le vendeur
                </a>
            </div>
        </div>

        <div class="avis-section" id="avisSection">
            <h2 class="section-title">Avis des clients</h2>

            <div class="avis-summary">
                <div class="avis-summary__stars stars"><?php echo etoilesHtml($stats['moyenne']); ?></div>
                <div class="avis-summary__note"><?php echo number_format($stats['moyenne'], 1, ',', ' '); ?> / 5</div>
                <div class="avis-summary__count"><?php echo (int) $stats['nb']; ?> avis</div>
            </div>

            <?php if ($idUser !== null): ?>
                <div class="avis-form" id="avisFormScroll">
                    <h3><?php echo $monAvis ? 'Modifier mon avis' : 'Donner mon avis'; ?></h3>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="ajouter">
                        <div class="avis-form__field">
                            <label>Votre note <span class="req">*</span></label>
                            <div class="note-input">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <input type="radio" name="note" id="note<?php echo $i; ?>" value="<?php echo $i; ?>"
                                        <?php echo ($monAvis && (int) $monAvis['note'] === $i) ? 'checked' : ''; ?> required>
                                    <label for="note<?php echo $i; ?>" title="<?php echo $i; ?> étoile(s)"><i class="fas fa-star"></i></label>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <div class="avis-form__field">
                            <label for="commentaire">Votre commentaire (facultatif)</label>
                            <textarea name="commentaire" id="commentaire" maxlength="1000" placeholder="Partagez votre expérience avec ce produit..."><?php echo $monAvis ? htmlspecialchars($monAvis['commentaire']) : ''; ?></textarea>
                        </div>
                        <button type="submit" class="avis-form__submit">
                            <?php echo $monAvis ? 'Mettre à jour mon avis' : 'Publier mon avis'; ?>
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <p class="avis-login">
                    <a href="<?php echo url('page/login.php'); ?>">Connectez-vous</a> pour donner une note et laisser un avis.
                </p>
            <?php endif; ?>

            <?php if (empty($avisList)): ?>
                <p class="avis-empty">Aucun avis pour le moment. Soyez le premier à donner votre avis !</p>
            <?php else: ?>
                <div class="avis-list">
                    <?php foreach ($avisList as $avis): ?>
                        <div class="avis-card">
                            <div class="avis-card__head">
                                <span class="avis-card__author"><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($avis['nom']); ?></span>
                                <span class="avis-card__stars stars"><?php echo etoilesHtml($avis['note']); ?></span>
                                <span class="avis-card__date"><?php echo date('d/m/Y', strtotime($avis['dateAvis'])); ?></span>
                                <?php if ($idUser !== null && (int) $avis['idUtilisateur'] === $idUser): ?>
                                    <span class="avis-card__actions">
                                        <button type="button" class="avis-edit-btn" onclick="document.getElementById('avisFormScroll').scrollIntoView({behavior:'smooth'});">Modifier</button>
                                        <form method="POST" action="" class="avis-delete-form" onsubmit="return confirm('Supprimer votre avis ?');">
                                            <input type="hidden" name="action" value="supprimer">
                                            <input type="hidden" name="id_avis" value="<?php echo (int) $avis['idAvis']; ?>">
                                            <button type="submit" class="avis-delete-btn">Supprimer</button>
                                        </form>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($avis['commentaire'])): ?>
                                <p class="avis-card__comment"><?php echo nl2br(htmlspecialchars($avis['commentaire'])); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php endif; ?>

    <script>
        window.CART_LOGGED_IN = <?php echo $idUser !== null ? 'true' : 'false'; ?>;
    </script>
    <script>
        (function () {
            var qtyInput = document.getElementById('qtyInput');
            var qtyMinus = document.getElementById('qtyMinus');
            var qtyPlus = document.getElementById('qtyPlus');
            var addLink = document.getElementById('addToCartLink');
            if (!qtyInput || !addLink) return;

            var maxQty = parseInt(addLink.getAttribute('data-max'), 10) || 1;

            function updateHref() {
                var q = parseInt(qtyInput.value, 10) || 1;
                addLink.href = addLink.href.replace(/([?&]quantite=)\d+/, '$1' + q);
            }

            qtyMinus.addEventListener('click', function () {
                var v = parseInt(qtyInput.value, 10) || 1;
                if (v > 1) { qtyInput.value = v - 1; updateHref(); }
            });

            qtyPlus.addEventListener('click', function () {
                var v = parseInt(qtyInput.value, 10) || 1;
                if (v < maxQty) { qtyInput.value = v + 1; updateHref(); }
            });

            qtyInput.addEventListener('change', function () {
                var v = Math.max(1, Math.min(maxQty, parseInt(qtyInput.value, 10) || 1));
                qtyInput.value = v;
                updateHref();
            });
        })();
    </script>
    <script src="<?php echo url('inc/toast.js'); ?>"></script>
    <script src="<?php echo url('inc/cart_ajax.js'); ?>"></script>

    <?php if (isset($_SESSION['flash'])): ?>
        <script>
            showToast(<?php echo json_encode($_SESSION['flash'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>, <?php echo json_encode($_SESSION['flash_type'] ?? 'success', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);
        </script>
        <?php unset($_SESSION['flash'], $_SESSION['flash_type']); ?>
    <?php endif; ?>

    <?php include('../inc/cart_widget.php'); ?>

</body>
</html>