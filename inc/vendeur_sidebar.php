<?php
// =========================================
// COMPOSANT RÉUTILISABLE : SIDEBAR VENDEUR
// =========================================
// Usage :
//   include('../../inc/vendeur_sidebar.php');
// La page active est détectée via basename($_SERVER['PHP_SELF']).
// À n'afficher QUE sur des pages protégées (rôle vendeur ACTIF).
// =========================================
$pageCourante = basename($_SERVER['PHP_SELF']);

$liensVendeur = [
    'dashboard.php'   => ['Tableau de bord',   'fa-gauge-high'],
    'produits.php'    => ['Mes produits',      'fa-box'],
    'commandes.php'   => ['Mes commandes',     'fa-bag-shopping'],
    'stocks.php'      => ['Stocks',            'fa-warehouse'],
    'avis.php'        => ['Avis & Notes',      'fa-star'],
    'statistiques.php'=> ['Statistiques',      'fa-chart-line'],
    'boutique.php'    => ['Ma boutique',       'fa-store'],
    'profil.php'      => ['Mon profil',        'fa-user'],
];
?>
<div class="sidebar">
    <div class="vsb-brand"><i class="fas fa-store"></i> ZA CHÈTE</div>
    <?php foreach ($liensVendeur as $fichier => $data): ?>
        <a href="<?php echo $fichier; ?>" <?php echo $pageCourante === $fichier ? 'class="active"' : ''; ?>>
            <i class="fas <?php echo $data[1]; ?>"></i> <?php echo $data[0]; ?>
        </a>
    <?php endforeach; ?>
    <a href="<?php echo url('acceuil/'); ?>" class="vsb-logout"><i class="fas fa-home"></i> Retour à l'accueil</a>
    <a href="<?php echo url('page/logout.php'); ?>" class="vsb-logout"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
</div>