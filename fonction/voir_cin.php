<?php
// =========================================
// FONCTIONNEMENT : VOIR UN DOCUMENT CIN (ADMIN UNIQUEMENT)
// =========================================
// Sert une photo de CIN (recto/verso) de façon sécurisée :
//   - Seul un administrateur connecté peut appeler ce script.
//   - Le chemin du fichier est lu dans la base de données (jamais depuis
//     l'URL), pour un utilisateur identifié par ?id=...&face=recto|verso.
//   - basename() élimine tout chemin fourni par l'utilisateur (anti path
//     traversal) et on vérifie que le fichier est bien dans /cin.
//   - Le type MIME réel est déterminé via finfo (jamais l'extension).
// =========================================
session_start();
require_once __DIR__ . '/../inc/fonction.php';
$con = connect();

if (!estAdmin()) {
    http_response_code(403);
    die('Accès refusé.');
}

$idUtilisateur = (int) ($_GET['id'] ?? 0);
$face = $_GET['face'] ?? '';
if ($idUtilisateur <= 0 || !in_array($face, ['recto', 'verso'], true)) {
    http_response_code(400);
    die('Demande invalide.');
}

$res = mysqli_query($con, "SELECT cinRecto, cinVerso FROM utilisateur WHERE idUtilisateur = $idUtilisateur");
$user = $res ? mysqli_fetch_assoc($res) : null;
if (!$user) {
    http_response_code(404);
    die('Utilisateur introuvable.');
}

$chemin = $face === 'recto' ? $user['cinRecto'] : $user['cinVerso'];
if (empty($chemin)) {
    http_response_code(404);
    die('Document absent.');
}

// Le chemin stocké est relatif au dossier cin/ (ex : "cin/cin_12_1700000000_123.jpg")
$racine = dirname(__DIR__); // racine du projet
$dossierCin = $racine . '/cin';
$fichier = $dossierCin . '/' . basename($chemin);

if (!is_file($fichier)) {
    http_response_code(404);
    die('Fichier introuvable.');
}

// Type MIME réel (la confiance n'est jamais accordée à l'extension)
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $fichier);
finfo_close($finfo);

$allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
if (!in_array($mime, $allowedMimes, true)) {
    http_response_code(415);
    die('Type de fichier non autorisé.');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($fichier));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($fichier);
exit;