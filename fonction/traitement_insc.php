<?php 
require_once __DIR__ . '/../inc/connexion.php';
$con = connect();

$nom    = $_POST["nom"] ?? '';
$email  = strtolower(trim($_POST["email"] ?? ''));
$pass   = $_POST["Mot_de_passe"] ?? '';
$photo  = $_POST["photo"] ?? '';
$genre  = $_POST["Genre"] ?? null;

if ($genre) {
    $checkEmail = $con->prepare("SELECT idUtilisateur FROM utilisateur WHERE email = ? LIMIT 1");
    $checkEmail->bind_param("s", $email);
    $checkEmail->execute();
    $checkEmail->store_result();

    if ($checkEmail->num_rows > 0) {
        $checkEmail->close();
        echo "Cette adresse email est déjà utilisée. <a href='../page/inscription.php'>Retour à l'inscription</a>";
        exit();
    }
    $checkEmail->close();

    $stmt = $con->prepare("INSERT INTO utilisateur (nom, email, motDePasse, urlPhoto, Genre, idRole) VALUES (?, ?, ?, ?, ?, ?)") 
            or die("Erreur de préparation SQL : " . $con->error);
    
    $idRoleClient = 1;
    $stmt->bind_param("sssssi", $nom, $email, $pass, $photo, $genre, $idRoleClient);
    
    try {
        if ($stmt->execute()) {
            header("Location: ../page/login.php");
            exit();
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) {
            echo "Cette adresse email est déjà utilisée. <a href='../page/inscription.php'>Retour à l'inscription</a>";
            exit();
        }
        throw $e;
    }

    echo "Erreur lors de l'inscription. <a href='../page/inscription.php'>Retour à l'inscription</a>";
    
    $stmt->close();
} else {
    echo "Veuillez sélectionner un genre (Homme ou Femme).";
}
?>