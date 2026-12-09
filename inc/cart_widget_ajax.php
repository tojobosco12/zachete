<?php
// =========================================
// ENDPOINT AJAX : RENVOIE LE CONTENU À JOUR DU WIDGET PANIER
// Utilisé par refreshCartWidget() (inc/cart_widget.php)
// =========================================
session_start();
require_once __DIR__ . '/fonction.php';
require_once __DIR__ . '/cart_widget_helpers.php';

header('Content-Type: application/json');

if (!isset($_SESSION['id_utilisateur'])) {
    echo json_encode(['success' => false]);
    exit;
}

$con = connect();
$idUser = $_SESSION['id_utilisateur'];

echo json_encode([
    'success' => true,
    'count'   => getCartCount($con, $idUser),
    'body'    => renderCartWidgetBody($con, $idUser),
    'footer'  => renderCartWidgetFooter($con, $idUser),
]);