<?php
session_start();
require_once '../../inc/fonction.php';

// Sécurité : Seuls les admins (idRole = 2) ont accès
if (!isset($_SESSION['id_role']) || $_SESSION['id_role'] != 2) {
    die("Accès refusé. Vous devez être administrateur.");
}

$con = connect();
// ==========================================
// TRAITEMENT DE LA SUPPRESSION D'UN PRODUIT
// ==========================================
if (isset($_GET['action']) && $_GET['action'] == 'supprimer' && isset($_GET['id'])) {
    $idSuppr = intval($_GET['id']);

    // Par sécurité, on utilise une requête directe avec ton lien de connexion
    $sqlDelete = "DELETE FROM produit WHERE idProduit = $idSuppr";

    if (mysqli_query($con, $sqlDelete)) {
        $message = "<p class='success'>Le produit #$idSuppr a été supprimé avec succès du catalogue.</p>";
    } else {
        // Si le produit est lié à une commande existante, MySQL bloquera la suppression (intégrité référentielle)
        $message = "<p class='error'>Impossible de supprimer ce produit car il est associé à un historique de commande ou de panier client.</p>";
    }
}
$message = "";

// ==========================================
// TRAITEMENT DU FORMULAIRE D'AJOUT
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['ajouter_produit'])) {
    // Nettoyage des données reçues pour éviter les injections/bugs
    $libelle = mysqli_real_escape_string($con, $_POST['libelle']);
    $description = mysqli_real_escape_string($con, $_POST['description']);
    $prix = floatval($_POST['prix']);
    $stock = intval($_POST['stock']);
    $urlPhoto = null;

    if (isset($_FILES['photoFile'])) {
        $uploadDir = '../../uploads/produits/';
        $uploadFile = $uploadDir . basename($_FILES['photoFile']['name']);

        // Vérification du type de fichier (optionnel mais recommandé)
        $fileType = strtolower(pathinfo($uploadFile, PATHINFO_EXTENSION));
        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (!in_array($fileType, $allowedTypes)) {
            $message = "<p class='error'>Type de fichier non autorisé. Veuillez télécharger une image (jpg, jpeg, png, gif, webp).</p>";
        } else {
            if (move_uploaded_file($_FILES['photoFile']['tmp_name'], $uploadFile)) {
                // Si le téléchargement est réussi, on peut utiliser le nom du fichier pour l'URL
                $urlPhoto = 'uploads/produits/' . basename($_FILES['photoFile']['name']);
            } else {
                $message = "<p class='error'>Erreur lors du téléchargement de l'image.</p>";
            }
        }
    }

    if (!empty($libelle) && $prix >= 0) {
        $stmtInsert = mysqli_prepare($con, "INSERT INTO produit (libelle, description, urlPhoto, prix, stock)
                                             VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmtInsert, "sssdi", $libelle, $description, $urlPhoto, $prix, $stock);

        if (mysqli_stmt_execute($stmtInsert)) {
            $idProduit = mysqli_insert_id($con);
            mysqli_stmt_close($stmtInsert);

            // Enregistrement du mouvement de stock initial (ENTREE)
            if ($stock > 0) {
                mysqli_query($con, "INSERT INTO mouvementStock (quantite, typeMouvement, idProduit)
                                     VALUES ($stock, 'ENTREE', $idProduit)");
            }

            // Association des catégories sélectionnées
            if (!empty($_POST['categories'])) {
                foreach ($_POST['categories'] as $idCategorie) {
                    $idCategorie = intval($idCategorie);
                    $sqlCat = "INSERT INTO categorieProduit (idCategorie, idProduit)
                               VALUES ($idCategorie, $idProduit)";
                    mysqli_query($con, $sqlCat);
                }
            }

            $message = "<p class='success'>Produit ajouté avec succès !</p>";
        } else {
            $message = "<p class='error'>Erreur lors de l'ajout : " . mysqli_stmt_error($stmtInsert) . "</p>";
            mysqli_stmt_close($stmtInsert);
        }
    } else {
        $message = "<p class='error'>Veuillez remplir correctement les champs obligatoires.</p>";
    }
}

// ==========================================
// TRAITEMENT DU FORMULAIRE DE MODIFICATION
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['modifier_produit'])) {
    $idModif = intval($_POST['idProduit']);
    $libelle = mysqli_real_escape_string($con, $_POST['libelle']);
    $description = mysqli_real_escape_string($con, $_POST['description']);
    $prix = floatval($_POST['prix']);
    $stock = intval($_POST['stock']);

    // Récupération de la photo actuelle et du stock actuel (gardés si aucune nouvelle image)
    $sqlPhoto = "SELECT urlPhoto, stock FROM produit WHERE idProduit = $idModif";
    $resPhoto = mysqli_query($con, $sqlPhoto);
    $rowPhoto = mysqli_fetch_assoc($resPhoto);
    $urlPhoto = $rowPhoto ? $rowPhoto['urlPhoto'] : null;
    $stockActuel = $rowPhoto ? intval($rowPhoto['stock']) : 0;

    // Traitement d'une éventuelle nouvelle image
    if (isset($_FILES['photoFile']) && !empty($_FILES['photoFile']['name'])) {
        $uploadDir = '../../uploads/produits/';
        $uploadFile = $uploadDir . basename($_FILES['photoFile']['name']);
        $fileType = strtolower(pathinfo($uploadFile, PATHINFO_EXTENSION));
        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (!in_array($fileType, $allowedTypes)) {
            $message = "<p class='error'>Type de fichier non autorisé. Veuillez télécharger une image (jpg, jpeg, png, gif, webp).</p>";
        } else {
            if (move_uploaded_file($_FILES['photoFile']['tmp_name'], $uploadFile)) {
                $urlPhoto = 'uploads/produits/' . basename($_FILES['photoFile']['name']);
            } else {
                $message = "<p class='error'>Erreur lors du téléchargement de l'image.</p>";
            }
        }
    }

    if (!empty($libelle) && $prix >= 0 && empty($message)) {
        $stmtUpdate = mysqli_prepare($con, "UPDATE produit
                                             SET libelle = ?, description = ?, urlPhoto = ?, prix = ?, stock = ?
                                             WHERE idProduit = ?");
        mysqli_stmt_bind_param($stmtUpdate, "sssdii", $libelle, $description, $urlPhoto, $prix, $stock, $idModif);

        if (mysqli_stmt_execute($stmtUpdate)) {
            mysqli_stmt_close($stmtUpdate);
            // Enregistrement du mouvement de stock si le stock a changé
            $diffStock = $stock - $stockActuel;

            if ($diffStock > 0) {
                mysqli_query($con, "INSERT INTO mouvementStock (quantite, typeMouvement, idProduit)
                                     VALUES ($diffStock, 'ENTREE', $idModif)");
            } elseif ($diffStock < 0) {
                mysqli_query($con, "INSERT INTO mouvementStock (quantite, typeMouvement, idProduit)
                                     VALUES (" . abs($diffStock) . ", 'SORTIE', $idModif)");
            }

            // Mise à jour des catégories : on supprime puis on réinsère
            mysqli_query($con, "DELETE FROM categorieProduit WHERE idProduit = $idModif");
            if (!empty($_POST['categories'])) {
                foreach ($_POST['categories'] as $idCategorie) {
                    $idCategorie = intval($idCategorie);
                    $sqlCat = "INSERT INTO categorieProduit (idCategorie, idProduit)
                               VALUES ($idCategorie, $idModif)";
                    mysqli_query($con, $sqlCat);
                }
            }

            $_SESSION['flash'] = "Produit $libelle modifié avec succès !";
            header("Location: gestion_produits.php");
            exit();
        } else {
            $message = "<p class='error'>Erreur lors de la modification : " . mysqli_stmt_error($stmtUpdate) . "</p>";
            mysqli_stmt_close($stmtUpdate);
        }
    } elseif (empty($message)) {
        $message = "<p class='error'>Veuillez remplir correctement les champs obligatoires.</p>";
    }
}

// ==========================================
// RÉCUPÉRATION DU PRODUIT À MODIFIER (mode édition)
// ==========================================
$produitModif = null;
$categoriesProduit = [];
if (isset($_GET['idProduit'])) {
    $idModif = intval($_GET['idProduit']);
    $sqlModif = "SELECT * FROM produit WHERE idProduit = $idModif";
    $resModif = mysqli_query($con, $sqlModif);

    if ($resModif && mysqli_num_rows($resModif) > 0) {
        $produitModif = mysqli_fetch_assoc($resModif);

        $sqlCatModif = "SELECT idCategorie FROM categorieProduit WHERE idProduit = $idModif";
        $resCatModif = mysqli_query($con, $sqlCatModif);
        while ($catModif = mysqli_fetch_assoc($resCatModif)) {
            $categoriesProduit[] = $catModif['idCategorie'];
        }
    }
}

// ==========================================
// RÉCUPÉRATION DES CATÉGORIES POUR LE MULTISELECT
// ==========================================
$categories = getCategoriesArborescence($con);

// ==========================================
// RÉCUPÉRATION DES PRODUITS POUR LE TABLEAU
// ==========================================
$recherche = isset($_GET['recherche']) ? trim($_GET['recherche']) : '';
$sqlSelect = "SELECT * FROM produit";

if ($recherche !== '') {
    $rechercheEsc = mysqli_real_escape_string($con, $recherche);
    $sqlSelect .= " WHERE libelle LIKE '%$rechercheEsc%' OR description LIKE '%$rechercheEsc%'";
}

$sqlSelect .= " ORDER BY dateCreation DESC";
$resultats = mysqli_query($con, $sqlSelect);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin | Gestion des Produits</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/admin.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('css/toast.css'); ?>">
    <style>
        .content { max-width: 1000px; }
        .stock-badge { padding: 4px 8px; border-radius: 4px; font-weight: bold; font-size: 0.9rem; }
        .stock-ok { background: #e8f8f5; color: #2ecc71; }
        .stock-low { background: #fdf2e9; color: #e67e22; }
    </style>
</head>
<body>

    <?php include('../../inc/admin_sidebar.php'); ?>

    <div class="content">
        <h1>Gestion du Catalogue Articles</h1>

        <?php echo $message; ?>

        <?php afficherFlash(); ?>

        <div class="form-container">
            <h2 id="titreFormulaire" style="cursor: pointer; display: flex; justify-content: space-between; align-items: center;"
                onclick="toggleFormulaire()">
                <span><?php echo $produitModif ? "Modifier le produit : " . $produitModif['libelle'] : "Ajouter un nouveau produit"; ?></span>
                <span id="cheuronFormulaire" style="font-size: 1.2rem;"><?php echo $produitModif ? '▲' : '▼'; ?></span>
            </h2>
            <div id="contenuFormulaire" style="<?php echo $produitModif ? '' : 'display: none;'; ?>">
                <form action="" method="POST" enctype="multipart/form-data">
                <?php if ($produitModif): ?>
                    <input type="hidden" name="idProduit" value="<?php echo $produitModif['idProduit']; ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label for="libelle">Nom du produit <span class="req">*</span></label>
                    <input type="text" id="libelle" name="libelle" required placeholder="Ex: Flûte à bec Aulos Studio"
                           value="<?php echo $produitModif ? htmlspecialchars($produitModif['libelle']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="3" placeholder="Description des caractéristiques de l'instrument..."><?php echo $produitModif ? htmlspecialchars($produitModif['description']) : ''; ?></textarea>
                </div>
                <div class="form-group" style="display: flex; gap: 15px;">
                    <div style="flex: 1;">
                        <label for="prix">Prix (Ar) <span class="req">*</span></label>
                        <input type="number" id="prix" name="prix" step="0.01" min="0" required placeholder="0.00"
                               value="<?php echo $produitModif ? $produitModif['prix'] : ''; ?>">
                    </div>
                    <div style="flex: 1;">
                        <label for="stock">Stock Initial</label>
                        <input type="number" id="stock" name="stock" min="0" value="<?php echo $produitModif ? $produitModif['stock'] : 0; ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="photoFile">Image du produit</label>
                    <?php if ($produitModif && !empty($produitModif['urlPhoto'])): ?>
                        <div style="margin-bottom: 8px;">
                            <img src="../../<?php echo $produitModif['urlPhoto']; ?>" alt="Image actuelle" style="max-width: 100px; max-height: 100px; border-radius: 4px;">
                            <small style="color: #999; display: block;">Image actuelle. Sélectionnez un fichier pour la remplacer.</small>
                        </div>
                    <?php endif; ?>
                    <input type="file" id="photoFile" name="photoFile">
                </div>
                <div class="form-group">
                    <label>Catégories du produit</label>
                    <input type="text" id="catSearch" placeholder="Rechercher une catégorie..." autocomplete="off"
                           style="width: 100%; box-sizing: border-box; padding: 8px 12px; border: 1px solid #ddd; border-radius: 8px; margin-bottom: 8px; font-size: 13px;">
                    <div id="catList" style="max-height: 200px; overflow-y: auto; border: 1px solid #ddd; border-radius: 8px; padding: 8px 10px;">
                        <?php foreach ($categories as $cat): ?>
                            <div class="cat-group">
                                <label style="display: flex; align-items: center; gap: 8px; padding: 4px 0; cursor: pointer; font-size: 14px; font-weight: bold;">
                                    <input type="checkbox" name="categories[]" value="<?php echo (int) $cat['idCategorie']; ?>" style="width: max-content;"
                                           <?php echo $produitModif && in_array((int) $cat['idCategorie'], $categoriesProduit) ? 'checked' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['libelle']); ?>
                                </label>
                                <?php if (!empty($cat['sous_categories'])): ?>
                                    <div style="padding-left: 20px;">
                                        <?php foreach ($cat['sous_categories'] as $sousCat): ?>
                                            <label style="display: flex; align-items: center; gap: 8px; padding: 3px 0; cursor: pointer; font-size: 13px; font-weight: normal;">
                                                <input type="checkbox" name="categories[]" value="<?php echo (int) $sousCat['idCategorie']; ?>" style="width: max-content;"
                                                       <?php echo $produitModif && in_array((int) $sousCat['idCategorie'], $categoriesProduit) ? 'checked' : ''; ?>>
                                                <?php echo htmlspecialchars($sousCat['libelle']); ?>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php if ($produitModif): ?>
                    <button type="submit" name="modifier_produit" class="btn-submit">Enregistrer les modifications</button>
                    <a href="gestion_produits.php" class="btn-annuler">Annuler la modification</a>
                <?php else: ?>
                    <button type="submit" name="ajouter_produit" class="btn-submit">Ajouter l'article au catalogue</button>
                <?php endif; ?>
                </form>
            </div>
        </div>

<div class="table-container" id="listeProduits">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h2 style="border: none; margin: 0;">Articles en vente</h2>
        <?php $placeholder = 'Rechercher par libellé ou description...'; include('../../inc/admin_search_bar.php'); ?>
    </div>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Photo</th>
                <th>Libellé</th>
                <th>Catégories</th>
                <th>Prix</th>
                <th>Stock disponible</th>
                <th>Date d'ajout</th>
                <th>Action</th> </tr>
        </thead>
        <tbody>
            <?php if (mysqli_num_rows($resultats) > 0): ?>
                <?php while ($produit = mysqli_fetch_assoc($resultats)): ?>
                    <tr>
                        <td>#<?php echo $produit['idProduit']; ?></td>
                        <td>
                            <?php if (!empty($produit['urlPhoto'])): ?>
                                <img src="../../<?php echo $produit['urlPhoto']; ?>" alt="<?php echo htmlspecialchars($produit['libelle']); ?>" style="max-width: 50px; max-height: 50px;">
                            <?php endif; ?>
                        </td>
                        <td><strong><?php echo htmlspecialchars($produit['libelle']); ?></strong></td>
                        <td>
                            <?php
                                $categorieListe = getCategoriesForProduct($con, $produit['idProduit']);
                                $categorieListe = array_map('htmlspecialchars', $categorieListe);
                                echo !empty($categorieListe) ? implode(', ', $categorieListe) : '<span style="color:#999;">Aucune</span>';
                            ?>
                        </td>
                        <td><?php echo number_format($produit['prix'], 2, ',', ' '); ?> Ar</td>
                        <td>
                            <?php if ($produit['stock'] > 5): ?>
                                <span class="stock-badge stock-ok"><?php echo $produit['stock']; ?> en stock</span>
                            <?php else: ?>
                                <span class="stock-badge stock-low"><?php echo $produit['stock']; ?> faible !</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('d/m/Y', strtotime($produit['dateCreation'])); ?></td>

                        <td>
                            <a href="gestion_produits.php?idProduit=<?php echo $produit['idProduit']; ?>"
                               style="color: #2c3e50; text-decoration: none; font-size: 0.9rem; font-weight: bold; border: 1px solid #2c3e50; padding: 4px 8px; border-radius: 4px; display: block; margin-bottom: 15px;">
                                Modifier
                            </a>
                            <a href="gestion_produits.php?action=supprimer&id=<?php echo $produit['idProduit']; ?>"
                               style="color: #e74c3c; text-decoration: none; font-size: 0.9rem; font-weight: bold; border: 1px solid #e74c3c; padding: 4px 8px; border-radius: 4px;"
                               onclick="return confirm('Êtes-vous sûr de vouloir supprimer définitivement ce produit ?');">
                                Supprimer
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" style="text-align: center; color: #999;">Aucun produit dans la base de données.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
    <script>
        function toggleFormulaire() {
            const contenu = document.getElementById('contenuFormulaire');
            const cheuron = document.getElementById('cheuronFormulaire');
            const estVisible = contenu.style.display !== 'none';
            contenu.style.display = estVisible ? 'none' : 'block';
            cheuron.textContent = estVisible ? '▼' : '▲';
        }

        // Recherche de catégories dans la liste à cocher
        const catSearch = document.getElementById('catSearch');
        const catList = document.getElementById('catList');
        if (catSearch && catList) {
            catSearch.addEventListener('input', function () {
                const q = catSearch.value.trim().toLowerCase();
                Array.from(catList.querySelectorAll('label')).forEach(function (lbl) {
                    lbl.style.display = (q === '' || lbl.textContent.toLowerCase().indexOf(q) !== -1) ? '' : 'none';
                });
                Array.from(catList.querySelectorAll('.cat-group')).forEach(function (group) {
                    const hasVisible = Array.from(group.querySelectorAll('label')).some(function (lbl) {
                        return lbl.style.display !== 'none';
                    });
                    group.style.display = hasVisible ? '' : 'none';
                });
            });
        }
        <?php if ($recherche !== ''): ?>
            document.getElementById('listeProduits').scrollIntoView({ behavior: 'smooth', block: 'start' });
        <?php endif; ?>
    </script>
    <script src="../../inc/toast.js"></script>
</body>
</html>