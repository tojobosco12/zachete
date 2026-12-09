<?php
session_start();
require_once '../../inc/fonction.php';
$con = connect();

// Sécurité : vendeur connecté ET validé
if (!estVendeurConnecte()) {
    die("Accès refusé.");
}
if (getStatutVendeur($con, (int) $_SESSION['id_utilisateur']) !== 'ACTIF') {
    die("Compte vendeur non actif.");
}

$idVendeur = (int) $_SESSION['id_utilisateur'];

// ---- Traitement POST : réponse à un avis ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['repondre_avis'])) {
    $idAvis = (int) ($_POST['id_avis'] ?? 0);
    $reponse = trim($_POST['reponse'] ?? '');
    if ($idAvis > 0 && $reponse !== '') {
        repondreAvis($con, $idAvis, $reponse, $idVendeur);
        flash('Réponse enregistrée.', 'success');
    } else {
        flash('Réponse invalide.', 'error');
    }
    header('Location: avis.php');
    exit;
}

// ---- Chargement des données ----
$page = max(1, (int) ($_GET['page'] ?? 1));
$stats = getStatsAvisVendeur($con, $idVendeur);
$avisData = getAvisVendeur($con, $idVendeur, $page, 20);
$avis = $avisData['data'];
$totalPages = $avisData['pages'];
$currentPage = $avisData['page'];
$totalAvis = $avisData['total'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avis & Notes | Espace vendeur</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/vendeur.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('css/toast.css'); ?>">
</head>
<body>

    <?php include('../../inc/vendeur_sidebar.php'); ?>

    <div class="content">
        <h1><i class="fas fa-star"></i> Avis & Notes</h1>

        <?php if ($totalAvis === 0): ?>
            <div class="table-container" style="text-align:center;padding:60px 20px;">
                <i class="fas fa-comment-slash" style="font-size:48px;color:#bbb;margin-bottom:16px;"></i>
                <h2 style="border:none;color:#4a5568;">Aucun avis pour le moment</h2>
                <p style="color:#7f8c8d;">Les avis de vos clients apparaîtront ici automatiquement.</p>
            </div>
        <?php else: ?>

            <!-- Résumé global -->
            <div class="stats-grid">
                <div class="stat-box">
                    <i class="fas fa-star stat-icon"></i>
                    <div class="stat-label">Note moyenne</div>
                    <div class="stat-value"><?php echo $stats['moyenne_globale']; ?> / 5</div>
                    <div class="stat-sub"><?php echo $stats['total_avis']; ?> avis au total</div>
                </div>
                <div class="stat-box">
                    <i class="fas fa-trophy stat-icon"></i>
                    <div class="stat-label">Mieux noté</div>
                    <div class="stat-value">
                        <?php if (!empty($stats['meilleurs_produits'])): ?>
                            <?php echo round($stats['meilleurs_produits'][0]['moyenne'], 1); ?> / 5
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </div>
                    <div class="stat-sub">
                        <?php if (!empty($stats['meilleurs_produits'])): ?>
                            <?php echo htmlspecialchars($stats['meilleurs_produits'][0]['libelle']); ?>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </div>
                </div>
                <div class="stat-box">
                    <i class="fas fa-exclamation-triangle stat-icon"></i>
                    <div class="stat-label">Moins bien noté</div>
                    <div class="stat-value">
                        <?php if (!empty($stats['moins_bien_notes'])): ?>
                            <?php echo round($stats['moins_bien_notes'][0]['moyenne'], 1); ?> / 5
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </div>
                    <div class="stat-sub">
                        <?php if (!empty($stats['moins_bien_notes'])): ?>
                            <?php echo htmlspecialchars($stats['moins_bien_notes'][0]['libelle']); ?>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </div>
                </div>
                <div class="stat-box">
                    <i class="fas fa-comments stat-icon"></i>
                    <div class="stat-label">Total avis</div>
                    <div class="stat-value"><?php echo $stats['total_avis']; ?></div>
                    <div class="stat-sub">sur tous vos produits</div>
                </div>
            </div>

            <!-- Répartition des notes -->
            <div class="table-container">
                <h2>Répartition des notes</h2>
                <div class="rating-distribution">
                    <?php
                    $maxCount = max($stats['repartition']);
                    for ($i = 5; $i >= 1; $i--):
                        $count = $stats['repartition'][$i];
                        $pct = $stats['total_avis'] > 0 ? round(($count / $stats['total_avis']) * 100) : 0;
                    ?>
                        <div class="rating-bar-row">
                            <div class="rating-bar-label"><?php echo $i; ?> <span class="stars"><?php echo str_repeat('★', $i) . str_repeat('☆', 5-$i); ?></span></div>
                            <div class="rating-bar-container">
                                <div class="rating-bar-fill" style="width: <?php echo $pct; ?>%;"></div>
                            </div>
                            <div class="rating-bar-count"><?php echo $count; ?> (<?php echo $pct; ?>%)</div>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Tableau des avis -->
            <div class="table-container">
                <h2>Derniers avis reçus</h2>
                <div class="table-responsive">
                    <table class="avis-table">
                        <thead>
                            <tr>
                                <th>Client</th>
                                <th>Produit</th>
                                <th>Note</th>
                                <th>Commentaire</th>
                                <th>Date</th>
                                <th>Réponse vendeur</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($avis as $a): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($a['client_nom']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($a['produit_libelle']); ?></td>
                                    <td class="text-center">
                                        <span class="stars"><?php echo str_repeat('★', (int)$a['note']) . str_repeat('☆', 5-(int)$a['note']); ?></span>
                                        <span class="note-value"> <?php echo (int)$a['note']; ?>/5</span>
                                    </td>
                                    <td class="commentaire-cell"><?php echo htmlspecialchars($a['commentaire']); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($a['dateAvis'])); ?></td>
                                    <td>
                                        <?php if (!empty($a['reponse_vendeur'])): ?>
                                            <div class="response-existing">
                                                <div class="response-header"><i class="fas fa-reply"></i> Votre réponse</div>
                                                <div class="response-text"><?php echo htmlspecialchars($a['reponse_vendeur']); ?></div>
                                                <div class="response-date">Le <?php echo date('d/m/Y H:i', strtotime($a['dateReponse'])); ?></div>
                                                <form method="POST" style="margin-top:8px;">
                                                    <input type="hidden" name="id_avis" value="<?php echo $a['idAvis']; ?>">
                                                    <textarea name="reponse" rows="2" placeholder="Modifier votre réponse..." required><?php echo htmlspecialchars($a['reponse_vendeur']); ?></textarea>
                                                    <div style="margin-top:6px;">
                                                        <button type="submit" name="repondre_avis" class="btn-update">Modifier</button>
                                                    </div>
                                                </form>
                                            </div>
                                        <?php else: ?>
                                            <form method="POST" class="response-form">
                                                <input type="hidden" name="id_avis" value="<?php echo $a['idAvis']; ?>">
                                                <textarea name="reponse" rows="2" placeholder="Écrire une réponse..." required></textarea>
                                                <div style="margin-top:6px;">
                                                    <button type="submit" name="repondre_avis" class="btn-update"><i class="fas fa-reply"></i> Répondre</button>
                                                </div>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <nav class="pagination" style="margin-top:20px;display:flex;justify-content:center;gap:6px;flex-wrap:wrap;">
                        <?php if ($currentPage > 1): ?>
                            <a href="avis.php?page=<?php echo $currentPage - 1; ?>" class="btn-outline">&laquo; Précédent</a>
                        <?php endif; ?>
                        <?php
                        $start = max(1, $currentPage - 2);
                        $end = min($totalPages, $currentPage + 2);
                        for ($p = $start; $p <= $end; $p++): ?>
                            <a href="avis.php?page=<?php echo $p; ?>" class="<?php echo $p === $currentPage ? 'btn-update' : 'btn-outline'; ?>" style="padding:8px 14px;"><?php echo $p; ?></a>
                        <?php endfor; ?>
                        <?php if ($currentPage < $totalPages): ?>
                            <a href="avis.php?page=<?php echo $currentPage + 1; ?>" class="btn-outline">Suivant &raquo;</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>

        <?php endif; ?>
    </div>

    <?php afficherFlash('success'); ?>
    <?php afficherFlash('error'); ?>
    <script src="<?php echo url('inc/toast.js'); ?>"></script>
</body>
</html>