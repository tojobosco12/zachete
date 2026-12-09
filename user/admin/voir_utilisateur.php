<?php
session_start();
require_once '../../inc/fonction.php';
$con = connect();

if (!estAdmin()) {
    die("Accès refusé. Vous devez être administrateur.");
}

$idRoleVendeur = obtenirIdRoleVendeur();
$idUser = (int) ($_GET['id'] ?? 0);

$res = mysqli_query($con, "SELECT u.*, r.libelle AS nom_role FROM utilisateur u
                           LEFT JOIN roleUtilisateur r ON u.idRole = r.idRole
                           WHERE u.idUtilisateur = $idUser");
$user = $res ? mysqli_fetch_assoc($res) : null;
if (!$user) {
    die("Utilisateur introuvable.");
}

// ---- Promotion client -> vendeur ----
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['promouvoir'])) {
    mysqli_query($con, "UPDATE utilisateur SET idRole = $idRoleVendeur, statutVendeur = 'EN_ATTENTE' WHERE idUtilisateur = $idUser");
    header('Location: gerer_vendeur.php?id=' . $idUser);
    exit;
}

$estVendeur = (int) $user['idRole'] === (int) $idRoleVendeur;
$estAdminRole = (int) $user['idRole'] === (int) obtenirIdRoleAdmin();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin | Profil de l'utilisateur</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/admin.css'); ?>">
    <style>
        .role-client { background: #eaf2f8; color: #2980b9; }
        .role-admin { background: #fce4d6; color: #d35400; }
        .role-vendeur { background: #fdeaea; color: #e74c3c; }
        .statut-enattente { background: #fef9e7; color: #f39c12; }
        .statut-actif { background: #e8f8f5; color: #27ae60; }
        .statut-suspendu { background: #fadbd8; color: #e74c3c; }
        .avatar { width: 96px; height: 96px; border-radius: 50%; object-fit: cover; border: 3px solid #eee; }
    </style>
</head>
<body>

    <?php include('../../inc/admin_sidebar.php'); ?>

    <div class="content">
        <a href="gestion_utilisateurs.php" style="color:#e74c3c;text-decoration:none;font-weight:700;">&larr; Retour aux utilisateurs</a>
        <h1>Profil : <?php echo htmlspecialchars($user['nom']); ?></h1>

        <div class="table-container" style="text-align:center;">
            <?php
                $photo = !empty($user['urlPhoto']) ? url($user['urlPhoto']) : 'https://cdn-icons-png.flaticon.com/512/149/149071.png';
            ?>
            <img src="<?php echo $photo; ?>" class="avatar" alt="Photo de profil"><br>
            <h2 style="border:none;"><?php echo htmlspecialchars($user['nom']); ?></h2>
            <?php if ($estVendeur): ?>
                <span class="badge role-vendeur">Vendeur</span>
            <?php elseif ($estAdminRole): ?>
                <span class="badge role-admin">Admin</span>
            <?php else: ?>
                <span class="badge role-client">Client</span>
            <?php endif; ?>
        </div>

        <div class="table-container">
            <h2>Informations</h2>
            <table>
                <tbody>
                    <tr>
                        <td style="width:220px;"><strong>Email</strong></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Téléphone</strong></td>
                        <td><?php echo htmlspecialchars($user['telephone'] ?: '—'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Genre</strong></td>
                        <td><?php echo htmlspecialchars($user['Genre']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Membre depuis</strong></td>
                        <td><?php echo date('d/m/Y', strtotime($user['dateCreation'])); ?></td>
                    </tr>
                    <?php if ($estVendeur): ?>
                        <tr>
                            <td><strong>Statut vendeur</strong></td>
                            <td>
                                <?php if ($user['statutVendeur'] === 'ACTIF'): ?>
                                    <span class="badge statut-actif">Actif</span>
                                <?php elseif ($user['statutVendeur'] === 'SUSPENDU'): ?>
                                    <span class="badge statut-suspendu">Suspendu</span>
                                <?php else: ?>
                                    <span class="badge statut-enattente">En attente de validation</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <div style="margin-top:18px;">
                <?php if (!$estVendeur && !$estAdminRole): ?>
                    <form method="POST" onsubmit="return confirm('Promouvoir cet utilisateur en vendeur ? Le compte devra être validé.');">
                        <button type="submit" name="promouvoir" class="btn-update"><i class="fas fa-store"></i> Promouvoir en vendeur</button>
                    </form>
                <?php elseif ($estVendeur): ?>
                    <a href="gerer_vendeur.php?id=<?php echo $user['idUtilisateur']; ?>" class="btn-update" style="text-decoration:none;display:inline-block;">
                        <i class="fas fa-user-cog"></i> Gérer ce vendeur
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

</body>
</html>