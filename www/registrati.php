<?php

    $errore = '';
    $successo = '';

    if($_SERVER['REQUEST_METHOD'] == 'POST') //prendo dal form post
    {
        //prendo i dati che mi servono
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $conferma_password = trim($_POST['conferma_password'] ?? '');

        if($username == '' || $email == '' || $password == '' || $conferma_password == '')
        {
            $errore = "Compila tutti i campi";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) //filter_var serve a validare o sanificare una stringa, la seconda variabile serve a capire in quale standard muoversi, in questo caso uso lo standard per le mail
        {
            $errore = "Inserisci un indirizzo email valido";
        } elseif ($password != $conferma_password)
        {
            $errore = "Le password non coincidono";
        } else 
        {
            $host = getenv('DB_HOST');
            $db = getenv('MYSQL_DATABASE');
            $user = getenv('MYSQL_USER');
            $pass = getenv('MYSQL_PASSWORD');

            try
            {
                $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);

                //prima controllo se esiste gia nel DB
                $sqlChecker = "SELECT id FROM utenti WHERE username = ? OR email = ?";
                $stmtChecker = $pdo->prepare($sqlChecker);
                $stmtChecker->execute([$username, $email]);

                //se esiste almeno un valore depefforza che lo pacco
                if ($stmtChecker->fetch()) {
                    $errore = "Username o email già utilizzati";
                } else
                {
                    //prima hash delle pwd
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);

                    $sqlInsert = "INSERT INTO utenti (username, email, password_hash) VALUES (?, ?, ?)";
                    $stmtInsert = $pdo->prepare($sqlInsert);
                    $stmtInsert->execute([$username, $email, $password_hash]);

                    $successo = "Registrazione avvenuta con successo";
                }

            }
            catch(PDOException $e)
            {
                $errore = "Errore nella connessione al database: " . $e->getMessage();
            }
        }
    }
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrazione</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">

    <header class="topbar">
        <div>
            <h1>Entra nella community</h1>
            <h2>Crea il tuo account</h2>
        </div>

        <button type="button" onclick="window.location.href='index.php'">
            Torna alla home
        </button>
    </header>

    <?php if ($errore != ""): ?>
        <div class="error">
            <?php echo $errore; ?>
        </div>
    <?php endif; ?>

    <?php if ($successo != ""): ?>
        <div class="success">
            <?php echo $successo; ?>
        </div>
    <?php endif; ?>

    <form class="form-box" action="registrati.php" method="post">

        <label for="username">Username:</label>
        <input type="text" id="username" name="username"
               placeholder="Scegli uno username" required>

        <label for="email">Email:</label>
        <input type="email" id="email" name="email"
               placeholder="La tua email" required>

        <label for="password">Password:</label>
        <input type="password" id="password" name="password"
               placeholder="Scegli una password" required>

        <label for="conferma_password">Conferma password:</label>
        <input type="password" id="conferma_password"
               name="conferma_password"
               placeholder="Ripeti la password" required>

        <div class="form-actions">
            <button type="submit">Registrati</button>
        </div>

    </form>

    <p>Hai già un account? <a href="login.php">Accedi</a></p>

</div>

</body>
</html>
