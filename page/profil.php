<?php
session_start();
require_once "../inc/fonction.php"; // Ton fichier avec la fonction connect()

// 1. On récupère la connexion
$con = connect();

// 2. Vérification de la connexion de l'utilisateur
if (!isset($_SESSION['id_utilisateur'])) {
    // Si l'utilisateur n'est pas connecté, on le redirige vers la page de login
    header("Location: login.php");
    exit();
}

$idUser = $_SESSION['id_utilisateur'];
$idRoleClient = (int) getRoleIdByLibelle('client');
$idRoleVendeur = (int) obtenirIdRoleVendeur();

// 3. Récupération des infos de l'utilisateur dans la base bosco
$sql = "SELECT u.*, r.libelle as nom_role
        FROM utilisateur u
        LEFT JOIN roleUtilisateur r ON u.idRole = r.idRole
        WHERE u.idUtilisateur = $idUser";

$res = mysqli_query($con, $sql);
$user = mysqli_fetch_assoc($res);

// Est-ce un client (pas encore vendeur) ?
$estClient = (int) $user['idRole'] === $idRoleClient;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil | Zachète</title>
    <!-- Google Fonts pour une typographie plus moderne -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" type="image/png" size="32*32" href="favicon.png">

    <style>
        /* Modifie ces variables pour changer toutes les couleurs du site d'un coup */
        :root {
            --bg-dark: #0f111a;          /* Fond général de la page */
            --card-bg: #151824;          /* Fond du conteneur profil */
            --primary: #0072ff;          /* Couleur principale (Bleu) */
            --primary-gradient: linear-gradient(135deg, #00c6ff 0%, #0072ff 100%); /* Dégradé en-tête & bouton */
            --primary-hover: #005ecf;    /* Couleur de survol du bouton */
            --accent-glow: rgba(0, 198, 255, 0.15); /* Couleur des icônes de fond */
            --text-main: #ffffff;        /* Texte principal */
            --text-muted: #8a92b2;       /* Texte secondaire / labels */
            --border-color: #222638;     /* Lignes de séparation */
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-dark);
            margin: 0;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 90vh;
        }

        .profil-container {
            width: 100%;
            max-width: 500px;
            background: var(--card-bg);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            border: 1px solid var(--border-color);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .profil-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 25px 50px rgba(0, 114, 255, 0.1);
        }

        .profil-header {
            background: var(--primary-gradient);
            color: white;
            padding: 50px 20px 40px 20px;
            text-align: center;
            position: relative;
        }

        .avatar-wrapper {
            position: relative;
            display: inline-block;
            margin-bottom: 15px;
        }

        .avatar {
            width: 110px;
            height: 110px;
            border-radius: 50%;
            border: 4px solid var(--card-bg);
            object-fit: cover;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
        }

        .profil-header h1 {
            margin: 10px 0 5px 0;
            font-size: 24px;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .role-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(5px);
            padding: 6px 14px;
            border-radius: 100px;
            font-size: 13px;
            font-weight: 500;
            margin-top: 5px;
        }

        .profil-body {
            padding: 40px 30px;
        }

        .info-group {
            display: flex;
            align-items: center;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--border-color);
        }

        .info-group i {
            width: 42px;
            height: 42px;
            background: var(--accent-glow);
            color: #00c6ff;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            margin-right: 15px;
        }

        .info-text {
            display: flex;
            flex-direction: column;
        }

        .info-label {
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }

        .info-value {
            color: var(--text-main);
            font-size: 15px;
            font-weight: 500;
        }

        .actions {
            display: flex;
            gap: 15px;
            margin-top: 35px;
        }

        .btn {
            flex: 1;
            text-decoration: none;
            padding: 14px 20px;
            border-radius: 14px;
            font-weight: 600;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.25s ease;
        }

        /* Bouton principal (Boutique) */
        .btn-edit {
            background: var(--primary-gradient);
            color: white;
            box-shadow: 0 4px 15px rgba(0, 114, 255, 0.3);
        }

        .btn-edit:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 114, 255, 0.5);
        }

        /* Bouton secondaire (Accueil) */
        .btn-back {
            background: transparent;
            color: var(--text-main);
            border: 1px solid var(--border-color);
        }

        .btn-back:hover {
            background: var(--border-color);
            transform: translateY(-2px);
        }
    </style>
</head>
<body>

<div class="profil-container">
    <div class="profil-header">
        <?php
            $photo = !empty($user['urlPhoto']) ? $user['urlPhoto'] : 'https://cdn-icons-png.flaticon.com/512/149/149071.png';
        ?>
        <div class="avatar-wrapper">
            <img src="<?php echo $photo; ?>" alt="Photo de profil" class="avatar">
        </div>
        <h1><?php echo htmlspecialchars($user['nom']); ?></h1>
        <div class="role-badge">
            <i class="fas fa-user-shield"></i> <?php echo ucfirst(htmlspecialchars($user['nom_role'])); ?>
        </div>
        <?php if ($estClient): ?>
            <?php if ($user['statutVendeur'] === 'EN_ATTENTE'): ?>
                <div class="status-badge status-pending" style="margin-top:12px;display:inline-flex;align-items:center;gap:6px;background:#fff3cd;color:#856404;padding:6px 12px;border-radius:100px;font-size:12px;font-weight:600;">
                    <i class="fas fa-hourglass-half"></i> En attente de validation
                </div>
            <?php elseif ($user['statutVendeur'] === 'REFUSE'): ?>
                <div class="status-badge status-refused" style="margin-top:12px;display:inline-flex;align-items:center;gap:6px;background:#f8d7da;color:#721c24;padding:6px 12px;border-radius:100px;font-size:12px;font-weight:600;">
                    <i class="fas fa-xmark-circle"></i> Demande refusée
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="profil-body">
        <div class="info-group">
            <i class="fas fa-envelope"></i>
            <div class="info-text">
                <span class="info-label">Email</span>
                <span class="info-value"><?php echo htmlspecialchars($user['email']); ?></span>
            </div>
        </div>

        <div class="info-group">
            <i class="fas fa-venus-mars"></i>
            <div class="info-text">
                <span class="info-label">Genre</span>
                <span class="info-value"><?php echo htmlspecialchars($user['Genre']); ?></span>
            </div>
        </div>

        <div class="info-group">
            <i class="fas fa-calendar-alt"></i>
            <div class="info-text">
                <span class="info-label">Membre depuis</span>
                <span class="info-value"><?php echo date('d F Y', strtotime($user['dateCreation'])); ?></span>
            </div>
        </div>

        <div class="actions">
            <a href="<?php echo url('acceuil/'); ?>" class="btn btn-back">
                <i class="fas fa-arrow-left"></i> Accueil
            </a>
            <?php if (estVendeurConnecte()): ?>
                <a href="<?php echo url('user/vendeur/dashboard.php'); ?>" class="btn btn-edit">
                    Espace vendeur <i class="fas fa-store"></i>
                </a>
            <?php elseif ($estClient): ?>
                <?php if ($user['statutVendeur'] === 'EN_ATTENTE'): ?>
                    <a href="<?php echo url('page/devenir_vendeur.php'); ?>" class="btn btn-edit">
                        <i class="fas fa-hourglass-half"></i> Suivre ma demande
                    </a>
                <?php elseif ($user['statutVendeur'] === 'REFUSE'): ?>
                    <a href="<?php echo url('page/devenir_vendeur.php'); ?>" class="btn btn-edit">
                        <i class="fas fa-redo"></i> Refaire une demande
                    </a>
                <?php else: ?>
                    <a href="<?php echo url('page/devenir_vendeur.php'); ?>" class="btn btn-edit">
                        <i class="fas fa-store"></i> Devenir vendeur
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <a href="produit.php" class="btn btn-edit">
                    Boutique <i class="fas fa-shopping-bag"></i>
                </a>
            <?php endif; ?>
        </div>
        <?php if ($estClient && $user['statutVendeur'] === 'REFUSE' && !empty($user['motifRefus'])): ?>
            <div style="margin-top:16px;padding:12px;background:#fff3cd;border:1px solid #ffecb5;border-radius:10px;font-size:13px;color:#856404;">
                <strong>Motif du refus :</strong> <?php echo htmlspecialchars($user['motifRefus']); ?>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>