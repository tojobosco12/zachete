<?php
// Cart Widget Component - Include this file at the end of your page <body>
// Usage: <?php include('../inc/cart_widget.php');
// NOTE: Page must have session_start() already called before including this widget

require_once __DIR__ . '/cart_widget_helpers.php';

$idUser = $_SESSION['id_utilisateur'] ?? null;
$quantity_sum = 0;

if ($idUser && function_exists('connect')) {
    $con = connect();
    $quantity_sum = getCartItems($con, $idUser)['qty'];
}
?>

<?php if ($idUser): ?>
<div class="cart-widget" id="myCartWidget">
    <div class="cart-widget-header">
        <h3><i class="fas fa-shopping-cart"></i> <span>Mon Panier</span></h3>
        <div class="cart-header-actions">
            <span class="cart-count" id="cartCount"><?php echo $quantity_sum; ?></span>
            <button class="btn-toggle-widget" id="toggleBtn" onclick="toggleWidget(event)">−</button>
        </div>
    </div>

    <div class="cart-widget-body">
        <?php echo renderCartWidgetBody($con, $idUser); ?>
    </div>

    <div class="cart-widget-footer">
        <?php echo renderCartWidgetFooter($con, $idUser); ?>
    </div>
</div>

<script>
var CART_WIDGET_REFRESH_URL = '<?php echo url('inc/cart_widget_ajax.php'); ?>';

function applyMinimizedState() {
    const widget = document.getElementById('myCartWidget');
    const btn = document.getElementById('toggleBtn');
    if (!widget || !btn) return;
    if (localStorage.getItem('cartWidgetMinimized') === '1') {
        widget.classList.add('minimized');
        btn.innerHTML = '<i class="fas fa-shopping-cart"></i>';
    } else {
        widget.classList.remove('minimized');
        btn.innerHTML = '−';
    }
}

// Recharge le corps/pied du widget + le compteur via AJAX
function refreshCartWidget() {
    if (!window.CART_WIDGET_REFRESH_URL) return;
    fetch(window.CART_WIDGET_REFRESH_URL)
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (!data || !data.success) return;
            const body = document.querySelector('.cart-widget-body');
            const footer = document.querySelector('.cart-widget-footer');
            if (body) body.outerHTML = data.body;
            if (footer) footer.outerHTML = data.footer;
            const cartCount = document.getElementById('cartCount');
            if (cartCount) cartCount.textContent = data.count;
            applyMinimizedState();
        })
        .catch(function () {});
}

function toggleWidget(e) {
    e.stopPropagation();
    const widget = document.getElementById('myCartWidget');
    const btn = document.getElementById('toggleBtn');

    if (widget.classList.contains('minimized')) {
        // Mode ouvert : on remet l'icône Moins "−"
        widget.classList.remove('minimized');
        btn.innerHTML = '−';
        localStorage.setItem('cartWidgetMinimized', '0');
    } else {
        // Mode réduit : on met une icône d'agrandissement
        widget.classList.add('minimized');
        btn.innerHTML = '<i class="fas fa-shopping-cart"></i>';
        localStorage.setItem('cartWidgetMinimized', '1');
    }
}

function updateQty(e, idProd, action) {
    e.stopPropagation();
    fetch('../user/client/panier_vue.php?action=' + action + '&id=' + idProd)
        .catch(function () {})
        .then(function () { refreshCartWidget(); });
}

function removeFromCart(e, idProd) {
    e.stopPropagation();
    if (confirm('Supprimer cet article ?')) {
        fetch('../user/client/panier_vue.php?action=supprimer&id=' + idProd)
            .catch(function () {})
            .then(function () { refreshCartWidget(); });
    }
}

// Restaurer l'état sauvegardé au chargement de la page
applyMinimizedState();
</script>
<?php endif; ?>