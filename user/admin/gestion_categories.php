<?php
session_start();
require_once '../../inc/fonction.php';

// Sécurité : Seuls les admins (idRole = 2) ont accès
if (!isset($_SESSION['id_role']) || $_SESSION['id_role'] != 2) {
    die("Accès refusé. Vous devez être administrateur.");
}

$con = connect();
$message = "";

function uploaderImageCategorie($idCategorie) {
    if (empty($_FILES['photoFile']['name'])) {
        return null;
    }
    $ext = strtolower(pathinfo($_FILES['photoFile']['name'], PATHINFO_EXTENSION));
    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowedTypes)) {
        return false;
    }
    $uploadDir = dirname(__DIR__, 2) . '/uploads/categories/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    $nomFichier = 'categorie_' . (int) $idCategorie . '_' . time() . '.' . $ext;
    if (!move_uploaded_file($_FILES['photoFile']['tmp_name'], $uploadDir . $nomFichier)) {
        return false;
    }
    return 'uploads/categories/' . $nomFichier;
}

// ==========================================
// TRAITEMENT DE LA SUPPRESSION D'UNE CATÉGORIE
// ==========================================
if (isset($_GET['action']) && $_GET['action'] == 'supprimer' && isset($_GET['id'])) {
    $idSuppr = intval($_GET['id']);

    // Vérifie si la catégorie est liée à des produits
    $sqlCheck = "SELECT COUNT(*) AS nb FROM categorieProduit WHERE idCategorie = $idSuppr";
    $resCheck = mysqli_query($con, $sqlCheck);
    $rowCheck = $resCheck ? mysqli_fetch_assoc($resCheck) : ['nb' => 0];

    if ($rowCheck['nb'] > 0) {
        $message = "<p class='error'>Impossible de supprimer cette catégorie car elle est associée à des produits.</p>";
    } else {
        $sqlDelete = "DELETE FROM categorie WHERE idCategorie = $idSuppr";
        if (mysqli_query($con, $sqlDelete)) {
            $_SESSION['flash'] = "Catégorie supprimée avec succès !";
            header("Location: gestion_categories.php");
            exit();
        } else {
            $message = "<p class='error'>Erreur lors de la suppression : " . mysqli_error($con) . "</p>";
        }
    }
}

// ==========================================
// TRAITEMENT DU FORMULAIRE D'AJOUT
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['ajouter_categorie'])) {
    $libelle = mysqli_real_escape_string($con, trim($_POST['libelle']));
    $description = mysqli_real_escape_string($con, trim($_POST['description']));
    $idParent = (isset($_POST['idCategorieParent']) && $_POST['idCategorieParent'] !== '')
        ? intval($_POST['idCategorieParent']) : 'NULL';
    $actif = isset($_POST['actif']) ? 1 : 0;

    if (!empty($libelle)) {
        // Validation préalable de l'image
        $erreurImage = '';
        if (!empty($_FILES['photoFile']['name'])) {
            $ext = strtolower(pathinfo($_FILES['photoFile']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                $erreurImage = "Type de fichier non autorisé. Veuillez télécharger une image (jpg, jpeg, png, gif, webp).";
            }
        }

        if ($erreurImage !== '') {
            $message = "<p class='error'>$erreurImage</p>";
        } else {
            $sqlInsert = "INSERT INTO categorie (libelle, description, idCategorieParent, actif)
                          VALUES ('$libelle', '$description', $idParent, $actif)";

            if (mysqli_query($con, $sqlInsert)) {
                $idCategorie = mysqli_insert_id($con);

                $urlPhoto = uploaderImageCategorie($idCategorie);
                if ($urlPhoto !== null && $urlPhoto !== false) {
                    $urlPhotoEsc = mysqli_real_escape_string($con, $urlPhoto);
                    mysqli_query($con, "UPDATE categorie SET urlPhoto = '$urlPhotoEsc' WHERE idCategorie = $idCategorie");
                }

                $_SESSION['flash'] = "Catégorie '$libelle' ajoutée avec succès !";
                header("Location: gestion_categories.php");
                exit();
            } else {
                $message = "<p class='error'>Erreur lors de l'ajout : " . mysqli_error($con) . "</p>";
            }
        }
    } else {
        $message = "<p class='error'>Le libellé de la catégorie est obligatoire.</p>";
    }
}

// ==========================================
// TRAITEMENT DU FORMULAIRE DE MODIFICATION
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['modifier_categorie'])) {
    $idModif = intval($_POST['idCategorie']);
    $libelle = mysqli_real_escape_string($con, trim($_POST['libelle']));
    $description = mysqli_real_escape_string($con, trim($_POST['description']));
    $idParent = (isset($_POST['idCategorieParent']) && $_POST['idCategorieParent'] !== '')
        ? intval($_POST['idCategorieParent']) : 'NULL';
    $actif = isset($_POST['actif']) ? 1 : 0;

    if (!empty($libelle)) {
        // Récupération de l'image actuelle (gardée si aucune nouvelle image)
        $urlPhoto = null;
        $sqlGet = "SELECT urlPhoto FROM categorie WHERE idCategorie = $idModif";
        $resGet = mysqli_query($con, $sqlGet);
        if ($resGet && $rowGet = mysqli_fetch_assoc($resGet)) {
            $urlPhoto = $rowGet['urlPhoto'];
        }

        // Validation préalable d'une éventuelle nouvelle image
        $erreurImage = '';
        if (!empty($_FILES['photoFile']['name'])) {
            $ext = strtolower(pathinfo($_FILES['photoFile']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                $erreurImage = "Type de fichier non autorisé. Veuillez télécharger une image (jpg, jpeg, png, gif, webp).";
            }
        }

        if ($erreurImage !== '') {
            $message = "<p class='error'>$erreurImage</p>";
        } else {
            $nouvellePhoto = uploaderImageCategorie($idModif);
            if ($nouvellePhoto !== null && $nouvellePhoto !== false) {
                $urlPhoto = $nouvellePhoto;
            }

            $urlPhotoSql = ($urlPhoto !== null && $urlPhoto !== '')
                ? "'" . mysqli_real_escape_string($con, $urlPhoto) . "'" : "NULL";

            $sqlUpdate = "UPDATE categorie
                          SET libelle = '$libelle', description = '$description', idCategorieParent = $idParent, actif = $actif, urlPhoto = $urlPhotoSql
                          WHERE idCategorie = $idModif";

            if (mysqli_query($con, $sqlUpdate)) {
                $_SESSION['flash'] = "Catégorie '$libelle' modifiée avec succès !";
                header("Location: gestion_categories.php");
                exit();
            } else {
                $message = "<p class='error'>Erreur lors de la modification : " . mysqli_error($con) . "</p>";
            }
        }
    } else {
        $message = "<p class='error'>Le libellé de la catégorie est obligatoire.</p>";
    }
}

// ==========================================
// RÉCUPÉRATION DE LA CATÉGORIE À MODIFIER (mode édition)
// ==========================================
$categorieModif = null;
if (isset($_GET['idCategorie'])) {
    $idModif = intval($_GET['idCategorie']);
    $sqlModif = "SELECT * FROM categorie WHERE idCategorie = $idModif";
    $resModif = mysqli_query($con, $sqlModif);

    if ($resModif && mysqli_num_rows($resModif) > 0) {
        $categorieModif = mysqli_fetch_assoc($resModif);
    }
}

// ==========================================
// RÉCUPÉRATION DE TOUTES LES CATÉGORIES (pour la sélection du parent)
// ==========================================
$sqlParents = "SELECT idCategorie, libelle FROM categorie WHERE idCategorieParent IS NULL ORDER BY libelle ASC";
$resultatsParents = mysqli_query($con, $sqlParents);
$categoriesParents = [];
while ($catParent = mysqli_fetch_assoc($resultatsParents)) {
    $categoriesParents[] = $catParent;
}

// ==========================================
// RÉCUPÉRATION DES CATÉGORIES POUR LE TABLEAU
// ==========================================
$recherche = isset($_GET['recherche']) ? trim($_GET['recherche']) : '';
$sqlSelect = "SELECT c.*, p.libelle AS parent_libelle,
                     (SELECT COUNT(*) FROM categorieProduit cp WHERE cp.idCategorie = c.idCategorie) AS nb_produits
              FROM categorie c
              LEFT JOIN categorie p ON p.idCategorie = c.idCategorieParent";

if ($recherche !== '') {
    $rechercheEsc = mysqli_real_escape_string($con, $recherche);
    $sqlSelect .= " WHERE c.libelle LIKE '%$rechercheEsc%' OR c.description LIKE '%$rechercheEsc%'";
}

$sqlSelect .= " ORDER BY nb_produits DESC, c.libelle ASC";
$resultats = mysqli_query($con, $sqlSelect);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin | Gestion des Catégories</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/admin.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('css/toast.css'); ?>">
    <style>
        .content { max-width: 1000px; }
        .badge-cat { padding: 4px 8px; border-radius: 4px; font-weight: bold; font-size: 0.85rem; }
        .actif-oui { background: #e8f8f5; color: #2ecc71; }
        .actif-non { background: #fdf2e9; color: #e67e22; }
    </style>
</head>
<body>

    <?php include('../../inc/admin_sidebar.php'); ?>

    <div class="content">
        <h1>Gestion des Catégories</h1>

        <?php echo $message; ?>

        <?php afficherFlash(); ?>

        <div class="form-container">
            <h2 id="titreFormulaire" style="cursor: pointer; display: flex; justify-content: space-between; align-items: center;"
                onclick="toggleFormulaire()">
                <span><?php echo $categorieModif ? "Modifier la catégorie : " . htmlspecialchars($categorieModif['libelle']) : "Ajouter une nouvelle catégorie"; ?></span>
                <span id="cheuronFormulaire" style="font-size: 1.2rem;"><?php echo $categorieModif ? '▲' : '▼'; ?></span>
            </h2>
            <div id="contenuFormulaire" style="<?php echo $categorieModif ? '' : 'display: none;'; ?>">
                <form action="" method="POST" enctype="multipart/form-data">
                    <?php if ($categorieModif): ?>
                        <input type="hidden" name="idCategorie" value="<?php echo $categorieModif['idCategorie']; ?>">
                    <?php endif; ?>
                    <div class="form-group">
                        <label for="libelle">Libellé de la catégorie <span class="req">*</span></label>
                        <input type="text" id="libelle" name="libelle" required placeholder="Ex: Électronique"
                               value="<?php echo $categorieModif ? htmlspecialchars($categorieModif['libelle']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="3" placeholder="Description de la catégorie..."><?php echo $categorieModif ? htmlspecialchars($categorieModif['description']) : ''; ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="idCategorieParent">Catégorie parente (laisser vide pour une catégorie principale)</label>
                        <select id="idCategorieParent" name="idCategorieParent">
                            <option value="">-- Aucune (catégorie principale) --</option>
                            <?php foreach ($categoriesParents as $catParent): ?>
                                <?php if ($categorieModif && (int) $catParent['idCategorie'] === (int) $categorieModif['idCategorie']) continue; ?>
                                <option value="<?php echo $catParent['idCategorie']; ?>"
                                    <?php echo $categorieModif && (int) $categorieModif['idCategorieParent'] === (int) $catParent['idCategorie'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($catParent['libelle']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="photoFile">Image de la catégorie</label>
                        <?php if ($categorieModif && !empty($categorieModif['urlPhoto'])): ?>
                            <div style="margin-bottom: 8px;">
                                <img src="../../<?php echo htmlspecialchars($categorieModif['urlPhoto']); ?>" alt="Image actuelle" style="max-width: 100px; max-height: 100px; border-radius: 4px;">
                                <small style="color: #999; display: block;">Image actuelle. Sélectionnez un fichier pour la remplacer.</small>
                            </div>
                        <?php endif; ?>
                        <input type="file" id="photoFile" name="photoFile" accept="image/jpeg,image/png,image/gif,image/webp">
                    </div>
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 8px; font-weight: normal; cursor: pointer;">
                            <input type="checkbox" name="actif" value="1" style="width: max-content;"
                                   <?php echo (!$categorieModif || (int) $categorieModif['actif'] === 1) ? 'checked' : ''; ?>>
                            Catégorie active
                        </label>
                    </div>
                    <?php if ($categorieModif): ?>
                        <button type="submit" name="modifier_categorie" class="btn-submit">Enregistrer les modifications</button>
                        <a href="gestion_categories.php" class="btn-annuler">Annuler la modification</a>
                    <?php else: ?>
                        <button type="submit" name="ajouter_categorie" class="btn-submit">Ajouter la catégorie</button>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <div class="table-container" id="listeCategories">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h2 style="border: none; margin: 0;">Liste des catégories</h2>
                <?php $placeholder = 'Rechercher par libellé ou description...'; include('../../inc/admin_search_bar.php'); ?>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Libellé</th>
                        <th>Description</th>
                        <th>Catégorie parente</th>
                        <th>Produits liés</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($resultats) > 0): ?>
                        <?php while ($categorie = mysqli_fetch_assoc($resultats)): ?>
                            <tr>
                                <td>#<?php echo $categorie['idCategorie']; ?></td>
                                <td><strong><?php echo htmlspecialchars($categorie['libelle']); ?></strong></td>
                                <td><?php echo $categorie['description'] ? nl2br(htmlspecialchars($categorie['description'])) : '<span style="color:#999;">—</span>'; ?></td>
                                <td><?php echo $categorie['parent_libelle'] ? htmlspecialchars($categorie['parent_libelle']) : '<span style="color:#999;">Aucune</span>'; ?></td>
                                <td>
                                    <?php if ($categorie['nb_produits'] > 0): ?>
                                        <span class="badge-cat actif-oui"><?php echo $categorie['nb_produits']; ?> produit(s)</span>
                                    <?php else: ?>
                                        <span style="color:#999;">Aucun</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ((int) $categorie['actif'] === 1): ?>
                                        <span class="badge-cat actif-oui">Active</span>
                                    <?php else: ?>
                                        <span class="badge-cat actif-non">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="gestion_categories.php?idCategorie=<?php echo $categorie['idCategorie']; ?>"
                                       style="color: #2c3e50; text-decoration: none; font-size: 0.9rem; font-weight: bold; border: 1px solid #2c3e50; padding: 4px 8px; border-radius: 4px; display: block; margin-bottom: 15px;">
                                        Modifier
                                    </a>
                                    <a href="gestion_categories.php?action=supprimer&id=<?php echo $categorie['idCategorie']; ?>"
                                       style="color: #e74c3c; text-decoration: none; font-size: 0.9rem; font-weight: bold; border: 1px solid #e74c3c; padding: 4px 8px; border-radius: 4px;"
                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer définitivement cette catégorie ?');">
                                        Supprimer
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; color: #999;">Aucune catégorie dans la base de données.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function toggleFormulaire() {
            const contenu = document.getElementById('contenuFormulaire');
            const cheuron = document.getElementById('cheuronFormulaire');
            const estVisible = contenu.style.display !== 'none';
            contenu.style.display = estVisible ? 'none' : 'block';
            cheuron.textContent = estVisible ? '▼' : '▲';
        }
        <?php if ($recherche !== ''): ?>
            document.getElementById('listeCategories').scrollIntoView({ behavior: 'smooth', block: 'start' });
        <?php endif; ?>
    </script>
    <script src="<?php echo url('inc/toast.js'); ?>"></script>
</body>
</html>