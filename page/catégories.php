<?php
session_start();
include("../inc/fonction.php");
include("../inc/connexion.php");
include("../inc/product_card.php");
$con = connect();

$categories = getCategoriesPrincipales($con);
$cart_count = getCartCountForCurrentUser($con);

$projectPath = '/' . basename(dirname(dirname(__FILE__)));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catégories | Zachète</title>
    <link rel="icon" type="image/png" size="32*32" href="favicon.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/shop.css'); ?>?v=8">
    <link rel="stylesheet" href="<?php echo url('css/toast.css'); ?>">*
    
<style>
    @media (max-width: 480px) {
        .categories-grid{
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
                padding: 10px;
            }
            .subcategory-list{
                display: none;
            }
    }
</style>
</head>
<body>

    <?php include('../inc/header_nav.php'); ?>

    <section class="categories-page">
        <div class="categories-header">
            <h1 class="section-title">Découvrez nos catégories</h1>
            <p>Trouvez rapidement les produits qui correspondent à vos besoins parmi notre sélection.</p>
        </div>

        <div class="categories-grid">
            <?php foreach ($categories as $categorie): ?>
                <?php
                $sousCategories = getSousCategories($con, $categorie['idCategorie']);
                $nombreProduits = compterProduitsCategorie($con, $categorie['idCategorie']);
                ?>
                <article class="category-card">
                    <div class="category-image">
                        <?php if (!empty($categorie['urlPhoto'])): ?>
                            <img src="<?php echo htmlspecialchars($projectPath) . '/' . htmlspecialchars($categorie['urlPhoto']); ?>" alt="<?php echo htmlspecialchars($categorie['libelle']); ?>">
                        <?php else: ?>
                            <div class="category-placeholder">
                                <i class="fas fa-tags"></i>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="category-content">
                        <h2><?php echo htmlspecialchars($categorie['libelle']); ?></h2>

                        <?php if (!empty($categorie['description'])): ?>
                            <p class="category-description"><?php echo nl2br(htmlspecialchars($categorie['description'])); ?></p>
                        <?php endif; ?>

                        <p class="product-count">
                            <?php echo (int) $nombreProduits; ?> produit(s)
                        </p>

                        <?php if (!empty($sousCategories)): ?>
                            <div class="subcategory-list">
                                <?php foreach ($sousCategories as $sousCategorie): ?>
                                    <a href="<?php echo url('page/produit.php?categorie=' . (int) $sousCategorie['idCategorie']); ?>" class="subcategory">
                                        <?php echo htmlspecialchars($sousCategorie['libelle']); ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <a href="<?php echo url('page/produit.php?categorie=' . (int) $categorie['idCategorie']); ?>" class="category-button">
                            Voir les produits
                            <span><i class="fas fa-arrow-right"></i></span>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>

            <?php if (empty($categories)): ?>
                <p class="no-result">Aucune catégorie disponible pour le moment.</p>
            <?php endif; ?>
        </div>
    </section>

    <script src="<?php echo url('inc/toast.js'); ?>"></script>
    <script src="<?php echo url('inc/cart_ajax.js'); ?>"></script>

    <?php include('../inc/cart_widget.php'); ?>

</body>
</html>