<?php
session_start();
include('../inc/connexion.php');

$con = connect();

if (!isset($_SESSION['id_utilisateur'])) {
    header('Location: ../page/login.php');
    exit();
}

$id = intval($_SESSION['id_utilisateur']);

if (!isset($_FILES['photo'])) {
    header('Location: ../page/profil.php?error=no_file');
    exit();
}

$file = $_FILES['photo'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    header('Location: ../page/profil.php?error=upload_error');
    exit();
}

$maxSize = 2 * 1024 * 1024; // 2MB
if ($file['size'] > $maxSize) {
    header('Location: ../page/profil.php?error=file_too_large');
    exit();
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

$allowed = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp'
];

if (!isset($allowed[$mime])) {
    header('Location: ../page/profil.php?error=invalid_type');
    exit();
}

$ext = $allowed[$mime];
$uploadsDir = __DIR__ . '/../uploads';
if (!is_dir($uploadsDir)) {
    mkdir($uploadsDir, 0755, true);
}

$filename = 'profile_' . $id . '_' . time() . '.' . $ext;
$target = $uploadsDir . '/' . $filename;

if (!move_uploaded_file($file['tmp_name'], $target)) {
    header('Location: ../page/profil.php?error=move_failed');
    exit();
}

$url = 'uploads/' . $filename;

$stmt = mysqli_prepare($con, "UPDATE utilisateur SET urlPhoto = ? WHERE idUtilisateur = ?");
mysqli_stmt_bind_param($stmt, 'si', $url, $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

header('Location: ../page/profil.php?success=photo_uploaded');
exit();

?>