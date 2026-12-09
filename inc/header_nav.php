<style>
     @media (max-width: 480px) {
        .header-nav {
            flex-direction: row;
            align-items: center;
            
        }

        h2{
            display: none;
        }

        .btn-cart{
            height: 40px;
            width: 150px;
            font-size: 14px;
        }
    }
</style>

<?php
// =========================================
// COMPOSANT RÉUTILISABLE : BARRE DE NAVIGATION HAUTE
// =========================================
// Usage :
//   <?php $cart_count = getCartCount($con, $_SESSION['id_utilisateur']); include('../inc/header_nav.php');
//
// Dépend de la fonction url() (définie dans inc/connexion.php) et de la
// variable $cart_count (le nombre d'articles du panier, 0 si non définie).
// Les styles (.header-nav, .btn-nav, .cart-badge...) sont dans css/shop.css.
// =========================================

require_once __DIR__ . '/fonction.php';

$cart_count = $cart_count ?? 0;
?>
<header class="header-nav">
    <a href="<?php echo url('acceuil/'); ?>" class="btn-nav btn-home">
        <i class="fas fa-arrow-left"></i> Accueil
    </a>
    <h2 style="font-weight: 800; color: #ff4757;">ZACHÈTE</h2>
    <?php if (isset($_SESSION['id_utilisateur'])): ?>
        <a href="<?php echo url('user/client/mes_commandes.php'); ?>" class="btn-nav btn-orders">
            <i class="fas fa-box-open"></i> Mes commandes
        </a>
    <?php endif; ?>
    <?php if (function_exists('estVendeurConnecte') && estVendeurConnecte()): ?>
        <a href="<?php echo url('user/vendeur/dashboard.php'); ?>" class="btn-nav btn-orders">
            <i class="fas fa-store"></i> Espace vendeur
        </a>
    <?php endif; ?>
    <a href="<?php echo url('user/client/panier_vue.php'); ?>" class="btn-nav btn-cart">
        <i class="fas fa-shopping-cart"></i> Mon Panier
        <span class="cart-badge" id="cartBadge"><?php echo $cart_count > 0 ? $cart_count : 0; ?></span>
    </a>
</header>