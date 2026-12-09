<?php
require_once __DIR__ . '/fonction.php';
// =========================================
// COMPOSANT RÉUTILISABLE : CARTE PRODUIT
// =========================================
// Usage :
//   include('../inc/product_card.php'); // une fois en haut de page
//   renderProductCard($product, $con, $projectPath, $maxCategories = 0, $showEllipsis = false);
//
// Paramètres :
//   $product       : tableau du produit (idProduit, libelle, description, prix, stock, urlPhoto)
//   $con           : connexion mysqli (utilisée pour récupérer les catégories du produit)
//   $projectPath   : chemin racine du projet (ex : '/newproject')
//   $maxCategories : nombre max de badges de catégories (0 = toutes)
//   $showEllipsis  : afficher un badge "..." si le produit a plus de $maxCategories catégories
// =========================================

if (!function_exists('renderProductCard')) {
    function renderProductCard($product, $con = null, $projectPath = '', $maxCategories = 0, $showEllipsis = false) {
        // Récupération des catégories du produit
        $produitCategories = [];
        if ($con) {
            $produitCategories = getCategoriesForProduct($con, $product['idProduit']);
        }

        $nbTotalCategories = count($produitCategories);
        if ($maxCategories > 0) {
            $produitCategories = array_slice($produitCategories, 0, $maxCategories);
        }
        $detailLink = url('page/detail_produit.php?id=' . (int) $product['idProduit']);
        ?>
        <div class="product-card">
            <a href="<?php echo $detailLink; ?>">
                <img src="<?php echo htmlspecialchars($projectPath) . '/' . htmlspecialchars($product['urlPhoto']); ?>" alt="<?php echo htmlspecialchars($product['libelle']); ?>">
            </a>
            <a href="<?php echo $detailLink; ?>">
                <h3><?php echo htmlspecialchars($product['libelle']); ?></h3>
            </a>
            <p class="description"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
            <p class="price"><?php echo number_format((float) $product['prix'], 0, ',', ' '); ?></p>
            <p class="stock">Stock: <?php echo (int) $product['stock']; ?></p>
            <?php if (!empty($produitCategories)): ?>
                <div class="categories">
                    <?php foreach ($produitCategories as $libelleCat): ?>
                        <span class="categorie-badge"><?php echo htmlspecialchars($libelleCat); ?></span>
                    <?php endforeach; ?>
                    <?php if ($showEllipsis && $nbTotalCategories > $maxCategories): ?>
                        <span class="categorie-badge">...</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <a href="<?php echo url('user/client/ajouter_au_panier.php?id=' . (int) $product['idProduit']); ?>">
                <button type="button" class="add-to-cart">Ajouter au panier</button>
            </a>
        </div>
        <?php
    }
}