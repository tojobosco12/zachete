<?php
session_start();
require_once '../../inc/fonction.php';
$con = connect();

// Sécurité : Vérifie si l'utilisateur est connecté ET s'il est admin
if (!estAdmin()) {
    die("Accès refusé. Vous devez être administrateur.");
}

// Compter le nombre total de produits, commandes et utilisateurs
$totalProduits = (int) mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) AS n FROM produit"))['n'];
$totalCommandes = (int) mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) AS n FROM commande"))['n'];
$totalClients = (int) mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) AS n FROM utilisateur WHERE idRole = 1"))['n'];

// Nombre de commandes par produit (graphique existant)
$commandesParProduit = mysqli_query($con, "
    SELECT p.libelle, COUNT(dc.idDetailCommande) AS nb_commandes
    FROM detailCommande dc
    INNER JOIN produit p ON p.idProduit = dc.idProduit
    GROUP BY p.idProduit
    ORDER BY nb_commandes DESC
");

$labels = [];
$donnees = [];
$couleurs = [];
$palette = [
    '#e74c3c', '#3498db', '#2ecc71', '#f39c12', '#9b59b6',
    '#1abc9c', '#e67e22', '#e84393', '#00cec9', '#6c5ce7'
];

if ($commandesParProduit) {
    foreach ($commandesParProduit as $i => $ligne) {
        $labels[] = $ligne['libelle'];
        $donnees[] = (int) $ligne['nb_commandes'];
        $couleurs[] = $palette[$i % count($palette)];
    }
}

// =========================================
        // PERFORMANCES DES VENDEURS + COMMANDES PAR PRODUIT
        // =========================================
        $periode = $_GET['periode'] ?? 'all';
        $search = $_GET['search'] ?? '';
        $periodesDispo = ['all' => 'Toutes les périodes', 'year' => 'Cette année', 'month' => 'Ce mois', 'week' => 'Cette semaine', 'today' => "Aujourd'hui"];

        $performances = getPerformancesVendeurs($con, $periode);
        $produitsVendus = getCommandesParProduit($con, $periode);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin | Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/admin.css'); ?>">
    <style>
        .stats-grid { display: flex; gap: 20px; flex-wrap: wrap; }
        .stat-box { flex: 1; min-width: 200px; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border-top: 4px solid #2c3e50; }
        .chart-container { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); margin-top: 30px; }
        .chart-container h2 { border-bottom: 2px solid #f0f2f5; padding-bottom: 10px; margin-top: 0; }
        
        /* Performances vendeurs */
        .performances-section { margin-top: 40px; }
        .performances-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px; }
        .period-filter select { padding: 8px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; }
        
        /* Recherche vendeur */
        .vendor-search { flex: 1; min-width: 250px; max-width: 400px; }
        .vendor-search input { width: 100%; padding: 8px 14px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; transition: border-color 0.2s; }
        .vendor-search input:focus { outline: none; border-color: #3498db; box-shadow: 0 0 0 3px rgba(52,152,219,0.15); }
        
        /* Cartes vendeurs verticales */
        .vendors-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px; margin-top: 20px; }
        .vendor-card { background: white; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); padding: 24px; border: 1px solid #f0f2f5; transition: transform 0.2s, box-shadow 0.2s; position: relative; }
        .vendor-card:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0,0,0,0.08); }
        .vendor-card.hidden { display: none !important; }
        .vendor-rank { position: absolute; top: 16px; right: 16px; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 14px; color: white; }
        .vendor-rank.rank-1 { background: linear-gradient(135deg, #f39c12, #f1c40f); }
        .vendor-rank.rank-2 { background: linear-gradient(135deg, #95a5a6, #bdc3c7); }
        .vendor-rank.rank-3 { background: linear-gradient(135deg, #cd7f32, #8b4513); }
        .vendor-rank.other { background: linear-gradient(135deg, #3498db, #2980b9); }
        
        .vendor-header { margin-bottom: 20px; }
        .vendor-name { font-size: 18px; font-weight: 700; color: #2c3e50; margin: 0 0 4px; }
        .vendor-store { font-size: 13px; color: #7f8c8d; margin: 0; }
        
        .vendor-stats { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
        .stat-item { background: #f8f9fa; border-radius: 8px; padding: 16px; }
        .stat-label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #95a5a6; font-weight: 600; margin-bottom: 6px; display: flex; align-items: center; gap: 6px; }
        .stat-label i { font-size: 13px; color: #3498db; }
        .stat-value { font-size: 20px; font-weight: 700; color: #2c3e50; line-height: 1.2; }
        .stat-value.ca { color: #27ae60; }
        .stat-value.orders { color: #3498db; }
        .stat-value.rating { color: #f39c12; }
        .stat-value.avg { color: #9b59b6; }
        
        .vendor-rating { margin-top: 20px; padding-top: 16px; border-top: 1px solid #f0f2f5; display: flex; align-items: center; gap: 10px; }
        .rating-stars { color: #f39c12; font-size: 16px; letter-spacing: 1px; }
        .rating-value { font-weight: 700; font-size: 15px; color: #2c3e50; }
        .rating-empty { color: #999; font-style: italic; font-size: 13px; }
        
        /* Toggle voir plus / voir moins */
        .toggle-container { text-align: center; margin-top: 24px; margin-bottom: 10px; }
        .btn-toggle { background: white; border: 1px solid #ddd; color: #3498db; padding: 10px 24px; border-radius: 8px; font-weight: 600; font-size: 14px; cursor: pointer; transition: all 0.2s; display: inline-flex; align-items: center; gap: 8px; }
        .btn-toggle:hover { background: #3498db; color: white; border-color: #3498db; }
        .btn-toggle:focus { outline: none; box-shadow: 0 0 0 3px rgba(52,152,219,0.2); }
        
        /* Cartes statistiques verticales (pour Produits vendus / CA) */
        .stats-cards-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 16px; margin-top: 20px; }
        .stat-card { background: white; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); padding: 20px; border: 1px solid #f0f2f5; transition: transform 0.2s, box-shadow 0.2s; position: relative; text-align: center; }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0,0,0,0.08); }
        .stat-rank { width: 40px; height: 40px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: 800; font-size: 15px; color: white; margin-bottom: 12px; }
        .stat-rank.rank-1 { background: linear-gradient(135deg, #f39c12, #f1c40f); }
        .stat-rank.rank-2 { background: linear-gradient(135deg, #95a5a6, #bdc3c7); }
        .stat-rank.rank-3 { background: linear-gradient(135deg, #cd7f32, #8b4513); }
        .stat-rank.other { background: linear-gradient(135deg, #3498db, #2980b9); }
        
        .stat-name { font-size: 16px; font-weight: 600; color: #2c3e50; margin: 8px 0 4px; }
        .stat-main { display: flex; flex-direction: column; align-items: center; gap: 4px; margin-top: 8px; }
        .stat-icon { font-size: 28px; }
        .stat-main-value { font-size: 28px; font-weight: 800; color: #2c3e50; line-height: 1.1; }
        .stat-main-value.ca { color: #27ae60; }
        .stat-main-value.orders { color: #3498db; }
        .stat-main-label { font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; color: #95a5a6; font-weight: 600; }
        
        .chart-container-dual { display: grid; grid-template-columns: repeat(auto-fit, minmax(450px, 1fr)); gap: 20px; margin-top: 30px; }
        @media (max-width: 900px) { .chart-container-dual { grid-template-columns: 1fr; } }
        
        /* Responsive pour les cartes */
        @media (max-width: 640px) {
            .vendors-grid { grid-template-columns: 1fr; }
            .vendor-stats { grid-template-columns: 1fr; }
            .performances-header { flex-direction: column; align-items: stretch; }
            .vendor-search { max-width: 100%; }
            .performances-header { flex-direction: column; align-items: stretch; }
            .stats-cards-grid { grid-template-columns: 1fr; }
        }
        
        /* Recherche */
        .vendor-search input { width: 100%; padding: 8px 14px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; transition: border-color 0.2s; }
        .vendor-search input:focus { outline: none; border-color: #3498db; box-shadow: 0 0 0 3px rgba(52,152,219,0.15); }
        
        /* Toggle */
        .toggle-container { text-align: center; margin-top: 24px; margin-bottom: 10px; }
        .btn-toggle { background: white; border: 1px solid #ddd; color: #3498db; padding: 10px 24px; border-radius: 8px; font-weight: 600; font-size: 14px; cursor: pointer; transition: all 0.2s; display: inline-flex; align-items: center; gap: 8px; }
        .btn-toggle:hover { background: #3498db; color: white; border-color: #3498db; }
        .btn-toggle:focus { outline: none; box-shadow: 0 0 0 3px rgba(52,152,219,0.2); }
    </style>
</head>
<body>

    <?php include('../../inc/admin_sidebar.php'); ?>

    <div class="content">
        <h1>Tableau de bord</h1>
        <p>Bienvenue dans l'espace de gestion de ta boutique.</p>

        <div class="stats-grid">
            <div class="stat-box">
                <h3>Produits en Catalogue</h3>
                <p style="font-size: 2rem; font-weight: bold;"><?php echo $totalProduits; ?></p>
            </div>
            <div class="stat-box">
                <h3>Commandes Globales</h3>
                <p style="font-size: 2rem; font-weight: bold;"><?php echo $totalCommandes; ?></p>
            </div>
            <div class="stat-box">
                <h3>Clients Inscrits</h3>
                <p style="font-size: 2rem; font-weight: bold;"><?php echo $totalClients; ?></p>
            </div>
        </div>

        <div class="chart-container">
            <h2>Commandes par Produit</h2>
            <?php if (empty($produitsVendus)): ?>
                <div style="text-align:center;padding:40px 20px;color:#999;">
                    <i class="fas fa-box-open" style="font-size:48px;margin-bottom:16px;"></i>
                    <p>Aucune commande validée pour cette période.</p>
                </div>
            <?php else: ?>
                <div class="stats-cards-grid" id="produitsCommandesGrid">
                    <?php foreach ($produitsVendus as $index => $p): ?>
                        <?php $rankClass = $index === 0 ? 'rank-1' : ($index === 1 ? 'rank-2' : ($index === 2 ? 'rank-3' : 'other')); ?>
                        <div class="stat-card">
                            <div class="stat-rank <?php echo $rankClass; ?>"><?php echo $index + 1; ?></div>
                            <h4 class="stat-name"><?php echo htmlspecialchars($p['libelle']); ?></h4>
                            <div class="stat-main">
                                <span class="stat-icon">🛒</span>
                                <span class="stat-main-value"><?php echo (int) $p['quantite_vendue']; ?></span>
                                <span class="stat-main-label">Quantités vendues</span>
                                <span class="stat-main-label" style="font-size:11px;color:#999;margin-top:4px;">
                                    <?php echo (int) $p['nb_commandes']; ?> commande<?php echo (int) $p['nb_commandes'] > 1 ? 's' : ''; ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- =========================================
             PERFORMANCES DES VENDEURS
             ========================================= -->
        <div class="performances-section">
            <div class="performances-header">
                <h2>Performances des vendeurs</h2>
                <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;width:100%;justify-content:space-between;">
                    <form method="GET" class="period-filter" style="display:flex;align-items:center;gap:8px;">
                        <label for="periode" style="font-size:13px;color:#666;">Période :</label>
                        <select name="periode" id="periode" onchange="this.form.submit()">
                            <?php foreach ($periodesDispo as $key => $label): ?>
                                <option value="<?php echo $key; ?>" <?php echo $periode === $key ? 'selected' : ''; ?>>
                                    <?php echo $label; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                    <div class="vendor-search" style="flex:1;max-width:400px;">
                        <input type="search" id="vendorSearch" name="search" placeholder="Rechercher vendeur (nom, boutique, email)..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>" autocomplete="off">
                        <input type="hidden" name="periode" value="<?php echo htmlspecialchars($periode); ?>">
                    </div>
                </div>
            </div>

            <?php if (empty($performances)): ?>
                <div class="chart-container" style="text-align:center;padding:60px 20px;">
                    <i class="fas fa-chart-bar" style="font-size:48px;color:#bbb;margin-bottom:16px;"></i>
                    <h2 style="border:none;color:#4a5568;">Aucune performance pour cette période</h2>
                    <p style="color:#7f8c8d;">Aucun vendeur n'a réalisé de vente validée sur cette période.</p>
                </div>
            <?php else: ?>
                <!-- Cartes verticales pour chaque vendeur -->
                <div class="vendors-grid" id="vendorsGrid">
                    <?php foreach ($performances as $index => $v): ?>
                        <?php 
                            $rankClass = $index === 0 ? 'rank-1' : ($index === 1 ? 'rank-2' : ($index === 2 ? 'rank-3' : 'other'));
                            $moyenneProduits = $v['nb_commandes'] > 0 ? round($v['produits_vendus'] / $v['nb_commandes'], 1) : 0;
                        ?>
                        <div class="vendor-card" data-index="<?php echo $index; ?>" data-search="<?php echo strtolower(htmlspecialchars($v['nom'] . ' ' . ($v['boutiqueNom'] ?? '') . ' ' . ($v['email'] ?? ''))); ?>">
                            <div class="vendor-rank <?php echo $rankClass; ?>"><?php echo $index + 1; ?></div>
                            
                            <div class="vendor-header">
                                <h3 class="vendor-name"><?php echo htmlspecialchars($v['boutiqueNom'] ?: $v['nom']); ?></h3>
                                <p class="vendor-store"><?php echo htmlspecialchars($v['nom']); ?></p>
                            </div>
                            
                            <div class="vendor-stats">
                                <div class="stat-item">
                                    <div class="stat-label"><i class="fas fa-shopping-bag"></i> 🛒 Produits vendus</div>
                                    <div class="stat-value"><?php echo (int) $v['produits_vendus']; ?></div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-label"><i class="fas fa-money-bill-wave"></i> 💰 Chiffre d'affaires</div>
                                    <div class="stat-value ca"><?php echo number_format($v['chiffre_affaires'], 0, ',', ' '); ?> Ar</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-label"><i class="fas fa-box"></i> 📦 Commandes</div>
                                    <div class="stat-value orders"><?php echo (int) $v['nb_commandes']; ?></div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-label"><i class="fas fa-chart-line"></i> 📊 Moy. produits/commande</div>
                                    <div class="stat-value avg"><?php echo number_format($moyenneProduits, 1, ',', ''); ?></div>
                                </div>
                            </div>
                            
                            <div class="vendor-rating">
                                <?php if ($v['note_moyenne'] > 0): ?>
                                    <div class="rating-stars"><?php echo str_repeat('★', (int) $v['note_moyenne']) . str_repeat('☆', 5 - (int) $v['note_moyenne']); ?></div>
                                    <div class="rating-value"><?php echo number_format($v['note_moyenne'], 1, ',', ''); ?> / 5</div>
                                <?php else: ?>
                                    <span class="rating-empty">⭐ Aucune note</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Toggle Voir plus / Voir moins -->
                <?php if (count($performances) > 6): ?>
                <div class="toggle-container">
                    <button type="button" id="toggleVendors" class="btn-toggle" data-expanded="false">
                        <i class="fas fa-chevron-down" id="toggleIcon"></i>
                        <span id="toggleText">Voir plus</span>
                        <span id="toggleCount" style="margin-left:8px;"></span>
                    </button>
                </div>
                <?php endif; ?>
            <?php endif; ?>

            <!-- =========================================
                 PRODUITS VENDUS PAR VENDEUR (cartes verticales)
                 ========================================= -->
            <?php if (!empty($performances)): ?>
            <div class="performances-subsection" style="margin-top:40px;">
                <h2>Produits vendus par vendeur</h2>
                <div class="stats-cards-grid" id="produitsVendusGrid">
                    <?php foreach ($performances as $index => $v): ?>
                        <?php $rankClass = $index === 0 ? 'rank-1' : ($index === 1 ? 'rank-2' : ($index === 2 ? 'rank-3' : 'other')); ?>
                        <div class="stat-card">
                            <div class="stat-rank <?php echo $rankClass; ?>"><?php echo $index + 1; ?></div>
                            <h4 class="stat-name"><?php echo htmlspecialchars($v['boutiqueNom'] ?: $v['nom']); ?></h4>
                            <div class="stat-main">
                                <span class="stat-icon">🛒</span>
                                <span class="stat-main-value"><?php echo (int) $v['produits_vendus']; ?></span>
                                <span class="stat-main-label">Produits vendus</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

<!-- =========================================
                 CHIFFRE D'AFFAIRES PAR VENDEUR (cartes verticales)
                 ========================================= -->
            <?php if (!empty($performances)): ?>
            <div class="performances-subsection" style="margin-top:30px;">
                <h2>Chiffre d'affaires par vendeur</h2>
                <div class="stats-cards-grid" id="caVendeursGrid">
                    <?php foreach ($performances as $index => $v): ?>
                        <?php $rankClass = $index === 0 ? 'rank-1' : ($index === 1 ? 'rank-2' : ($index === 2 ? 'rank-3' : 'other')); ?>
                        <div class="stat-card">
                            <div class="stat-rank <?php echo $rankClass; ?>"><?php echo $index + 1; ?></div>
                            <h4 class="stat-name"><?php echo htmlspecialchars($v['boutiqueNom'] ?: $v['nom']); ?></h4>
                            <div class="stat-main">
                                <span class="stat-icon">💰</span>
                                <span class="stat-main-value ca"><?php echo number_format($v['chiffre_affaires'], 0, ',', ' '); ?></span>
                                <span class="stat-main-label">CA Brut</span>
                            </div>
                            <div class="stat-main" style="margin-top:8px;padding-top:8px;border-top:1px solid #f0f2f5;">
                                <span class="stat-icon">💸</span>
                                <span class="stat-main-value" style="color:#e74c3c;"><?php echo number_format($v['commission_10'], 0, ',', ' '); ?></span>
                                <span class="stat-main-label">Commission ZA CHÈTE (10%)</span>
                            </div>
                            <div class="stat-main" style="margin-top:8px;padding-top:8px;border-top:1px solid #f0f2f5;">
                                <span class="stat-icon">💵</span>
                                <span class="stat-main-value" style="color:#27ae60;"><?php echo number_format($v['ca_net_vendeur'], 0, ',', ' '); ?></span>
                                <span class="stat-main-label">Net Vendeur (90%)</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Graphique existant : Commandes par produit
        const labels = <?php echo json_encode($labels); ?>;
        const data = <?php echo json_encode($donnees); ?>;
        const couleurs = <?php echo json_encode($couleurs); ?>;

        if (document.getElementById('chartCommandes')) {
            new Chart(document.getElementById('chartCommandes'), {
                type: 'bar',
                data: { labels: labels, datasets: [{ label: 'Nombre de commandes', data: data, backgroundColor: couleurs, borderColor: couleurs, borderWidth: 1 }] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
            });
        }

        // =========================================
        // PERFORMANCES VENDEURS : Recherche + Toggle
        // =========================================
        (function() {
            // ----- 1. RECHERCHE LIVE -----
            const searchInput = document.getElementById('vendorSearch');
            const vendorCards = document.querySelectorAll('.vendor-card');
            const vendorsGrid = document.getElementById('vendorsGrid');
            
            if (searchInput && vendorCards.length > 0) {
                let searchTimeout;
                searchInput.addEventListener('input', function() {
                    clearTimeout(searchTimeout);
                    searchTimeout = setTimeout(() => {
                        const query = this.value.toLowerCase().trim();
                        vendorCards.forEach(card => {
                            const searchData = card.getAttribute('data-search') || '';
                            const matches = query === '' || searchData.includes(query);
                            card.classList.toggle('hidden', !matches);
                        });
                    }, 150);
                }
            }

            // ----- 2. TOGGLE VOIR PLUS / VOIR MOINS -----
            const toggleBtn = document.getElementById('toggleVendors');
            const toggleIcon = document.getElementById('toggleIcon');
            const toggleText = document.getElementById('toggleText');
            const toggleCount = document.getElementById('toggleCount');
            
            if (toggleBtn) {
                const cards = Array.from(document.querySelectorAll('.vendor-card'));
                const DEFAULT_VISIBLE = 6;
                
                // Fonction pour mettre à jour l'affichage
                function updateToggleState() {
                    const isExpanded = toggleBtn.getAttribute('data-expanded') === 'true';
                    cards.forEach((card, index) => {
                        if (index >= DEFAULT_VISIBLE) {
                            card.classList.toggle('hidden', !isExpanded);
                        }
                    });
                    
                    if (isExpanded) {
                        toggleIcon.classList.remove('fa-chevron-down');
                        toggleIcon.classList.add('fa-chevron-up');
                        toggleText.textContent = 'Voir moins';
                        const hiddenCount = cards.length - DEFAULT_VISIBLE;
                        toggleCount.textContent = `(${hiddenCount} de plus)`;
                    } else {
                        toggleIcon.classList.remove('fa-chevron-up');
                        toggleIcon.classList.add('fa-chevron-down');
                        toggleText.textContent = 'Voir plus';
                        const hiddenCount = cards.length - DEFAULT_VISIBLE;
                        toggleCount.textContent = `(${hiddenCount} de plus)`;
                    }
                }

                // Initialiser depuis sessionStorage
                const savedState = sessionStorage.getItem('vendorsExpanded');
                if (savedState !== null) {
                    toggleBtn.setAttribute('data-expanded', savedState);
                }
                updateToggleState();

                toggleBtn.addEventListener('click', function() {
                    const isExpanded = this.getAttribute('data-expanded') === 'true';
                    const newState = !isExpanded;
                    this.setAttribute('data-expanded', newState);
                    sessionStorage.setItem('vendorsExpanded', newState);
                    updateToggleState();
                });
            }
        })();
    </script>
</body>
</html>