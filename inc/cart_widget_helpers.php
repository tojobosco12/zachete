<?php
// =========================================
// HELPERS DU WIDGET PANIER (réutilisés par inc/cart_widget.php
// et par l'endpoint AJAX inc/cart_widget_ajax.php)
// =========================================

if (!function_exists('getCartItems')) {
    function getCartItems($con, $idUser) {
        $idUser = (int) $idUser;
        $sql = "SELECT pa.idProduit, p.libelle, p.prix, pa.quantite, p.urlPhoto, p.stock
                FROM panier pa
                JOIN produit p ON pa.idProduit = p.idProduit
                WHERE pa.idUtilisateur = $idUser
                ORDER BY pa.idProduit DESC";
        $res = mysqli_query($con, $sql);
        $items = [];
        $total = 0;
        $qty = 0;
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $items[] = $row;
                $total += $row['prix'] * $row['quantite'];
                $qty += $row['quantite'];
            }
        }
        return ['items' => $items, 'total' => $total, 'qty' => $qty];
    }
}

if (!function_exists('renderCartWidgetBody')) {
    function renderCartWidgetBody($con, $idUser) {
        $data = getCartItems($con, $idUser);
        $items = $data['items'];
        $html = '<div class="cart-widget-body">';
        if (empty($items)) {
            $html .= '<div class="cart-empty">'
                . '<i class="fas fa-inbox" style="font-size: 30px; margin-bottom: 10px; opacity: 0.5;"></i>'
                . '<p>Votre panier est vide</p></div>';
        } else {
            foreach ($items as $item) {
                $img = (strpos($item['urlPhoto'], 'http') === 0) ? $item['urlPhoto'] : '../' . $item['urlPhoto'];
                $html .= '<div class="cart-item">'
                    . '<img src="' . htmlspecialchars($img) . '" alt="' . htmlspecialchars($item['libelle']) . '" class="cart-item-image">'
                    . '<div class="cart-item-info">'
                    . '<div class="cart-item-name" title="' . htmlspecialchars($item['libelle']) . '">' . htmlspecialchars(substr($item['libelle'], 0, 25)) . '</div>'
                    . '<div class="cart-item-price">' . number_format($item['prix'], 0, '.', ' ') . ' Ar</div>'
                    . '<div class="cart-item-qty">'
                    . '<button class="qty-btn" onclick="updateQty(event, ' . (int) $item['idProduit'] . ', \'moins\')">−</button>'
                    . '<span>' . (int) $item['quantite'] . '</span>'
                    . ($item['quantite'] >= $item['stock'] ? '<button class="qty-btn" disabled title="Stock maximum atteint">+</button>' : '<button class="qty-btn" onclick="updateQty(event, ' . (int) $item['idProduit'] . ', \'plus\')">+</button>')
                    . '</div></div>'
                    . '<button class="cart-item-remove" onclick="removeFromCart(event, ' . (int) $item['idProduit'] . ')"><i class="fas fa-trash"></i></button>'
                    . '</div>';
            }
        }
        $html .= '</div>';
        return $html;
    }
}

if (!function_exists('renderCartWidgetFooter')) {
    function renderCartWidgetFooter($con, $idUser) {
        $data = getCartItems($con, $idUser);
        $total = $data['total'];
        return '<div class="cart-widget-footer">'
            . '<div class="cart-total"><span>Total:</span><span>' . number_format($total, 0, '.', ' ') . ' Ar</span></div>'
            . '<div class="cart-action-btns">'
            . '<a href="' . url('user/client/panier_vue.php') . '" class="cart-btn btn-view-cart">Voir le panier</a>'
            . '<a href="' . url('page/produit.php') . '" class="cart-btn btn-shopping"><i class="fas fa-shopping-bag"></i></a>'
            . '</div></div>';
    }
}