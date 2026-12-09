<?php
session_start();
include("../inc/fonction.php");
include("../inc/connexion.php");
include("../inc/product_card.php");
$con = connect();

$categories = getCategoriesArborescence($con);
$selectedCats = isset($_GET['categorie']) ? array_map('intval', (array) $_GET['categorie']) : [];

if (!empty($selectedCats)) {
    $produits = getProduitsParCategories($con, $selectedCats);
} else {
    $produits = getProduits();
}

$cart_count = getCartCountForCurrentUser($con);

$projectPath = '/' . basename(dirname(dirname(__FILE__)));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Boutique | Zachète</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/shop.css'); ?>?v=8">
<link rel="stylesheet" href="<?php echo url('css/toast.css'); ?>">

    <style>
@media (max-width: 480px) { 
            .product-grid{
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            padding: 20px;
            }
        }
        
    </style>
</head>
<body>

    <?php include('../inc/header_nav.php'); ?>

    <section class="products" id="produits">
        <h2 class="section-title">Nos Produits Exclusivement pour Vous</h2>

        <div class="catalog">
            <aside class="filter-sidebar">
                <h3>Filtrer par catégorie</h3>
                <form method="GET" action="">
                    <button type="submit" class="filter-btn">Filtrer</button>
                    <a href="<?php echo url('page/produit.php'); ?>" class="filter-reset">Tout afficher</a>
                    <hr class="filter-divider">
                    <div class="filter-search">
                        <input type="text" id="catSearch" placeholder="Rechercher une catégorie..." autocomplete="off">
                    </div>
                    <div id="catList">
                    <?php foreach ($categories as $cat): ?>
                        <?php
                        $groupeOuvert = false;
                        if (!empty($cat['sous_categories'])) {
                            foreach ($cat['sous_categories'] as $sc) {
                                if (in_array((int) $sc['idCategorie'], $selectedCats)) { $groupeOuvert = true; break; }
                            }
                        }
                        ?>
                        <div class="filter-group<?php echo $groupeOuvert ? ' open' : ''; ?>">
                            <label class="filter-option filter-parent" data-name="<?php echo strtolower(htmlspecialchars($cat['libelle'])); ?>" onclick="toggleFilterChildren(event, this)">
                                <input type="checkbox" name="categorie[]"
                                       value="<?php echo (int) $cat['idCategorie']; ?>"
                                       <?php echo in_array((int) $cat['idCategorie'], $selectedCats) ? 'checked' : ''; ?>>
                                <span><?php echo htmlspecialchars($cat['libelle']); ?></span>
                                <?php if (!empty($cat['sous_categories'])): ?>
                                    <i class="fas fa-chevron-down filter-arrow"></i>
                                <?php endif; ?>
                            </label>
                            <?php if (!empty($cat['sous_categories'])): ?>
                                <div class="filter-children">
                                    <?php foreach ($cat['sous_categories'] as $sousCat): ?>
                                        <label class="filter-option" data-name="<?php echo strtolower(htmlspecialchars($sousCat['libelle'])); ?>">
                                            <input type="checkbox" name="categorie[]"
                                                   value="<?php echo (int) $sousCat['idCategorie']; ?>"
                                                   <?php echo in_array((int) $sousCat['idCategorie'], $selectedCats) ? 'checked' : ''; ?>>
                                            <?php echo htmlspecialchars($sousCat['libelle']); ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    </div>
                    <p class="filter-no-match" id="catNoMatch" style="display:none;">Aucune catégorie trouvée.</p>
                </form>
            </aside>

            <div class="product-grid">
                <?php if ($produits && mysqli_num_rows($produits) > 0): ?>
                    <?php while($produit = mysqli_fetch_assoc($produits)){
                        renderProductCard($produit, $con, $projectPath);
                    } ?>
                <?php else: ?>
                    <p class="no-result">Aucun produit ne correspond à cette catégorie.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <script>window.CART_LOGGED_IN = <?php echo isset($_SESSION["id_utilisateur"]) ? 'true' : 'false'; ?>;</script>
    <script>
        function toggleFilterChildren(event, label) {
            if (event.target.tagName === 'INPUT') return;
            var group = label.closest('.filter-group');
            if (!group) return;
            group.classList.toggle('open');
        }
    </script>
    <script>
        (function () {
            var search = document.getElementById('catSearch');
            var list = document.getElementById('catList');
            var noMatch = document.getElementById('catNoMatch');
            if (!search || !list) return;
            search.addEventListener('input', function () {
                var q = search.value.trim().toLowerCase();
                var visible = 0;
                list.querySelectorAll('.filter-option').forEach(function (opt) {
                    var match = opt.getAttribute('data-name').indexOf(q) !== -1;
                    opt.style.display = match ? '' : 'none';
                    if (match) visible++;
                });
                list.querySelectorAll('.filter-group').forEach(function (group) {
                    var hasVisible = Array.prototype.some.call(group.querySelectorAll('.filter-option'), function (opt) {
                        return opt.style.display !== 'none';
                    });
                    group.style.display = hasVisible ? '' : 'none';
                    // Auto-déplie le groupe s'il contient une correspondance
                    if (hasVisible && q !== '') group.classList.add('open');
                });
                noMatch.style.display = visible ? 'none' : 'block';
            });
        })();
    </script>
    <script src="<?php echo url('inc/toast.js'); ?>"></script>
    <script src="<?php echo url('inc/cart_ajax.js'); ?>"></script>

    <?php include('../inc/cart_widget.php'); ?>

</body>
</html>