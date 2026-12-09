<?php
session_start();
require_once __DIR__ . '/../inc/fonction.php';
$con = connect();

$list_utilisateur = mysqli_query($con, "select * from utilisateur");

$email = $_POST["email"];
$mot_de_passe = $_POST["Mot_de_passe"];

while ($utilisateur = mysqli_fetch_assoc($list_utilisateur)) {
    if ($utilisateur['email'] == $email && $utilisateur['motDePasse'] == $mot_de_passe) {

        // 1. Enregistrement des données essentielles du client
        $_SESSION["id_utilisateur"] = $utilisateur['idUtilisateur'];
        $_SESSION["nom_utilisateur"] = $utilisateur['nom'];

        // 2. MODIFICATION : On enregistre le rôle en session (1 = client, 2 = admin)
        $_SESSION["id_role"] = $utilisateur['idRole'];

        // 3. MODIFICATION : Redirection intelligente selon le rôle
        if ($_SESSION["id_role"] == 2) {
            // Si c'est l'administrateur, on l'envoie sur son espace
            header('Location:../user/admin/dashboard.php');
        } elseif ($_SESSION["id_role"] == obtenirIdRoleVendeur()) {
            // Si c'est un vendeur, on l'envoie sur son espace vendeur
            header('Location:../user/vendeur/dashboard.php');
        } else {
            // Si c'est un client simple, il va sur l'accueil boutique
            header('Location:../acceuil/');
        }
        exit();
    }
}

// Si aucun utilisateur ne correspond, retour au login
header('Location: ../page/login.php');
exit();
?>