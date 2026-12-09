<?php
session_start();
require_once __DIR__ . '/../inc/fonction.php';
$con = connect();

// =========================================
// ACCÈS : client connecté uniquement
// =========================================
if (!isset($_SESSION['id_utilisateur'])) {
    header('Location: login.php');
    exit();
}
$idUser = (int) $_SESSION['id_utilisateur'];
$idRoleClient = (int) getRoleIdByLibelle('client');
$idRoleVendeur = (int) obtenirIdRoleVendeur();

$res = mysqli_query($con, "SELECT * FROM utilisateur WHERE idUtilisateur = $idUser");
$user = mysqli_fetch_assoc($res);
if (!$user) {
    die('Utilisateur introuvable.');
}

// Redirection selon le rôle : un vendeur validé va sur son espace, un admin sur le sien
if ((int) $user['idRole'] === (int) $idRoleVendeur) {
    header('Location: ' . url('user/vendeur/dashboard.php'));
    exit();
}
if (estAdmin()) {
    header('Location: ' . url('user/admin/dashboard.php'));
    exit();
}

// Valeurs du formulaire (préremplissage, conservées en cas d'erreur)
$valeurs = [
    'nom'                 => $user['nom'] ?? '',
    'email'               => $user['email'] ?? '',
    'telephone'           => $user['telephone'] ?? '',
    'boutique_nom'        => $user['boutiqueNom'] ?? '',
    'boutique_description'=> $user['boutiqueDescription'] ?? '',
    'boutique_adresse'    => $user['boutiqueAdresse'] ?? '',
        'type_produits'       => $user['typeProduits'] ?? '',
        'coords'              => (isset($user['boutiqueLatitude'], $user['boutiqueLongitude'])
                                                            && $user['boutiqueLatitude'] !== null
                                                            && $user['boutiqueLongitude'] !== null)
                                                        ? $user['boutiqueLatitude'] . ', ' . $user['boutiqueLongitude'] : '',
];
$erreurs = [];

// =========================================
// TRAITEMENT DE LA DEMANDE
// =========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['demande_vendeur'])) {

    // Une seule demande active à la fois
    if ($user['statutVendeur'] === 'EN_ATTENTE') {
        flash('Une demande est déjà en cours d\'étude.', 'error');
        header('Location: devenir_vendeur.php');
        exit();
    }

    $valeurs['nom']                  = trim($_POST['nom'] ?? '');
    $valeurs['boutique_nom']         = trim($_POST['boutique_nom'] ?? '');
    $valeurs['telephone']            = trim($_POST['telephone'] ?? '');
    $valeurs['boutique_adresse']     = trim($_POST['boutique_adresse'] ?? '');
    $valeurs['boutique_description'] = trim($_POST['boutique_description'] ?? '');
    $valeurs['type_produits']        = $_POST['type_produits'] ?? '';
    $coords                          = trim($_POST['coords'] ?? '');
    $emailPost                       = trim($_POST['email'] ?? '');
    $accepteConditions               = isset($_POST['conditions']);

    // --- Validations serveur ---
    if ($valeurs['nom'] === '') {
        $erreurs[] = 'Le nom complet est obligatoire.';
    }
    if ($valeurs['boutique_nom'] === '') {
        $erreurs[] = 'Le nom de la boutique est obligatoire.';
    }
    if ($valeurs['telephone'] === '' || !validerTelephoneMalagasy($valeurs['telephone'])) {
        $erreurs[] = 'Numéro de téléphone invalide (format malgache, 10 chiffres).';
    }
    if ($emailPost === '' || $emailPost !== $user['email']) {
        $erreurs[] = 'L\'adresse e-mail ne correspond pas à votre compte.';
    }
    if ($valeurs['boutique_adresse'] === '') {
        $erreurs[] = 'L\'emplacement de la boutique est obligatoire.';
    } elseif (mb_strlen($valeurs['boutique_adresse']) > 255) {
        $erreurs[] = 'L\'emplacement est trop long (255 caractères max).';
    }
    if (mb_strlen($valeurs['boutique_description']) > 2000) {
        $erreurs[] = 'La description est trop longue (2000 caractères max).';
    }
    if (!validerTypeProduits($valeurs['type_produits'])) {
        $erreurs[] = 'Veuillez choisir un type de produits valide.';
    }
    if (!$accepteConditions) {
        $erreurs[] = 'Vous devez accepter les conditions vendeur de ZA CHÈTE.';
    }
    if ($coords !== '') {
        $coordValides = validerCoordonnees($coords);
        if ($coordValides === false) {
            $erreurs[] = 'Coordonnées GPS invalides.';
        }
        $valeurs['coords'] = $coords;
    } else {
        $coordValides = null;
    }

    // --- Documents CIN (obligatoires, sécurisés) ---
    $cinRecto = null;
    $cinVerso = null;
    foreach (['cin_recto' => &$cinRecto, 'cin_verso' => &$cinVerso] as $champ => &$cible) {
        if (empty($_FILES[$champ]['name'])) {
            $erreurs[] = 'Veuillez envoyer la photo de CIN (' . ($champ === 'cin_recto' ? 'recto' : 'verso') . ').';
        } else {
            $cible = uploaderDocumentSensible($_FILES[$champ], $idUser, $champ === 'cin_recto' ? 'recto' : 'verso');
            if ($cible === false) {
                $erreurs[] = 'Photo CIN (' . ($champ === 'cin_recto' ? 'recto' : 'verso') . ') invalide : formats JPG, PNG, WEBP acceptés, 2 Mo max.';
            }
        }
    }
    unset($cible);

    // --- Logo boutique (optionnel) ---
    $logo = null;
    if (!empty($_FILES['logo']['name'])) {
        $logo = uploaderImage($_FILES['logo'], 'uploads/boutiques', 'logo');
        if ($logo === false) {
            $erreurs[] = 'Logo invalide. Formats acceptés : jpg, jpeg, png, gif, webp.';
        }
    }

    if (empty($erreurs)) {
        $stmt = mysqli_prepare($con,
            "UPDATE utilisateur SET nom = ?, boutiqueNom = ?, boutiqueDescription = ?,
                    typeProduits = ?, boutiqueAdresse = ?, boutiqueLatitude = ?, boutiqueLongitude = ?,
                    boutiqueLogo = ?, telephone = ?, cinRecto = ?, cinVerso = ?,
                    statutVendeur = 'EN_ATTENTE', motifRefus = NULL
             WHERE idUtilisateur = ? AND idRole = ?");
        $lat = $coordValides ? $coordValides['lat'] : null;
        $lng = $coordValides ? $coordValides['lng'] : null;
        mysqli_stmt_bind_param(
            $stmt,
            'sssssddssssii',
            $valeurs['nom'],
            $valeurs['boutique_nom'],
            $valeurs['boutique_description'],
            $valeurs['type_produits'],
            $valeurs['boutique_adresse'],
            $lat,
            $lng,
            $logo,
            $valeurs['telephone'],
            $cinRecto,
            $cinVerso,
            $idUser,
            $idRoleClient
        );
        if (mysqli_stmt_execute($stmt)) {
            flash('Votre demande a été envoyée. Elle sera étudiée par l\'administrateur.', 'success');
            header('Location: devenir_vendeur.php');
            exit();
        } else {
            $erreurs[] = 'Erreur lors de l\'enregistrement de la demande.';
        }
        mysqli_stmt_close($stmt);
    }

    if (!empty($erreurs)) {
        flash(implode(' ', $erreurs), 'error');
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Devenir vendeur | Zachète</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="<?php echo url('css/toast.css'); ?>">
    <link rel="icon" type="image/png" size="32*32" href="favicon.png">
    <style>
        :root { --primary: #ff4757; --primary-hover: #e63946; --dark: #241b2e; --text: #2f3542; }
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0; padding: 0;
            background: #f4f5f7; color: var(--text);
        }
        .topbar {
            background: var(--dark); color: #fff;
            padding: 14px 24px; display: flex; align-items: center; gap: 14px;
        }
        .topbar .brand { color: var(--primary); font-weight: 800; font-size: 17px; letter-spacing: 1px; text-transform: uppercase; }
        .topbar a.retour { color: #c9bfd4; text-decoration: none; font-size: 14px; }
        .topbar a.retour:hover { color: #fff; }
        .wrapper { max-width: 640px; margin: 30px auto; padding: 0 16px; }
        .card {
            background: #fff; border-radius: 16px; padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.07);
        }
        .card h1 { font-size: 22px; margin: 0 0 6px; display: flex; align-items: center; gap: 10px; }
        .card h1 i { color: var(--primary); }
        .card .intro { color: #7f8c8d; font-size: 14px; margin: 0 0 22px; }
        h2 { font-size: 15px; color: var(--dark); border-bottom: 2px solid #eee; padding-bottom: 8px; margin: 26px 0 16px; }
        .form-group { margin-bottom: 16px; }
        label { display: block; font-weight: 700; font-size: 13px; color: #4a5568; margin-bottom: 5px; }
        .req { color: var(--primary); }
        input[type=text], input[type=tel], input[type=email], select, textarea {
            width: 100%; padding: 11px 12px; border: 1px solid #d7dbe0; border-radius: 8px;
            font-size: 14px; transition: 0.2s;
        }
        input:focus, select:focus, textarea:focus { border-color: var(--primary); outline: none; }
        input[readonly] { background: #f4f5f7; color: #7f8c8d; }
        .file-label {
            display: flex; align-items: center; gap: 10px;
            border: 2px dashed #d7dbe0; border-radius: 10px; padding: 14px;
            cursor: pointer; transition: 0.2s;
        }
        .file-label:hover { border-color: var(--primary); background: #fff7f8; }
        .file-label i { color: var(--primary); font-size: 18px; }
        .file-label .file-name { color: #7f8c8d; font-size: 13px; flex: 1; }
        .file-label input[type=file] { display: none; }
        .help { font-size: 12px; color: #7f8c8d; margin-top: 5px; }
        .emplacement-row { display: flex; gap: 8px; align-items: center; }
        .emplacement-row input { flex: 1; }
        .btn-map {
            background: #fff; border: 1px solid var(--primary); color: var(--primary);
            padding: 11px 14px; border-radius: 8px; cursor: pointer; font-weight: 700; white-space: nowrap;
        }
        .btn-map:hover { background: var(--primary); color: #fff; }
        .coords-info { font-size: 12px; color: #7f8c8d; margin-top: 6px; }
        .conditions {
            display: flex; gap: 10px; align-items: flex-start;
            background: #fff7f8; border: 1px solid #fadbd8; border-radius: 10px; padding: 14px; margin: 20px 0;
        }
        .conditions input { margin-top: 3px; }
        .conditions label { font-weight: 600; color: var(--dark); margin: 0; font-size: 13px; }
        .btn-submit {
            width: 100%; background: var(--primary); color: #fff; border: none;
            padding: 14px; border-radius: 10px; font-size: 15px; font-weight: 800;
            text-transform: uppercase; cursor: pointer; transition: 0.25s;
        }
        .btn-submit:hover { background: var(--primary-hover); }
        /* État : demande en cours / refusée */
        .status-panel { text-align: center; padding: 10px 0; }
        .status-panel .icon { font-size: 46px; color: var(--primary); margin-bottom: 12px; }
        .status-panel h1 { justify-content: center; }
        .status-panel p { color: #4a5568; line-height: 1.6; }
        .btn-back-accueil {
            display: inline-block; margin-top: 14px; color: #fff; background: var(--dark);
            padding: 12px 22px; border-radius: 10px; text-decoration: none; font-weight: 700;
        }
        .motif-refus { background: #fdf2e9; border: 1px solid #f0cba8; color: #8a5a22; padding: 12px; border-radius: 10px; font-size: 13px; margin: 14px 0; }
        /* Carte */
        .map-modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 2000; align-items: center; justify-content: center; padding: 20px; }
        .map-modal.open { display: flex; }
        .map-modal-box { background: #fff; border-radius: 12px; width: 100%; max-width: 720px; box-shadow: 0 10px 40px rgba(0,0,0,0.3); overflow: hidden; }
        .map-modal-head { display: flex; justify-content: space-between; align-items: center; padding: 14px 18px; border-bottom: 1px solid #eee; }
        .map-modal-head h3 { margin: 0; font-size: 16px; color: var(--text); display: flex; align-items: center; gap: 8px; }
        .map-modal-head h3 i { color: var(--primary); }
        .map-modal-close { border: none; background: transparent; font-size: 26px; cursor: pointer; color: #7f8c8d; line-height: 1; }
        .map-modal-close:hover { color: var(--primary); }
        .map-search { display: flex; align-items: center; gap: 8px; padding: 10px 18px; border-bottom: 1px solid #eee; }
        .map-search .fa-search { color: #bbb; }
        .map-search input { flex: 1; padding: 9px 12px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px; box-sizing: border-box; outline: none; transition: 0.2s; }
        .map-search input:focus { border-color: var(--primary); }
        .map-search button { background: var(--primary); color: #fff; border: none; border-radius: 8px; padding: 9px 14px; cursor: pointer; transition: 0.3s; }
        .map-search button:hover { background: var(--primary-hover); }
        .map-search button:disabled { opacity: 0.6; cursor: not-allowed; }
        #mapBoutique { height: 380px; }
        .map-modal-foot { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 12px 18px; border-top: 1px solid #eee; flex-wrap: wrap; }
        .map-coord { color: #7f8c8d; font-size: 13px; }
        .btn-map-ok { padding: 10px 18px; background: #27ae60; color: #fff; border: none; border-radius: 8px; font-weight: 700; cursor: pointer; transition: 0.3s; }
        .btn-map-ok:hover { background: #219653; }
        @media (max-width: 520px) { .card { padding: 20px 16px; } #mapBoutique { height: 300px; } }
    </style>
</head>
<body>

    <div class="topbar">
        <a href="<?php echo url('page/profil.php'); ?>" class="retour"><i class="fas fa-arrow-left"></i> Retour au profil</a>
        <span style="flex:1;"></span>
        <span class="brand"><i class="fas fa-store"></i> ZA CHÈTE</span>
    </div>

    <div class="wrapper">

        <?php if ($user['statutVendeur'] === 'EN_ATTENTE'): ?>
            <!-- Demande déjà en cours -->
            <div class="card status-panel">
                <div class="icon"><i class="fas fa-hourglass-half"></i></div>
                <h1>Demande en cours d'étude</h1>
                <p>Votre demande a été envoyée. Elle sera étudiée par l'administrateur.<br>
                   Vous pourrez vendre dès qu'elle sera approuvée.</p>
                <a href="<?php echo url('acceuil/'); ?>" class="btn-back-accueil"><i class="fas fa-home"></i> Retour à l'accueil</a>
            </div>
        <?php elseif ($user['statutVendeur'] === 'REFUSE'): ?>
            <!-- Demande refusée : possibilité de refaire -->
            <div class="card status-panel">
                <div class="icon"><i class="fas fa-xmark-circle"></i></div>
                <h1>Demande refusée</h1>
                <?php if (!empty($user['motifRefus'])): ?>
                    <div class="motif-refus"><strong>Motif :</strong> <?php echo htmlspecialchars($user['motifRefus']); ?></div>
                <?php endif; ?>
                <p>Vous pouvez soumettre une nouvelle demande en corrigeant les informations ci-dessous.</p>
            </div>
        <?php else: ?>
            <div class="card status-panel">
                <div class="icon"><i class="fas fa-hourglass-half"></i></div>
                <h1>Demande en cours d'étude</h1>
                <p>Votre demande a été envoyée. Elle sera étudiée par l'administrateur.<br>
                   Vous pourrez vendre dès qu'elle sera approuvée.</p>
                <a href="<?php echo url('acceuil/'); ?>" class="btn-back-accueil"><i class="fas fa-home"></i> Retour à l'accueil</a>
            </div>
        <?php endif; ?>

        <?php if ($user['statutVendeur'] !== 'EN_ATTENTE'): ?>
            <!-- Formulaire de demande -->
            <div class="card">
                <h1><i class="fas fa-store"></i> Devenir vendeur</h1>
                <p class="intro">Remplissez ce formulaire pour ouvrir votre boutique sur ZA CHÈTE.<br>Les champs marqués <span class="req">*</span> sont obligatoires.</p>

                <form method="POST" enctype="multipart/form-data" novalidate>
                    <input type="hidden" name="demande_vendeur" value="1">
                    <input type="hidden" name="coords" id="coords" value="<?php echo htmlspecialchars($valeurs['coords'] ?? ''); ?>">

                    <h2><i class="fas fa-user"></i> Identité</h2>
                    <div class="form-group">
                        <label>Nom complet <span class="req">*</span></label>
                        <input type="text" name="nom" value="<?php echo htmlspecialchars($valeurs['nom'] ?? ''); ?>" required autocomplete="name">
                    </div>
                    <div class="form-group">
                        <label>Email <span class="req">*</span></label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($valeurs['email'] ?? ''); ?>" readonly>
                        <div class="help">Votre adresse email de compte (non modifiable).</div>
                    </div>
                    <div class="form-group">
                        <label>Numéro de téléphone <span class="req">*</span></label>
                        <input type="tel" name="telephone" value="<?php echo htmlspecialchars($valeurs['telephone'] ?? ''); ?>" required placeholder="034 00 000 00" autocomplete="tel">
                        <div class="help">Numéro malgache de 10 chiffres (ex : 0345612358).</div>
                    </div>

                    <h2><i class="fas fa-store"></i> Boutique</h2>
                    <div class="form-group">
                        <label>Nom de la boutique <span class="req">*</span></label>
                        <input type="text" name="boutique_nom" value="<?php echo htmlspecialchars($valeurs['boutique_nom'] ?? ''); ?>" required placeholder="Ex : Ma Super Boutique">
                    </div>
                    <div class="form-group">
                        <label>Description de la boutique</label>
                        <textarea name="boutique_description" rows="3" placeholder="Décrivez votre activité, vos spécialités..."><?php echo htmlspecialchars($valeurs['boutique_description'] ?? ''); ?></textarea>
                        <div class="help">2000 caractères max.</div>
                    </div>
                    <div class="form-group">
                        <label>Type de produits vendus <span class="req">*</span></label>
                        <select name="type_produits" required>
                            <option value="">-- Choisir --</option>
                            <?php foreach (getListeTypesProduits() as $type): ?>
                                <option value="<?php echo $type; ?>" <?php echo ($valeurs['type_produits'] ?? '') === $type ? 'selected' : ''; ?>>
                                    <?php echo $type; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Logo de la boutique (optionnel)</label>
                        <label class="file-label">
                            <i class="fas fa-image"></i>
                            <span class="file-name">Aucun fichier choisi</span>
                            <input type="file" name="logo" accept="image/*" onchange="this.parentElement.querySelector('.file-name').textContent = this.files[0]?.name || 'Aucun fichier choisi';">
                        </label>
                        <div class="help">JPG, PNG, GIF, WEBP — 2 Mo max.</div>
                    </div>

                    <h2><i class="fas fa-map-marker-alt"></i> Emplacement</h2>
                    <div class="form-group">
                        <label>Adresse / Description du lieu <span class="req">*</span></label>
                        <div class="emplacement-row">
                            <input type="text" name="boutique_adresse" id="boutique_adresse" value="<?php echo htmlspecialchars($valeurs['boutique_adresse'] ?? ''); ?>" required placeholder="Ex : Analakely, Antananarivo">
                            <button type="button" class="btn-map" onclick="ouvrirCarteBoutique()"><i class="fas fa-map"></i> Choisir sur la carte</button>
                        </div>
                        <div class="coords-info" id="coordsInfo"></div>
                        <div class="help">Cliquez sur « Choisir sur la carte » pour placer un marqueur et remplir automatiquement l'adresse.</div>
                    </div>

                    <h2><i class="fas fa-id-card"></i> Pièce d'identité (CIN)</h2>
                    <div class="form-group">
                        <label>CIN — Recto <span class="req">*</span></label>
                        <label class="file-label">
                            <i class="fas fa-file-image"></i>
                            <span class="file-name">Aucun fichier choisi</span>
                            <input type="file" name="cin_recto" accept="image/*" required onchange="this.parentElement.querySelector('.file-name').textContent = this.files[0]?.name || 'Aucun fichier choisi';">
                        </label>
                        <div class="help">JPG, PNG, WEBP — 2 Mo max. Stocké de façon sécurisée, visible uniquement par les administrateurs.</div>
                    </div>
                    <div class="form-group">
                        <label>CIN — Verso <span class="req">*</span></label>
                        <label class="file-label">
                            <i class="fas fa-file-image"></i>
                            <span class="file-name">Aucun fichier choisi</span>
                            <input type="file" name="cin_verso" accept="image/*" required onchange="this.parentElement.querySelector('.file-name').textContent = this.files[0]?.name || 'Aucun fichier choisi';">
                        </label>
                        <div class="help">JPG, PNG, WEBP — 2 Mo max.</div>
                    </div>

                    <div class="conditions">
                        <input type="checkbox" name="conditions" id="conditions" required>
                        <label for="conditions">J'accepte les <strong>conditions vendeur de ZA CHÈTE</strong></label>
                    </div>

                    <button type="submit" class="btn-submit"><i class="fas fa-paper-plane"></i> Envoyer ma demande</button>
                </form>
            </div>
        <?php endif; ?>

    </div>

    <?php afficherFlash(); ?>
    <?php afficherFlash(); ?>
    <script src="<?php echo url('inc/toast.js'); ?>"></script>

    <!-- Leaflet JS pour la carte -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
    // =========================================
    // CARTE BOUTIQUE (Leaflet + OpenStreetMap)
    // =========================================
    var mapBoutique = null;
    var marqueurBoutique = null;
    var positionChoisieBoutique = null;

    function ouvrirCarteBoutique() {
        document.getElementById('mapModal').classList.add('open');
        if (mapBoutique === null) {
            mapBoutique = L.map('mapBoutique').setView([-18.8792, 47.5079], 13);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }).addTo(mapBoutique);

            var coordsAvant = document.getElementById('coords').value;
            var latInit = -18.8792, lngInit = 47.5079;
            if (coordsAvant.indexOf(',') !== -1) {
                var parts = coordsAvant.split(',');
                latInit = parseFloat(parts[0]);
                lngInit = parseFloat(parts[1]);
            }
            marqueurBoutique = L.marker([latInit, lngInit], { draggable: true }).addTo(mapBoutique);
            positionChoisieBoutique = { lat: latInit, lng: lngInit };
            mapBoutique.setView([latInit, lngInit], 15);
            afficherPositionBoutique();

            mapBoutique.on('click', function (e) {
                marqueurBoutique.setLatLng(e.latlng);
                positionChoisieBoutique = { lat: e.latlng.lat, lng: e.latlng.lng };
                afficherPositionBoutique();
            });
            marqueurBoutique.on('dragend', function () {
                var p = marqueurBoutique.getLatLng();
                positionChoisieBoutique = { lat: p.lat, lng: p.lng };
                afficherPositionBoutique();
            });
        }
        setTimeout(function () { if (mapBoutique) mapBoutique.invalidateSize(); }, 100);
    }

    function fermerCarteBoutique() {
        document.getElementById('mapModal').classList.remove('open');
    }

    function afficherPositionBoutique() {
        var el = document.getElementById('coordsInfo');
        if (positionChoisieBoutique) {
            el.textContent = 'Latitude : ' + positionChoisieBoutique.lat.toFixed(6) + ' — Longitude : ' + positionChoisieBoutique.lng.toFixed(6);
        } else {
            el.textContent = 'Position non définie';
        }
    }

    function validerPositionBoutique() {
        if (!positionChoisieBoutique) { alert("Placez d'abord le marqueur sur la carte."); return; }
        var coordStr = positionChoisieBoutique.lat.toFixed(6) + ', ' + positionChoisieBoutique.lng.toFixed(6);
        document.getElementById('coords').value = coordStr;
        var champ = document.getElementById('boutique_adresse');
        var remplirTexte = champ.value.trim() === '' || champ.value.indexOf('Latitude') === 0;
        if (remplirTexte) {
            champ.value = 'Latitude ' + positionChoisieBoutique.lat.toFixed(5) + ', Longitude ' + positionChoisieBoutique.lng.toFixed(5);
        }
        fermerCarteBoutique();
        if (remplirTexte) {
            fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=' + positionChoisieBoutique.lat + '&lon=' + positionChoisieBoutique.lng + '&zoom=16')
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

    function rechercherLieuBoutique() {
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
                mapBoutique.setView([lat, lng], 16);
                marqueurBoutique.setLatLng([lat, lng]);
                positionChoisieBoutique = { lat: lat, lng: lng };
                afficherPositionBoutique();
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
                if (e.key === 'Enter') { e.preventDefault(); rechercherLieuBoutique(); }
            });
        }
    });
    </script>

    <!-- Modal carte (caché par défaut) -->
    <div class="map-modal" id="mapModal">
        <div class="map-modal-box">
            <div class="map-modal-head">
                <h3><i class="fas fa-map-marker-alt"></i> Choisir l'emplacement de la boutique</h3>
                <button type="button" class="map-modal-close" onclick="fermerCarteBoutique()">&times;</button>
            </div>
            <div class="map-search">
                <i class="fas fa-search"></i>
                <input type="text" id="mapSearchInput" placeholder="Rechercher une adresse ou un lieu..." autocomplete="off">
                <button type="button" id="btnMapSearch" onclick="rechercherLieuBoutique()" aria-label="Rechercher">
                    <i class="fas fa-arrow-right"></i>
                </button>
            </div>
            <div id="mapBoutique"></div>
            <div class="map-modal-foot">
                <span class="map-coord" id="mapCoord">Position non définie</span>
                <button type="button" class="btn-map-ok" onclick="validerPositionBoutique()"><i class="fas fa-check"></i> Confirmer ce lieu</button>
            </div>
        </div>
    </div>

</body>
</html>