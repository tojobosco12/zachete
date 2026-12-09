// =========================================
// COMPOSANT RÉUTILISABLE : TOAST NOTIFICATIONS
// =========================================
// Usage :
//   <script src="<?php echo url('inc/toast.js'); ?>"></script>
//   showToast('Message', 'success' | 'error' | 'info', duréeMs);
// Les styles (.toast-container, .toast...) sont dans css/shop.css.
// =========================================

(function () {
    function getContainer() {
        var container = document.querySelector('.toast-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'toast-container';
            document.body.appendChild(container);
        }
        return container;
    }

    window.showToast = function (message, type, duration) {
        type = type || 'success';
        duration = duration || 3500;

        var icons = {
            success: 'fa-check-circle',
            error: 'fa-exclamation-circle',
            info: 'fa-info-circle'
        };

        var toast = document.createElement('div');
        toast.className = 'toast toast-' + type;
        toast.innerHTML = '<i class="fas ' + (icons[type] || icons.info) + '"></i><span>' + message + '</span>';

        getContainer().appendChild(toast);

        setTimeout(function () {
            toast.classList.add('toast-hide');
        }, duration);

        setTimeout(function () {
            toast.remove();
        }, duration + 400);
    };

    // Affiche les toasts en attente (posés par afficherFlash() avant le chargement de ce script)
    if (window.__flashToasts) {
        window.__flashToasts.forEach(function (t) {
            window.showToast(t.message, t.type);
        });
        window.__flashToasts = [];
    }
})();