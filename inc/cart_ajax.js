// =========================================
// Gestion centralisée des boutons "Ajouter au panier"
// =========================================
// Attendu avant inclusion :
//   window.CART_LOGGED_IN = true/false  (booléen indiquant si l'utilisateur est connecté)
// =========================================

document.addEventListener('DOMContentLoaded', function () {
    var buttons = document.querySelectorAll('.add-to-cart');

    buttons.forEach(function (button) {
        button.addEventListener('click', function (e) {
            e.preventDefault();

            var link = button.closest('a');
            if (!link) {
                return;
            }

            if (window.CART_LOGGED_IN === false) {
                window.location.href = '../page/login.php';
                return;
            }

            fetch(link.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (response) {
                return response.json();
            })
            .then(function (data) {
                if (data.success) {
                    var cartCount = document.getElementById('cartCount');
                    var cartBadge = document.getElementById('cartBadge');

                    if (cartCount) cartCount.textContent = data.cart_count;
                    if (cartBadge) cartBadge.textContent = data.cart_count;

                    var badge = cartBadge || cartCount;
                    if (badge) {
                        badge.style.transform = 'scale(1.3)';
                        setTimeout(function () {
                            badge.style.transform = 'scale(1)';
                        }, 200);
                    }

                    showToast('Article ajouté au panier!', 'success');

                    if (typeof refreshCartWidget === 'function') {
                        refreshCartWidget();
                    }
                } else {
                    showToast(data.message || 'Impossible d\'ajouter au panier.', 'error');
                }
            })
            .catch(function (error) {
                console.error('Erreur:', error);
            });
        });
    });
});