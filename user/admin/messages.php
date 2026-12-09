<?php
session_start();
require_once '../../inc/connexion.php'; // Remplace du fichier qui contient connect()

if (!isset($_SESSION['id_role']) || $_SESSION['id_role'] != 2) {
    die("Accès refusé. Espace Administrateur.");
}

$con = connect();
$message_alert = "";

// Gestion de la suppression d'un message
if (isset($_GET['action']) && $_GET['action'] == 'supprimer' && isset($_GET['id'])) {
    $idContact = intval($_GET['id']);
    if (mysqli_query($con, "DELETE FROM contact WHERE idContact = $idContact")) {
        $message_alert = "<p style='color: #2ecc71; font-weight:bold;'>Message supprimé.</p>";
    }
}

// Récupération de tous les messages
$recherche = isset($_GET['recherche']) ? trim($_GET['recherche']) : '';
$sql = "SELECT * FROM contact";

if ($recherche !== '') {
    $rechercheEsc = mysqli_real_escape_string($con, $recherche);
    $sql .= " WHERE nom LIKE '%$rechercheEsc%' OR email LIKE '%$rechercheEsc%' OR message LIKE '%$rechercheEsc%'";
}

$sql .= " ORDER BY dateEnvoi DESC";
$resultats = mysqli_query($con, $sql);
$erreur_sql = $resultats ? '' : mysqli_error($con);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin | Boîte Réclamations</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/admin.css'); ?>">
    <style>
        .content { max-width: 1000px; }
        .msg-card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); margin-bottom: 20px; position: relative; border-left: 4px solid #3498db; }
        .msg-meta { font-size: 0.85rem; color: #777; margin-bottom: 10px; padding-right: 20px; }
        .msg-body { background: #f8f9fa; padding: 15px; border-radius: 6px; color: #333; line-height: 1.5; }
        .btn-delete { position: absolute; top: 20px; right: 20px; }
    </style>
</head>
<body>

    <?php include('../../inc/admin_sidebar.php'); ?>

    <div class="content">
        <h1>Messages & Réclamations Clients</h1>
        <?php echo $message_alert; ?>

        <?php $placeholder = 'Rechercher par nom, email ou message...'; include('../../inc/admin_search_bar.php'); ?>

        <?php if ($erreur_sql !== ''): ?>
            <p style="color: #e74c3c; font-weight: bold;">Erreur lors de la récupération des messages : <?php echo htmlspecialchars($erreur_sql); ?></p>
        <?php elseif (mysqli_num_rows($resultats) > 0): ?>
            <?php while ($msg = mysqli_fetch_assoc($resultats)): ?>
                <div class="msg-card">
                    <a href="messages.php?action=supprimer&id=<?php echo $msg['idContact']; ?>" class="btn-delete" onclick="return confirm('Supprimer ce message ?')"><i class="fas fa-trash-alt"></i></a>
                    <div class="msg-meta">
                        <strong><i class="fas fa-user"></i> <?php echo htmlspecialchars($msg['nom']); ?></strong>
                        (<i class="fas fa-envelope"></i> <?php echo htmlspecialchars($msg['email']); ?>)
                        <span style="float: right;"><i class="fas fa-clock"></i> <?php echo date('d/m/Y H:i', strtotime($msg['dateEnvoi'])); ?></span>
                    </div>
                    <div class="msg-body">
                        <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="color: #777;"><?php echo $recherche !== '' ? "Aucun message ne correspond à votre recherche \"" . htmlspecialchars($recherche) . "\"." : "Aucun message reçu pour le moment."; ?></p>
        <?php endif; ?>
    </div>

</body>
</html>