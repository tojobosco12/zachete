<?php
session_start();
require_once '../../inc/connexion.php';

// Récupération des produits disponibles en stock
$requete = $bdd->query("SELECT * FROM produit WHERE stock > 0");
$produits = $requete->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Zachète | Boutique</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 20px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; max-width: 1200px; margin: auto; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); text-align: center; }
        .card img { max-width: 100%; height: 150px; object-fit: contain; }
        .prix { color: #e74c3c; font-weight: bold; font-size: 1.2rem; }
        .btn { display: inline-block; background: #e74c3c; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin-top: 10px; }
        .btn:hover { background: #c0392b; }
    </style>
</head>
<body>

    <h1 style="text-align:center;">Notre Catalogue de Flûtes</h1>

    <div class="grid">
        <?php foreach($produits as $p): ?>
            <div class="card">
                <img src="../sary projet/<?php echo !empty($p['urlPhoto']) ? htmlspecialchars($p['urlPhoto']) : 'default.png'; ?>" alt="<?php echo htmlspecialchars($p['libelle']); ?>">
                <h3><?php echo htmlspecialchars($p['libelle']); ?></h3>
                <p><?php echo htmlspecialchars($p['description']); ?></p>
                <p class="prix"><?php echo number_format($p['prix'], 2, ',', ' '); ?> €</p>
                <a href="ajouter_panier.php?id=<?php echo $p['idProduit']; ?>" class="btn">Ajouter au panier</a>
            </div>
        <?php endforeach; ?>
    </div>

</body>
</html>