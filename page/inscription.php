<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription | Zachète</title>
    <link rel="stylesheet" href="../css/all.min.css">
    <link rel="icon" type="image/png" size="32*32" href="favicon.png">

    
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            background-image:url("fond insc.png");
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
        }

        form {
            background-color: rgba(14, 12, 12, 0.12);
            backdrop-filter: blur(100px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.25);
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.18);
            width: 100%;
            max-width: 400px;
            margin-left: 500px;
        }

        /* --- MODIFICATION POUR LE TITRE AVEC LOGO --- */
h2 { 
    text-align: center; 
    color: #460808; 
    margin-bottom: 20px; 
    border-bottom: 2px solid #ff4757; 
    /* On augmente le padding pour laisser de la place au chapeau et au texte ISPM */
    padding: 60px 0 15px 0; 
    position: relative; 
    z-index: 1;
    /* On enlève overflow: hidden pour être sûr que rien ne soit coupé si on déborde un peu */
    overflow: visible; 
}

/* L'image ISPM placée derrière le texte */
h2::before {
    content: "";
    position: absolute;
    /* On étend l'arrière-plan un peu plus haut pour le chapeau */
    top: -20px; 
    left: 0; 
    right: 0; 
    bottom: 0;
    background-image: url("ispm.png"); 
    /* 'contain' force l'image à s'afficher ENTIÈREMENT sans être coupée */
    background-size: contain; 
    background-repeat: no-repeat;
    background-position: center;
    opacity: 0.3; 
    z-index: -1; 
}

        label {
            font-weight: 600;
            color: black;
            font-size: 14px;
            display: block;
            margin-top: 15px;
        }

        .req { color: #ff4757; font-weight: 700; }

        input[type="text"], 
        input[type="email"], 
        input[type="password"] {
            width: 100%;
            padding: 12px;
            margin-top: 5px;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-sizing: border-box;
            transition: 0.3s;
            font-size: 14px;
        }

        input:focus { border-color: #ff4757; outline: none; box-shadow: 0 0 5px rgba(255, 71, 87, 0.3); }

        .password-wrapper {
            position: relative;
            width: 100%;
            display: flex;
            align-items: center;
        }

        #togglePassword {
            position: absolute;
            right: 12px;
            top: 55%;
            transform: translateY(-50%);
            cursor: pointer;
            font-size: 18px;
            z-index: 10;
            user-select: none;
        }

        .genre-group {
            margin: 15px 0;
            display: flex;
            gap: 20px;
        }

        .genre-item { display: flex; align-items: center; gap: 5px; }

        input[type="submit"] {
            width: 100%;
            background-color: #312d2d;
            color: white;
            border: none;
            padding: 14px;
            border-radius: 8px;
            font-weight: bold;
            text-transform: uppercase;
            cursor: pointer;
            margin-top: 20px;
            transition: 0.3s;
        }

        input[type="submit"]:hover { background-color: #a22d37; transform: translateY(-2px); }

        .login-link { text-align: center; margin-top: 20px; font-size: 13px; }
        .login-link a { color: #312d2d; text-decoration: none; font-weight: bold; }
     a:hover {
            color: #b30000;
            text-decoration: underline;}

    @media(max-width: 480px){
        body{
            backdrop-filter: blur(25px);
            -webkit-backdrop-filter: blur(25px);
            display: flex;
            align-items: center;
            margin: 0;
        }

        form {
            background: none;
            margin-left: 0;
            width: 90%;
            padding: 20px;
            box-shadow: none;
            border: none;
            backdrop-filter: none;
            background-color: none;
            -webkit-backdrop-filter: none;
        }
    }
    
    </style>
</head>
<body>

    <form action="../fonction/traitement_insc.php" method="post" enctype="multipart/form-data"> 
        <h2>Rejoindre Zachète</h2>

        <label for="nom"><i class="fas fa-user"></i> Nom complet <span class="req">*</span></label>
        <input type="text" name="nom" id="nom" placeholder="Votre nom" required>

        <label for="email"><i class="fas fa-envelope"></i> Adresse email <span class="req">*</span></label>
        <input type="email" name="email" id="email" placeholder="Email@exemple.com" required>

        <label for="Mot_de_passe"><i class="fas fa-lock"></i> Mot de passe <span class="req">*</span></label>
        <div class="password-wrapper">
            <input type="password" name="Mot_de_passe" id="Mot_de_passe" placeholder="••••••••" required>
            <span id="togglePassword"><i class="fas fa-eye"></i></span>
        </div>

        <label>Genre</label>
        <div class="genre-group">
            <div class="genre-item">
                <input type="radio" id="homme" name="Genre" value="Homme" checked>
                <label for="homme" style="margin:0; font-weight:normal;">Homme</label>
            </div>
            <div class="genre-item">
                <input type="radio" id="Femme" name="Genre" value="Femme">
                <label for="Femme" style="margin:0; font-weight:normal;">Femme</label>
            </div>
        </div>

        <input type="submit" value="S'inscrire">

        <div class="login-link">
            Déjà un compte ? <a href="login.php">Connectez-vous</a>
        </div>
    </form>

    <script>
        const toggleBtn = document.querySelector('#togglePassword');
        const passInput = document.querySelector ('#Mot_de_passe');

        toggleBtn.addEventListener('click', function () {
            const isPassword = passInput.getAttribute('type') === 'password';
            passInput.setAttribute('type', isPassword ? 'text' : 'password');
            this.innerHTML = isPassword ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
        });
    </script>
</body>
</html>