<?php
// avvia o riprende la sessione utente
session_start(); 

//controllo se nella sessione ce gia l'user_id in tal vaso significa che e gia loggato e lo riporto alla home
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$errore = '';

//ora devo vedere se e stata chiamata col GET ( cioe la ho aperta e quindi non devo inviare nulla )
//se e POST allora mando i datas

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if ($email === '' || $password === '') {
        $errore = 'Inserisci email e password';
    } else {
        $host = getenv('DB_HOST') ?: 'db';
        $db   = getenv('MYSQL_DATABASE') ?: 'comunity';
        $user = getenv('MYSQL_USER') ?: 'user';
        $pass = getenv('MYSQL_PASSWORD') ?: 'password';

        try{
            //creo la connessione al db
            $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);

            //cerco l'utente
            //occhio alla sql injezione, metto er limit cosi non collassa tutto il db
            $stmt = $pdo->prepare("SELECT id, username, password_hash FROM utenti WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $utente = $stmt->fetch(PDO::FETCH_ASSOC);

            // verify password trasforma l'hash in chiaro, ma controlla i 2 hash che crea tra loto cosi e sicuro
            if($utente && password_verify($password, $utente['password_hash'])) {
                $_SESSION['user_id'] = $utente['id'];
                $_SESSION['username'] = $utente['username'];

                header('Location: index.php');
                exit;
            } else {
                $errore = "Email o password errati";
            }
        } catch (PDOException $e) {
            $errore = "Errore nel database";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accedi</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">

    <header class="topbar">
        <div>
            <h1>Bentornato nella community</h1>
            <h2>Accedi al tuo account</h2>
        </div>

        <button type="button" onclick="window.location.href='index.php'">
            Torna alla home
        </button>
    </header>

    <?php if ($errore !== ''): ?>
        <!-- htmlspecialchars() converte caratteri speciali HTML per evitare attacchi XSS -->
        <p class="errore"><?= htmlspecialchars($errore, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <!-- action="login.php" invia i dati a questa stessa pagina; method="post" li nasconde dall'URL -->
    <form class="form-box" action="login.php" method="post">

        <label for="email">Email:</label>
        <!-- Ripristino l'email digitata così l'utente non deve riscriverla se sbaglia password -->
        <input type="email" id="email" name="email"
               value="<?= htmlspecialchars($email ?? '', ENT_QUOTES, 'UTF-8') ?>"
               placeholder="La tua email" required>

        <label for="password">Password:</label>
        <input type="password" id="password" name="password"
               placeholder="La tua password" required>

        <div class="form-actions">
            <button type="submit">Accedi</button>
        </div>

    </form>

    <p>Non hai ancora un account? <a href="registrati.php">Registrati</a></p>

</div>

</body>
</html>