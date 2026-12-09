<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion | E-Commerce</title>
    <link rel="icon" type="image/png" size="32*32" href="favicon.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        /* Style général */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-image: url("fond.png");
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        /* Conteneur du formulaire modernisé */
        /* --- MODIFICATION POUR LE TITRE H1 AVEC LOGO --- */
h1 {
    color: #0e0d0d;
    font-size: 50px;
    font-family: 'Segoe UI';
    text-align: center;
    margin-bottom: 30px;
    text-transform: uppercase;
    letter-spacing: 2px;
    
    /* Préparation pour le logo */
    position: relative;
    z-index: 1;
    padding: 40px 0; /* Espace pour que le chapeau et ISPM soient visibles */
}

h1::before {
    content: "";
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 100%;
    height: 100%;
    background-image: url("ispm.png"); /* Utilise le nom exact de ton fichier */
    background-size: contain;
    background-repeat: no-repeat;
    background-position: center;
    opacity: 0.25; /* Transparence pour garder le texte lisible */
    z-index: -1;
}

/* --- AJUSTEMENT DU FORMULAIRE --- */
form {
    background: rgba(245, 245, 220, 0.9);
    padding: 40px;
    border-radius: 20px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
    width: 100%;
    max-width: 400px;
    display: flex;
    flex-direction: column;
    backdrop-filter: blur(5px);
    margin-right:700px;
    /* margin-right: 700px;  <-- Supprimé pour centrer correctement */
}

        label {
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }

        /* Champs de saisie */
        input[type="text"], 
        input[type="password"] {
            padding: 12px;
            margin-bottom: 20px;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            width: 100%;
            box-sizing: border-box;
        }

        input[type="text"]:focus, 
        input[type="password"]:focus {
            border-color: #007bff;
            box-shadow: 0 0 8px rgba(0, 123, 255, 0.2);
            outline: none;
        }

        /* Gestion du mot de passe avec l'oeil */
        .password-container {
            position: relative;
            width: 100%;
        }

        #togglePassword {
            position: absolute;
            right: 15px;
            top: 38%;
            transform: translateY(-50%);
            cursor: pointer;
            font-size: 18px;
            z-index: 10;
        }

        /* Bouton de connexion */
        #submit {
            background-color: #312d2d;
            color: white;
            border: none;
            padding: 14px;
            border-radius: 10px;
            font-weight: bold;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s ease;
            width: 100%;
            margin-top: 10px;
        }

        #submit:hover {
            background-color: #d60c0c;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 86, 179, 0.3);
        }

        #submit:active {
            transform: translateY(0);
        }

        /* Pied de formulaire */
        p {
            text-align: center;
            margin-top: 25px;
            font-size: 14px;
            color: #555;
        }

        a {
            text-decoration: none;
            color: #312d2d;
            font-weight: bold;
            transition: color 0.3s ease;
        }

        a:hover {
            color: #b30000;
            text-decoration: underline;
        }
        span{
            color : #c91f19
        }
        .req { color: #ff4757; font-weight: 700; }

        @media(max-width: 480px) {
            body{
                background-image: url("fond3.jpg");
                background-size: cover;
                background-position: center;
                display: flex;
                justify-content: center;
                align-items: center;
                margin: 0;
                backdrop-filter: blur(25px);
                -webkit-backdrop-filter: blur(25px);
            }
            form {
                background: none;
                width: 90%;
                padding: 30px;
                backdrop-filter: none;
                box-shadow: none;
                margin-right: 0; /* Ajustement pour les petits écrans */
        }
            label{
                color: #fff;
            }
}
    </style>
</head>
<body>

    <form action="../fonction/traitement_login.php" method="POST">
        <h1>ZA<span>CHÈTE</span></h1>
        
        <label for="email">Email <span class="req">*</span></label>
        <input type="text" name="email" placeholder="Votre email" required>
        
        <label for="Mot_de_passe">Mot de passe <span class="req">*</span></label>
        <div class="password-container">
            <input type="password" name="Mot_de_passe" id="Mot_de_passe" placeholder="••••••••" required>
            <span id="togglePassword"><i class="fas fa-eye"></i></span>
        </div>
        
        <input type="submit" value="Se connecter" id="submit">
        
        <p>Vous n'avez pas de compte ? <a href="./inscription.php">S'inscrire</a></p>
    </form>

    <script>
        const toggleBtn = document.querySelector('#togglePassword');
        const passInput = document.querySelector('#Mot_de_passe');

        toggleBtn.addEventListener('click', function () {
            const isPassword = passInput.getAttribute('type') === 'password';
            passInput.setAttribute('type', isPassword ? 'text' : 'password');
            this.innerHTML = isPassword ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
        });
    </script>
    
</body>
</html>