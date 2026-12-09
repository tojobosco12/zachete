<?php
session_start();

// Connexion à la base de données pour compter les articles du panier
include("../inc/connexion.php");
include("../inc/product_card.php");
require_once "../inc/fonction.php";
$con = connect();

// select products
$sqlProducts = "SELECT * FROM produit WHERE actif = 1 ORDER BY dateCreation DESC LIMIT 12";
$resultProducts = mysqli_query($con, $sqlProducts);
$products = [];

while ($row = mysqli_fetch_assoc($resultProducts)) {
    $products[] = $row;
}

$cart_count = getCartCountForCurrentUser($con);

$projectPath = '/' . basename(dirname(dirname(__FILE__)));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ZACHETE | Accueil</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/shop.css'); ?>?v=9">
    <link rel="stylesheet" href="<?php echo url('css/toast.css'); ?>?v=7">
    <link rel="icon" type="image/png" size="32*32" href="favicon.png">

    <style>
        body {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
padding-top: 80px; /* Espace pour la navbar fixed */
        }

        /* --- BARRE DE NAVIGATION --- */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 5%;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1000;
            background: white;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 27px;
            font-weight: bold;
        }

        .logo img {
            height: 50px;
            width: auto;
        }

        .logo span { color: red; }

        .nav-links { display: flex; list-style: none; }
        .nav-links li { margin: 0 15px; }
        .nav-links a { text-decoration: none; color: #333; font-weight: 500; transition: color 0.3s;}
        .nav-links a:hover { color: red; }

.nav-icons {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .nav-icons a { color: grey; font-size: 18px; position: relative; transition: color 0.3s;}
        .nav-icons a:hover { color: red; }


        .search-box input {
            padding: 7px 10px;
            border-radius: 15px;
            border: 1px solid #ccc;
            outline: none;
        }

        .Deconnexion {
            background-color: white;
            color: #333;
            border: 1px solid #333;
            padding: 5px 15px;
            border-radius: 15px;
            cursor: pointer;
            font-weight: bold;
            transition: 0.3s;
        }
        .Deconnexion:hover {
            background-color: #333;
            color: white;
        }

        /* --- HERO --- */
        .hero {
            height: 60vh;
            text-align: center;
            color: white;
            animation: screen 10s infinite;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background-color: #333;
        }

        @keyframes screen {
            0%,25%{background:url('dress.png') center/cover;}
            26%,50%{background:url('watch.png') center/cover;}
            51%,75%{background:url('shoes.png') center/cover;}
            76%,100%{background:url('supermarket.png') center/cover;}
        }
  
        
        .hero-content h1 { font-size: 55px; margin-bottom: 10px; text-shadow: 2px 2px 4px rgba(0,0,0,0.5); }
        .hero-content p { text-shadow: 1px 1px 2px rgba(0,0,0,0.5); font-size: 18px; }

        .btn-shop {
            display: inline-block;
            padding: 12px 30px;
            background: red;
            color: white;
            text-decoration: none;
            border-radius: 25px;
            margin-top: 20px;
            font-weight: bold;
            transition: 0.3s;
        }
.btn-shop:hover { background: #cc0000; }

        @media(max-width: 480px) {
            .navbar {
                 display: flex;
                 justify-content: space-between; 
                 padding-top: max(10px, env(safe-area-inset-top)); 
             }

            .nav-icons {
                display: flex;
                flex-direction: row;
                align-items: center;
                gap: 120px;
            }

            .logo img {
                max-height: 35px;
                width: auto;
            }

            .search-bar {
                display: flex;
                flex-direction: row;
                width: 100%;
                margin-top: 10px;
            }

            .search-bar input,input[type="text"] {
                width: 310px;
                max-width: 100%;
                padding: 6px 12px;
                font-size: 13px;
            }
            .hero {
                height: 200px;
            }
            .hero-content h1 { font-size: 20px; }
            .hero-content p { font-size: 10px; }

            .product-grid {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
                padding: 10px;
            }
        }
    </style>
</head>

<body>

    <nav class="navbar">
        <div class="logo">
            <img src="<?php echo url('acceuil/ispm.png'); ?>" alt="Logo SPM">
            ZA<span>CHÈTE</span>
        </div>

        <ul class="nav-links" id="navLinks">
            <li><a href="<?php echo url('page/produit.php'); ?>">Produits</a></li>
            <li><a href="<?php echo url('page/catégories.php'); ?>">Catégories</a></li>
            <?php if (isset($_SESSION['id_utilisateur'])): ?>
                <li><a href="<?php echo url('user/client/mes_commandes.php'); ?>">Mes commandes</a></li>
            <?php endif; ?>
            <?php if (estVendeurConnecte()): ?>
                <li><a href="<?php echo url('user/vendeur/dashboard.php'); ?>">Espace vendeur</a></li>
            <?php endif; ?>
<li><a href="<?php echo url('page/contact.php'); ?>">Contact</a></li>
        </ul>

        <div class="nav-icons">
            <form action="<?php echo url('page/recherche.php'); ?>" method="GET" class="search-box" id="searchForm">
                <input type="text" name="q" placeholder="Rechercher un produit..." required>
                <button type="submit" style="display:none;"></button>
                <a href="javascript:void(0);" onclick="document.getElementById('searchForm').submit();">
                    <i class="fas fa-search"></i>
                </a>
            </form>

            <a href="<?php echo url('user/client/panier_vue.php'); ?>" class="nav-cart" title="Mon Panier">
                <i class="fas fa-shopping-cart"></i>
                <span class="cart-badge" id="cartBadge"><?php echo $cart_count; ?></span>
            </a>

            <?php if(isset($_SESSION["id_utilisateur"])): ?>
                <a href="<?php echo url('page/profil.php'); ?>"><i class="fas fa-user" title="Mon Profil"></i></a>
            <?php endif; ?>

            <button type="button" class="nav-toggle" onclick="toggleMenu()" aria-label="Menu">
                <i class="fas fa-bars"></i>
            </button>

            <?php if(isset($_SESSION["id_utilisateur"])): ?>
                <a href="<?php echo url('page/logout.php'); ?>">
                    <button class="Deconnexion">Déconnexion</button>
                </a>
            <?php else: ?>
                <a href="<?php echo url('page/login.php'); ?>">
                    <button class="Deconnexion">Connexion</button>
                </a>
            <?php endif; ?>
        </div>
    </nav>

    <header class="hero">
        <div class="hero-content">
            <h1>Tout ce dont vous avez besoin, au même endroit</h1>
            <p>Découvrez nos produits, nos nouveautés et nos meilleures offres.</p>
            <a href="#produits" class="btn-shop">Acheter Maintenant</a>
        </div>
    </header>

    <section class="products" id="produits">
        <h2 class="section-title">Nos Produits Vedettes</h2>

        <div class="product-grid">

            <?php foreach ($products as $product): ?>
                <?php renderProductCard($product, $con, $projectPath, 4, true); ?>
            <?php endforeach; ?>

        </div>

        
    </section>


    <footer class="site-footer">
        <div class="footer-container">
            <div class="footer-col footer-brand">
                <h3 class="footer-logo">ZA<span>CHÈTE</span></h3>
                <p class="footer-tagline">Votre marketplace pour acheter facilement en ligne.</p>
            </div>

            <div class="footer-col">
                <h4 class="footer-title">Liens utiles</h4>
                <ul class="footer-links">
                    <li><a href="<?php echo url('acceuil/'); ?>">Accueil</a></li>
                    <li><a href="<?php echo url('page/produit.php'); ?>">Produits</a></li>
                    <li><a href="<?php echo url('page/catégories.php'); ?>">Catégories</a></li>
                    <li><a href="<?php echo url('page/promotion.php'); ?>">Promotions</a></li>
                    <li><a href="<?php echo url('page/contact.php'); ?>">Contact</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4 class="footer-title">Suivez-nous</h4>
                <!-- TODO : renseigner les vraies URL des réseaux sociaux -->
                <div class="footer-social">
                    <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="#" aria-label="TikTok"><i class="fab fa-tiktok"></i></a>
                    <a href="https://wa.me/261345371276" aria-label="WhatsApp" target="_blank" rel="noopener"><i class="fab fa-whatsapp"></i></a>
                </div>
            </div>

            <div class="footer-col">
                <h4 class="footer-title">Adresse & contact</h4>
                <ul class="footer-links footer-contact">
                    <li>
                        <i class="fas fa-map-marker-alt"></i>
                        <span>Siège : ANTANANARIVO, ambohipo<br>Antananarivo 101</span>
                    </li>
                    <li>
                        <i class="fas fa-envelope"></i>
                        <a href="mailto:Zachete17@gmail.com">Zachete17@gmail.com</a>
                    </li>
                    <li>
                        <i class="fas fa-phone-alt"></i>
                        <span>+261 38 15 065 55<br>+261 34 53 712 76</span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; 2026 ZA CHÈTE — Tous droits réservés.</p>
        </div>
    </footer>

    <script>window.CART_LOGGED_IN = <?php echo isset($_SESSION["id_utilisateur"]) ? 'true' : 'false'; ?>;</script>
    <script>
        function toggleMenu() {
            var menu = document.getElementById('navLinks');
            if (!menu) return;
            var open = menu.classList.toggle('show');
            document.querySelector('.nav-toggle i').className = open ? 'fas fa-times' : 'fas fa-bars';
        }
        // Fermer le menu quand on clique sur un lien
        document.addEventListener('DOMContentLoaded', function () {
            var menu = document.getElementById('navLinks');
            if (!menu) return;
            menu.addEventListener('click', function () {
                if (menu.classList.contains('show')) {
                    menu.classList.remove('show');
                    var icon = document.querySelector('.nav-toggle i');
                    if (icon) icon.className = 'fas fa-bars';
                }
            });
        });
    </script>
    <script src="<?php echo url('inc/toast.js'); ?>"></script>
    <script src="<?php echo url('inc/cart_ajax.js'); ?>"></script>

    <?php if (isset($_SESSION['flash'])): ?>
        <script>showToast(<?php echo json_encode($_SESSION['flash']); ?>, 'success');</script>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <?php include('../inc/cart_widget.php'); ?>
</body>
</html>