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

// ---- Mise à jour des informations de la boutique ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'modifier') {
    $boutiqueNom = trim($_POST['boutiqueNom'] ?? '');
    $boutiqueDescription = trim($_POST['boutiqueDescription'] ?? '');
    $boutiqueAdresse = trim($_POST['boutiqueAdresse'] ?? '');
    $erreurs = [];

    if ($boutiqueNom === '') {
        $erreurs[] = 'Le nom de la boutique est obligatoire.';
    }

    $logo = null;
    if (!empty($_FILES['boutiqueLogo']['name'])) {
        $logo = uploaderImage($_FILES['boutiqueLogo'], 'uploads/boutiques', 'logo');
        if ($logo === false) {
            $erreurs[] = 'Logo invalide. Formats acceptés : jpg, jpeg, png, gif, webp.';
        }
    }

    if (empty($erreurs)) {
        $nomE = mysqli_real_escape_string($con, $boutiqueNom);
        $descE = mysqli_real_escape_string($con, $boutiqueDescription);
        $adrE = mysqli_real_escape_string($con, $boutiqueAdresse);
        $sql = "UPDATE utilisateur SET boutiqueNom = '$nomE', boutiqueDescription = '$descE', boutiqueAdresse = '$adrE'";
        if ($logo !== null) {
            $sql .= ", boutiqueLogo = '" . mysqli_real_escape_string($con, $logo) . "'";
        }
        $sql .= " WHERE idUtilisateur = $idVendeur";
        mysqli_query($con, $sql);
        flash('Boutique mise à jour avec succès.', 'success');
    } else {
        flash(implode(' ', $erreurs), 'error');
    }
    header('Location: boutique.php');
    exit;
}

$res = mysqli_query($con, "SELECT * FROM utilisateur WHERE idUtilisateur = $idVendeur");
$boutique = mysqli_fetch_assoc($res);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ma boutique | Espace vendeur</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/vendeur.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('css/toast.css'); ?>">
</head>
<body>

    <?php include('../../inc/vendeur_sidebar.php'); ?>

    <div class="content">
        <h1><i class="fas fa-store"></i> Ma boutique</h1>

        <div class="form-container">
            <h2>Informations de la boutique</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="modifier">
                <div class="form-group">
                    <label>Nom de la boutique *</label>
                    <input type="text" name="boutiqueNom" value="<?php echo htmlspecialchars($boutique['boutiqueNom'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Description de la boutique</label>
                    <textarea name="boutiqueDescription" rows="4"><?php echo htmlspecialchars($boutique['boutiqueDescription'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label>Adresse de la boutique</label>
                    <input type="text" name="boutiqueAdresse" value="<?php echo htmlspecialchars($boutique['boutiqueAdresse'] ?? ''); ?>" placeholder="Ex : Analakely, Antananarivo">
                </div>
                <div class="form-group">
                    <label>Logo de la boutique</label>
                    <input type="file" name="boutiqueLogo" accept="image/*">
                    <div class="form-hint">Formats : jpg, jpeg, png, gif, webp. Laisser vide pour conserver le logo actuel.</div>
                    <?php if (!empty($boutique['boutiqueLogo'])): ?>
                        <img src="<?php echo url($boutique['boutiqueLogo']); ?>" class="boutique-logo" alt="Logo boutique" style="margin-top:10px;">
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn-submit">Enregistrer</button>
            </form>
        </div>
    </div>

    <?php afficherFlash(); ?>
    <?php afficherFlash(); ?>
    <script src="<?php echo url('inc/toast.js'); ?>"></script>
</body>
</html>