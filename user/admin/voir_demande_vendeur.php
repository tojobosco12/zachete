<?php
session_start();
require_once '../../inc/fonction.php';
$con = connect();

if (!estAdmin()) {
    die("Accès refusé. Vous devez être administrateur.");
}

$idUser = (int) ($_GET['id'] ?? 0);
$idRoleClient = (int) getRoleIdByLibelle('client');
$idRoleVendeur = (int) obtenirIdRoleVendeur();

// Récupérer le candidat (client avec demande en attente)
$res = mysqli_query($con, "SELECT u.* FROM utilisateur u WHERE u.idUtilisateur = $idUser AND u.idRole = $idRoleClient");
$candidat = $res ? mysqli_fetch_assoc($res) : null;
if (!$candidat) {
    die("Candidat introuvable.");
}

// ---- Actions POST ----
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';
    if ($action === 'accepter') {
        mysqli_query($con, "UPDATE utilisateur SET idRole = $idRoleVendeur, statutVendeur = 'ACTIF' WHERE idUtilisateur = $idUser");
        header('Location: gestion_vendeurs.php');
        exit();
    }
    if ($action === 'refuser') {
        $motif = mysqli_real_escape_string($con, trim($_POST['motif'] ?? ''));
        if ($motif === '') {
            $motif = 'Non spécifié';
        }
        mysqli_query($con, "UPDATE utilisateur SET statutVendeur = 'REFUSE', motifRefus = '$motif' WHERE idUtilisateur = $idUser");
        header('Location: gestion_vendeurs.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin | Demande vendeur</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/admin.css'); ?>">
    <style>
        .statut-enattente { background: #fef9e7; color: #f39c12; }
        .statut-actif { background: #e8f8f5; color: #27ae60; }
        .statut-suspendu { background: #fadbd8; color: #e74c3c; }
        .statut-refuse { background: #f8d7da; color: #721c24; }
        .cin-thumb { width: 180px; height: 180px; object-fit: cover; border-radius: 8px; border: 1px solid #eee; cursor: pointer; transition: 0.2s; }
        .cin-thumb:hover { transform: scale(1.02); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.9); z-index: 3000; align-items: center; justify-content: center; }
        .modal.open { display: flex; }
        .modal img { max-width: 90%; max-height: 90%; border-radius: 8px; }
        .modal-close { position: absolute; top: 30px; right: 40px; color: #fff; font-size: 40px; cursor: pointer; }
    </style>
</head>
<body>

    <?php include('../../inc/admin_sidebar.php'); ?>

    <div class="content">
        <a href="gestion_vendeurs.php" style="color:#e74c3c;text-decoration:none;font-weight:700;">&larr; Retour aux demandes</a>
        <h1>Demande de : <?php echo htmlspecialchars($candidat['nom']); ?></h1>

        <div class="table-container">
            <h2>Informations du candidat</h2>
            <table>
                <tbody>
                    <tr>
                        <td style="width:220px;"><strong>Statut</strong></td>
                        <td><span class="badge statut-enattente">En attente</span></td>
                    </tr>
                    <tr>
                        <td><strong>Nom complet</strong></td>
                        <td><?php echo htmlspecialchars($candidat['nom']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Email</strong></td>
                        <td><?php echo htmlspecialchars($candidat['email']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Téléphone</strong></td>
                        <td><?php echo htmlspecialchars($candidat['telephone'] ?: '—'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Membre depuis</strong></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($candidat['dateCreation'])); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="table-container">
            <h2>Boutique</h2>
            <table>
                <tbody>
                    <tr>
                        <td style="width:220px;"><strong>Nom</strong></td>
                        <td><?php echo htmlspecialchars($candidat['boutiqueNom'] ?: '—'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Type de produits</strong></td>
                        <td><?php echo htmlspecialchars($candidat['typeProduits'] ?: '—'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Description</strong></td>
                        <td><?php echo htmlspecialchars($candidat['boutiqueDescription'] ?: '—'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Adresse / Emplacement</strong></td>
                        <td>
                            <?php echo htmlspecialchars($candidat['boutiqueAdresse'] ?: '—'); ?>
                            <?php if (!empty($candidat['boutiqueLatitude']) && !empty($candidat['boutiqueLongitude'])): ?>
                                <br><small>GPS : <?php echo htmlspecialchars($candidat['boutiqueLatitude']); ?>, <?php echo htmlspecialchars($candidat['boutiqueLongitude']); ?></small>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Logo</strong></td>
                        <td>
                            <?php if (!empty($candidat['boutiqueLogo'])): ?>
                                <img src="<?php echo url($candidat['boutiqueLogo']); ?>" class="cin-thumb" alt="Logo boutique" style="max-width:120px;height:auto;">
                            <?php else: ?>
                                <span style="color:#999;">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="table-container">
            <h2>Documents CIN (accès admin uniquement)</h2>
            <div style="display:flex;gap:20px;flex-wrap:wrap;">
                <div>
                    <strong>Recto</strong>
                    <?php if (!empty($candidat['cinRecto'])): ?>
                        <br>
                        <img src="<?php echo url('fonction/voir_cin.php?id=' . $candidat['idUtilisateur'] . '&face=recto'); ?>" class="cin-thumb" alt="CIN Recto" onclick="ouvrirModal(this.src)">
                    <?php else: ?>
                        <br><span style="color:#999;">—</span>
                    <?php endif; ?>
                </div>
                <div>
                    <strong>Verso</strong>
                    <?php if (!empty($candidat['cinVerso'])): ?>
                        <br>
                        <img src="<?php echo url('fonction/voir_cin.php?id=' . $candidat['idUtilisateur'] . '&face=verso'); ?>" class="cin-thumb" alt="CIN Verso" onclick="ouvrirModal(this.src)">
                    <?php else: ?>
                        <br><span style="color:#999;">—</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="table-container" style="margin-top:20px;">
            <h2>Actions</h2>
            <form method="POST" style="display:inline-block;">
                <input type="hidden" name="action" value="accepter">
                <button type="submit" class="btn-update" onclick="return confirm('Accepter cette demande ? Le compte deviendra vendeur actif avec toutes ses informations conservées.');"><i class="fas fa-check"></i> Accepter</button>
            </form>
            <form method="POST" style="display:inline-block;margin-left:10px;">
                <input type="hidden" name="action" value="refuser">
                <input type="text" name="motif" placeholder="Motif du refus (optionnel)" style="padding:8px 12px;border:1px solid #d7dbe0;border-radius:6px;width:300px;">
                <button type="submit" class="btn-update" style="background:#e74c3c;" onclick="return confirm('Refuser cette demande ? Le compte restera client.');"><i class="fas fa-times"></i> Refuser</button>
            </form>
        </div>
    </div>

    <!-- Modal pour voir les CIN en grand -->
    <div class="modal" id="cinModal" onclick="fermerModal()">
        <span class="modal-close" onclick="fermerModal()">&times;</span>
        <img id="cinModalImg" src="" alt="CIN agrandi">
    </div>

    <script>
        function ouvrirModal(src) {
            document.getElementById('cinModalImg').src = src;
            document.getElementById('cinModal').classList.add('open');
        }
        function fermerModal() {
            document.getElementById('cinModal').classList.remove('open');
        }
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') fermerModal();
        });
    </script>

</body>
</html>