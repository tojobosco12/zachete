<?php
// =========================================
// COMPOSANT RÉUTILISABLE : BARRE DE RECHERCHE ADMIN
// =========================================
// Usage :
//   include('../../inc/admin_search_bar.php'); // avec $recherche et $placeholder définis
// Paramètres attendus (scope de la page) :
//   $recherche   : valeur actuelle de la recherche (string)
//   $placeholder : texte du champ (string)
// =========================================
$pageActive = basename($_SERVER['PHP_SELF']);
?>
<form action="" method="GET" style="display: flex; gap: 8px; align-items: center;">
    <input type="text" name="recherche" placeholder="<?php echo htmlspecialchars($placeholder ?? 'Rechercher...'); ?>"
           value="<?php echo htmlspecialchars($recherche ?? ''); ?>"
           style="flex: 1; padding: 8px 12px; border: 1px solid #ccc; border-radius: 4px;">
    <button type="submit" style="background: #2c3e50; color: white; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer; font-weight: bold;">Rechercher</button>
    <?php if (($recherche ?? '') !== ''): ?>
        <a href="<?php echo $pageActive; ?>" style="color: #555; text-decoration: none; padding: 8px 12px; border: 1px solid #ccc; border-radius: 4px;"><i class="fas fa-times"></i> Réinitialiser</a>
    <?php endif; ?>
</form>