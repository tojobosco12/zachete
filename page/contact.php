<?php
session_start();
include('../inc/connexion.php');
include('../inc/fonction.php');
$con = connect();

// Nombre d'articles dans le panier
$cart_count = getCartCountForCurrentUser($con);

// Pré-remplissage pour l'utilisateur connecté
$userNom = '';
$userEmail = '';
$idUserSession = isset($_SESSION['id_utilisateur']) ? (int) $_SESSION['id_utilisateur'] : null;
if ($idUserSession !== null) {
    $stmt = mysqli_prepare($con, "SELECT nom, email FROM utilisateur WHERE idUtilisateur = ?");
    mysqli_stmt_bind_param($stmt, "i", $idUserSession);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($res)) {
        $userNom = $row['nom'];
        $userEmail = $row['email'];
    }
}

$formNom = $userNom;
$formEmail = $userEmail;
$formObjet = '';
$formMsg = '';
$erreurContact = '';

// Traitement du formulaire à l'envoi
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $formNom = trim((string) ($_POST['nom'] ?? ''));
    $formEmail = trim((string) ($_POST['email'] ?? ''));
    $formObjet = trim((string) ($_POST['objet'] ?? ''));
    $formMsg = trim((string) ($_POST['message'] ?? ''));

    // Anti-spam (honeypot) : si rempli, on simule un succès sans enregistrer
    if (!empty($_POST['website'])) {
        $_SESSION['flash'] = "Votre message a été envoyé avec succès !";
        $_SESSION['flash_type'] = 'success';
        header("Location: contact.php");
        exit();
    }

    // Délai minimum entre deux envois (5 secondes)
    if (isset($_SESSION['contact_last_send']) && time() - (int) $_SESSION['contact_last_send'] < 5) {
        $erreurContact = "Veuillez patienter quelques secondes avant d'envoyer un nouveau message.";
    }

    // Limite de 3 messages par heure et par IP
    if ($erreurContact === '') {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $stmt = mysqli_prepare($con, "SELECT COUNT(*) AS nb FROM contact WHERE ip = ? AND dateEnvoi > NOW() - INTERVAL 1 HOUR");
        mysqli_stmt_bind_param($stmt, "s", $ip);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $nb = (int) (mysqli_fetch_assoc($res)['nb'] ?? 0);
        if ($nb >= 3) {
            $erreurContact = "Vous avez déjà envoyé 3 messages cette heure. Veuillez réessayer plus tard.";
        }
    }

    // Validation des champs
    if ($erreurContact === '') {
        if ($formNom === '' || mb_strlen($formNom) > 100) {
            $erreurContact = "Veuillez saisir un nom valide (max 100 caractères).";
        } elseif (!filter_var($formEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($formEmail) > 100) {
            $erreurContact = "Veuillez saisir une adresse email valide.";
        } elseif (mb_strlen($formObjet) > 100) {
            $erreurContact = "Le sujet est trop long (max 100 caractères).";
        } elseif ($formMsg === '' || mb_strlen($formMsg) > 2000) {
            $erreurContact = "Le message est obligatoire (max 2000 caractères).";
        }
    }

    // Enregistrement (requête préparée, anti-injection)
    if ($erreurContact === '') {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $stmt = mysqli_prepare($con, "INSERT INTO contact (nom, email, objet, message, ip, idUtilisateur) VALUES (?, ?, ?, ?, ?, ?)");
        if ($idUserSession !== null) {
            mysqli_stmt_bind_param($stmt, "sssssi", $formNom, $formEmail, $formObjet, $formMsg, $ip, $idUserSession);
        } else {
            $nul = null;
            mysqli_stmt_bind_param($stmt, "sssssi", $formNom, $formEmail, $formObjet, $formMsg, $ip, $nul);
        }
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['contact_last_send'] = time();
            $_SESSION['flash'] = "Votre message a été envoyé avec succès !";
            $_SESSION['flash_type'] = 'success';
            header("Location: contact.php");
            exit();
        }
        $erreurContact = "Une erreur est survenue lors de l'envoi. Veuillez réessayer.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contactez-nous | Zachète</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/shop.css'); ?>?v=8">
    <link rel="stylesheet" href="<?php echo url('css/toast.css'); ?>?v=8">
    <link rel="icon" type="image/png" size="32*32" href="favicon.png">
</head>
<body>

<?php include('../inc/header_nav.php'); ?>

<div class="contact-page">
    <div class="contact-container">
        <aside class="contact-info">
            <h2><i class="fas fa-headset"></i> Nos Coordonnées</h2>

            <div class="contact-info-item">
                <i class="fas fa-map-marker-alt"></i>
                <div>
                    <div class="contact-info-label">Adresse</div>
                    <span>Ambohipo, Antananarivo 101</span>
                </div>
            </div>

            <div class="contact-info-item">
                <i class="fas fa-phone-alt"></i>
                <div>
                    <div class="contact-info-label">Téléphone</div>
                    <a href="tel:+261339078404">+261 33 90 784 04</a><br>
                    <a href="tel:+261345371276">+261 34 53 712 76</a>
                </div>
            </div>

            <div class="contact-info-item">
                <i class="fas fa-envelope"></i>
                <div>
                    <div class="contact-info-label">Email</div>
                    <a href="mailto:Zachete17@gmail.com">Zachete17@gmail.com</a>
                </div>
            </div>

            <div class="contact-info-item">
                <i class="fab fa-whatsapp"></i>
                <div>
                    <div class="contact-info-label">WhatsApp</div>
                    <a href="https://wa.me/261339078404?text=<?php echo rawurlencode("Bonjour, je souhaite avoir des informations sur vos produits."); ?>" target="_blank" rel="noopener">Écrire sur WhatsApp</a>
                </div>
            </div>

            <div class="contact-info-item">
                <i class="fas fa-clock"></i>
                <div>
                    <div class="contact-info-label">Horaires</div>
                    <span>Lun - Ven, 9h - 18h</span>
                </div>
            </div>
        </aside>

        <div class="contact-form-card">
            <h2>Envoyez <span>un message</span></h2>

            <form method="POST" action="" id="contactForm">
                <div class="hp-field" aria-hidden="true">
                    <label for="website">Ne pas remplir ce champ</label>
                    <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                </div>

                <div class="form-group">
                    <label for="nom">Nom complet <span class="req">*</span></label>
                    <input type="text" id="nom" name="nom" placeholder="Votre nom..." maxlength="100" required value="<?php echo htmlspecialchars($formNom); ?>">
                </div>

                <div class="form-group">
                    <label for="email">Email <span class="req">*</span></label>
                    <input type="email" id="email" name="email" placeholder="votre@email.com" maxlength="100" required value="<?php echo htmlspecialchars($formEmail); ?>">
                </div>

                <div class="form-group">
                    <label for="objet">Sujet (facultatif)</label>
                    <select id="objet" name="objet">
                        <option value="" <?php echo $formObjet === '' ? 'selected' : ''; ?>>Choisir un sujet...</option>
                        <option value="Question generale" <?php echo $formObjet === 'Question generale' ? 'selected' : ''; ?>>Question générale</option>
                        <option value="Commande / Livraison" <?php echo $formObjet === 'Commande / Livraison' ? 'selected' : ''; ?>>Commande / Livraison</option>
                        <option value="Reclamation" <?php echo $formObjet === 'Reclamation' ? 'selected' : ''; ?>>Réclamation</option>
                        <option value="Partenariat" <?php echo $formObjet === 'Partenariat' ? 'selected' : ''; ?>>Partenariat</option>
                        <option value="Autre" <?php echo $formObjet === 'Autre' ? 'selected' : ''; ?>>Autre</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="message">Message <span class="req">*</span></label>
                    <textarea id="message" name="message" maxlength="2000" placeholder="Comment pouvons-nous vous aider ?" required><?php echo htmlspecialchars($formMsg); ?></textarea>
                </div>

                <button type="submit" class="contact-submit" id="btnContact">
                    <i class="fas fa-paper-plane"></i> Envoyer le message
                </button>
            </form>
        </div>
    </div>
</div>

<script>window.CART_LOGGED_IN = <?php echo $idUserSession !== null ? 'true' : 'false'; ?>;</script>
<script src="<?php echo url('inc/toast.js'); ?>?v=8"></script>
<script src="<?php echo url('inc/cart_ajax.js'); ?>?v=8"></script>
<script>
    // État "Envoi..." + blocage des doubles envois
    (function () {
        var form = document.getElementById('contactForm');
        var btn = document.getElementById('btnContact');
        if (!form || !btn) return;
        form.addEventListener('submit', function () {
            if (form.checkValidity()) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Envoi en cours...';
            }
        });
    })();
</script>

<?php if (isset($_SESSION['flash'])): ?>
    <script>
        showToast(<?php echo json_encode($_SESSION['flash'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>, <?php echo json_encode($_SESSION['flash_type'] ?? 'success', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);
    </script>
    <?php unset($_SESSION['flash'], $_SESSION['flash_type']); ?>
<?php elseif ($erreurContact !== ''): ?>
    <script>
        showToast(<?php echo json_encode($erreurContact, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>, 'error');
    </script>
<?php endif; ?>

<?php include('../inc/cart_widget.php'); ?>

</body>
</html>
