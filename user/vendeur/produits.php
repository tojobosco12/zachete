<?php
session_start();
require_once '../../inc/fonction.php';
$con = connect();

// Sécurité : vendeur connecté ET validé.
if (!estVendeurConnecte()) {
    die("Accès refusé.");
}
if (getStatutVendeur($con, (int) $_SESSION['id_utilisateur']) !== 'ACTIF') {
    die("Compte vendeur non actif.");
}

$idVendeur = (int) $_SESSION['id_utilisateur'];

// ---- Actions POST ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'ajouter' || $action === 'modifier') {
        $idProduit = isset($_POST['idProduit']) ? (int) $_POST['idProduit'] : 0;
        $libelle = trim($_POST['libelle'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $prix = $_POST['prix'] ?? '';
        $stock = (int) ($_POST['stock'] ?? 0);
        $idCategorie = (int) ($_POST['idCategorie'] ?? 0);

        $erreurs = [];
        if ($libelle === '') {
            $erreurs[] = 'Le nom du produit est obligatoire.';
        }
        if ($prix === '' || !is_numeric($prix) || (float) $prix <= 0) {
            $erreurs[] = 'Le prix doit être un nombre positif.';
        }
        if ($stock < 0) {
            $erreurs[] = 'Le stock ne peut pas être négatif.';
        }
        if ($idCategorie <= 0) {
            $erreurs[] = 'Veuillez choisir une catégorie.';
        }

        // Upload image (nouvelle image ou remplacement)
        $image = null;
        if (!empty($_FILES['urlPhoto']['name'])) {
            $image = uploaderImage($_FILES['urlPhoto'], 'uploads/produits', 'produit');
            if ($image === false) {
                $erreurs[] = 'Image invalide. Formats acceptés : jpg, jpeg, png, gif, webp.';
            }
        }

        if (empty($erreurs)) {
            $prix = (float) $prix;
            if ($action === 'ajouter') {
                $libelleE = mysqli_real_escape_string($con, $libelle);
                $descriptionE = mysqli_real_escape_string($con, $description);
                $imageSql = $image !== null ? "'" . mysqli_real_escape_string($con, $image) . "'" : "NULL";
                $sql = "INSERT INTO produit (libelle, description, urlPhoto, prix, stock, idVendeur, actif)
                        VALUES ('$libelleE', '$descriptionE', $imageSql, $prix, $stock, $idVendeur, 1)";
                mysqli_query($con, $sql);
                if (mysqli_affected_rows($con) > 0) {
                    $newId = mysqli_insert_id($con);
                    mysqli_query($con, "INSERT INTO categorieProduit (idProduit, idCategorie) VALUES ($newId, $idCategorie)");
                    flash('Produit ajouté avec succès.', 'success');
                } else {
                    flash('Erreur lors de l\'ajout du produit.', 'error');
                }
            } else {
                // Modifier : le produit doit appartenir au vendeur
                if (!produitAppartientAVendeur($con, $idProduit, $idVendeur)) {
                    flash('Produit introuvable ou non autorisé.', 'error');
                } else {
                    $libelleE = mysqli_real_escape_string($con, $libelle);
                    $descriptionE = mysqli_real_escape_string($con, $description);
                    $sql = "UPDATE produit SET libelle = '$libelleE', description = '$descriptionE',
                            prix = $prix, stock = $stock";
                    if ($image !== null) {
                        $sql .= ", urlPhoto = '" . mysqli_real_escape_string($con, $image) . "'";
                    }
                    $sql .= " WHERE idProduit = $idProduit AND idVendeur = $idVendeur";
                    mysqli_query($con, $sql);
                    mysqli_query($con, "DELETE FROM categorieProduit WHERE idProduit = $idProduit");
                    mysqli_query($con, "INSERT INTO categorieProduit (idProduit, idCategorie) VALUES ($idProduit, $idCategorie)");
                    flash('Produit modifié avec succès.', 'success');
                }
            }
        } else {
            flash(implode(' ', $erreurs), 'error');
        }
        header('Location: produits.php');
        exit;
    }

    if ($action === 'supprimer') {
        $idProduit = (int) ($_POST['idProduit'] ?? 0);
        if (produitAppartientAVendeur($con, $idProduit, $idVendeur)) {
            mysqli_query($con, "DELETE FROM categorieProduit WHERE idProduit = $idProduit");
            mysqli_query($con, "DELETE FROM produit WHERE idProduit = $idProduit AND idVendeur = $idVendeur");
            flash('Produit supprimé.', 'success');
        } else {
            flash('Produit introuvable ou non autorisé.', 'error');
        }
        header('Location: produits.php');
        exit;
    }

    if ($action === 'toggle_actif') {
        $idProduit = (int) ($_POST['idProduit'] ?? 0);
        if (produitAppartientAVendeur($con, $idProduit, $idVendeur)) {
            $res = mysqli_query($con, "SELECT actif FROM produit WHERE idProduit = $idProduit");
            $actif = $res && ($row = mysqli_fetch_assoc($res)) ? (int) $row['actif'] : 1;
            $nouveau = $actif ? 0 : 1;
            mysqli_query($con, "UPDATE produit SET actif = $nouveau WHERE idProduit = $idProduit AND idVendeur = $idVendeur");
            flash($nouveau ? 'Produit remis en vente.' : 'Produit retiré de la vente.', 'success');
        } else {
            flash('Produit introuvable ou non autorisé.', 'error');
        }
        header('Location: produits.php');
        exit;
    }
}

// ---- Chargement des données ----
$recherche = trim($_GET['recherche'] ?? '');
$produits = getProduitsVendeur($con, $idVendeur, $recherche);

// Catégories pour le formulaire (arborescence)
$categories = getCategoriesArborescence();

// Produit en cours de modification
$produitEdit = null;
if (isset($_GET['modifier'])) {
    $idEdit = (int) $_GET['modifier'];
    if (produitAppartientAVendeur($con, $idEdit, $idVendeur)) {
        $res = mysqli_query($con, "SELECT * FROM produit WHERE idProduit = $idEdit");
        $produitEdit = $res ? mysqli_fetch_assoc($res) : null;
        if ($produitEdit) {
            $resCat = mysqli_query($con, "SELECT idCategorie FROM categorieProduit WHERE idProduit = $idEdit");
            $produitEdit['idCategorie'] = $resCat && ($c = mysqli_fetch_assoc($resCat)) ? (int) $c['idCategorie'] : 0;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes produits | Espace vendeur</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/vendeur.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('css/toast.css'); ?>">
</head>
<body>

    <?php include('../../inc/vendeur_sidebar.php'); ?>

    <div class="content">
        <h1><i class="fas fa-box"></i> Mes produits</h1>

        <div class="form-container">
            <h2><?php echo $produitEdit ? 'Modifier le produit' : 'Ajouter un produit'; ?></h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="<?php echo $produitEdit ? 'modifier' : 'ajouter'; ?>">
                <?php if ($produitEdit): ?>
                    <input type="hidden" name="idProduit" value="<?php echo $produitEdit['idProduit']; ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label>Nom du produit *</label>
                    <input type="text" name="libelle" value="<?php echo htmlspecialchars($produitEdit['libelle'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="4"><?php echo htmlspecialchars($produitEdit['description'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label>Prix (Ar) *</label>
                    <input type="number" step="0.01" min="0.01" name="prix" value="<?php echo htmlspecialchars($produitEdit['prix'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Stock *</label>
                    <input type="number" min="0" name="stock" value="<?php echo htmlspecialchars($produitEdit['stock'] ?? '0'); ?>" required>
                </div>
                <div class="form-group">
                    <label>Catégorie *</label>
                    <select name="idCategorie" required>
                        <option value="">-- Choisir --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['idCategorie']; ?>"
                                <?php echo ($produitEdit && (int) $produitEdit['idCategorie'] === (int) $cat['idCategorie']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['libelle']); ?>
                            </option>
                            <?php if (!empty($cat['sous'])):
                                foreach ($cat['sous'] as $sous): ?>
                                    <option value="<?php echo $sous['idCategorie']; ?>"
                                        <?php echo ($produitEdit && (int) $produitEdit['idCategorie'] === (int) $sous['idCategorie']) ? 'selected' : ''; ?>>
                                        &nbsp;&nbsp;↳ <?php echo htmlspecialchars($sous['libelle']); ?>
                                    </option>
                                <?php endforeach;
                            endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Image du produit</label>
                    <input type="file" name="urlPhoto" accept="image/*">
                    <div class="form-hint">Formats : jpg, jpeg, png, gif, webp. Laisser vide pour conserver l'image actuelle.</div>
                    <?php if ($produitEdit && !empty($produitEdit['urlPhoto'])): ?>
                        <img src="<?php echo url($produitEdit['urlPhoto']); ?>" alt="Aperçu" style="width:70px;height:70px;object-fit:cover;border-radius:8px;margin-top:8px;">
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn-submit"><?php echo $produitEdit ? 'Enregistrer les modifications' : 'Ajouter le produit'; ?></button>
                <?php if ($produitEdit): ?>
                    <a href="produits.php" class="btn-annuler">Annuler</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-container">
            <h2>Liste de mes produits</h2>
            <form method="GET" style="display:flex;gap:8px;margin:14px 0;">
                <input type="text" name="recherche" value="<?php echo htmlspecialchars($recherche); ?>" placeholder="Rechercher un produit..."
                       style="flex:1;padding:9px;border:1px solid #d7dbe0;border-radius:8px;">
                <button type="submit" class="btn-update">Rechercher</button>
            </form>
            <?php if ($produits && mysqli_num_rows($produits) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Produit</th>
                            <th>Prix</th>
                            <th>Stock</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($p = mysqli_fetch_assoc($produits)): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($p['urlPhoto'])): ?>
                                        <img src="<?php echo url($p['urlPhoto']); ?>" class="mini-thumb" alt="Produit">
                                    <?php else: ?>
                                        <span style="color:#bbb;"><i class="fas fa-image"></i></span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?php echo htmlspecialchars($p['libelle']); ?></strong></td>
                                <td><?php echo number_format((float) $p['prix'], 0, ',', ' '); ?> Ar</td>
                                <td><?php echo (int) $p['stock']; ?></td>
                                <td>
                                    <?php if ((int) $p['actif']): ?>
                                        <span class="badge badge-actif">En vente</span>
                                    <?php else: ?>
                                        <span class="badge badge-inactif">Retiré</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="toggle_actif">
                                        <input type="hidden" name="idProduit" value="<?php echo $p['idProduit']; ?>">
                                        <button type="submit" class="btn-outline <?php echo (int) $p['actif'] ? 'orange' : 'green'; ?>">
                                            <?php echo (int) $p['actif'] ? 'Retirer' : 'Mettre en vente'; ?>
                                        </button>
                                    </form>
                                    <a href="produits.php?modifier=<?php echo $p['idProduit']; ?>" class="btn-outline">Modifier</a>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer ce produit définitivement ?');">
                                        <input type="hidden" name="action" value="supprimer">
                                        <input type="hidden" name="idProduit" value="<?php echo $p['idProduit']; ?>">
                                        <button type="submit" class="btn-delete" title="Supprimer"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color:#999;">Aucun produit trouvé.</p>
            <?php endif; ?>
        </div>
    </div>

    <?php afficherFlash(); ?>
    <?php afficherFlash(); ?>
    <script src="<?php echo url('inc/toast.js'); ?>"></script>
</body>
</html>