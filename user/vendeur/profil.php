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

// ---- Mise à jour du profil personnel ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'modifier') {
    $nom = trim($_POST['nom'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $erreurs = [];

    if ($nom === '') {
        $erreurs[] = 'Le nom est obligatoire.';
    }
    if ($telephone !== '' && !validerTelephoneMalagasy($telephone)) {
        $erreurs[] = 'Téléphone invalide (format : 0x xxxxxxx, 10 chiffres).';
    }

    if (empty($erreurs)) {
        $nomE = mysqli_real_escape_string($con, $nom);
        $telE = mysqli_real_escape_string($con, $telephone);
        mysqli_query($con, "UPDATE utilisateur SET nom = '$nomE', telephone = '$telE' WHERE idUtilisateur = $idVendeur");
        $_SESSION['nom_utilisateur'] = $nom;
        flash('Profil mis à jour avec succès.', 'success');
    } else {
        flash(implode(' ', $erreurs), 'error');
    }
    header('Location: profil.php');
    exit;
}

$res = mysqli_query($con, "SELECT u.*, r.libelle AS nom_role FROM utilisateur u
                           LEFT JOIN roleUtilisateur r ON u.idRole = r.idRole
                           WHERE u.idUtilisateur = $idVendeur");
$user = mysqli_fetch_assoc($res);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon profil | Espace vendeur</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/vendeur.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('css/toast.css'); ?>">
</head>
<body>

    <?php include('../../inc/vendeur_sidebar.php'); ?>

    <div class="content">
        <h1><i class="fas fa-user"></i> Mon profil</h1>

        <div class="table-container">
            <h2>Mes informations</h2>
            <table>
                <tbody>
                    <tr>
                        <td style="width:220px;"><strong>Email</strong></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Rôle</strong></td>
                        <td><span class="badge badge-ACTIF">Vendeur</span></td>
                    </tr>
                    <tr>
                        <td><strong>Statut du compte vendeur</strong></td>
                        <td>
                            <?php if ($user['statutVendeur'] === 'ACTIF'): ?>
                                <span class="badge badge-ACTIF">Actif</span>
                            <?php elseif ($user['statutVendeur'] === 'EN_ATTENTE'): ?>
                                <span class="badge badge-EN_ATTENTE">En attente de validation</span>
                            <?php else: ?>
                                <span class="badge badge-SUSPENDU">Suspendu</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="form-container">
            <h2>Modifier mon profil</h2>
            <form method="POST">
                <input type="hidden" name="action" value="modifier">
                <div class="form-group">
                    <label>Nom complet *</label>
                    <input type="text" name="nom" value="<?php echo htmlspecialchars($user['nom']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Téléphone</label>
                    <input type="text" name="telephone" value="<?php echo htmlspecialchars($user['telephone'] ?? ''); ?>" placeholder="034 00 000 00">
                    <div class="form-hint">Ce numéro sera utilisé pour les livraisons de vos commandes.</div>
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