<?php
// =========================================
// COMPOSANT RÉUTILISABLE : SIDEBAR ADMIN
// =========================================
// Usage :
//   include('../../inc/admin_sidebar.php');
// La page active est détectée automatiquement via basename($_SERVER['PHP_SELF']).
// =========================================

$pageCourante = basename($_SERVER['PHP_SELF']);

$liensAdmin = [
    'gestion_utilisateurs.php' => 'Utilisateurs',
    'gestion_vendeurs.php'     => 'Gérer les Vendeurs',
    'dashboard.php'            => 'Tableau de bord',
    'gestion_produits.php'     => 'Gérer les Produits',
    'commandes.php'            => 'Commandes',
    'messages.php'             => 'Messages Réclamations',
    'gestion_categories.php'   => 'Catégories',
];
?>
<div class="sidebar">
    <h2>Admin</h2>
    <?php foreach ($liensAdmin as $fichier => $libelle): ?>
        <a href="<?php echo $fichier; ?>" <?php echo $pageCourante === $fichier ? 'class="active"' : ''; ?>><?php echo $libelle; ?></a>
    <?php endforeach; ?>
    <a href="<?php echo url('page/logout.php'); ?>">Déconnexion</a>
</div>