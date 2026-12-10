<?php
// Avvio la sessione anche qui: se l'utente è già loggato, non ha senso farlo registrare di nuovo.
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Variabili per mostrare eventuali messaggi di errore o conferma nell'HTML
$errore = '';
$successo = '';

// Controllo se la pagina è stata richiamata inviando il form (metodo POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recupero i campi del form; '?? ''' evita errori se una chiave non esiste.
    // trim() rimuove spazi inutili all'inizio e alla fine per username ed email.
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');

    // Per le password non uso trim(): lascio intatti eventuali spazi voluti dall'utente.
    $password = $_POST['password'] ?? '';
    $conferma_password = $_POST['conferma_password'] ?? '';

    // 1. Controllo che tutti i campi siano compilati
    if ($username === '' || $email === '' || $password === '' || $conferma_password === '') {
        $errore = 'Compila tutti i campi';
    }
    // 2. Controllo che l'email abbia un formato valido secondo lo standard di PHP
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errore = 'Inserisci un indirizzo email valido';
    }
    // 3. Controllo che password e conferma password siano identiche
    elseif ($password !== $conferma_password) {
        $errore = 'Le password non coincidono';
    }
    // 4. Controllo minimo di lunghezza password (buona pratica base)
    elseif (strlen($password) < 4) {
        $errore = 'La password deve avere almeno 4 caratteri';
    } else {
        // Leggo i parametri del database dall'ambiente Docker, con valori di fallback
        // nel caso una variabile non sia stata passata al container.
        $host = getenv('DB_HOST') ?: 'db';
        $db   = getenv('MYSQL_DATABASE') ?: 'comunity';
        $user = getenv('MYSQL_USER') ?: 'user';
        $pass = getenv('MYSQL_PASSWORD') ?: 'password';

        try {
            // Creo la connessione PDO con utf8mb4 e modalità eccezioni attiva
            $pdo = new PDO(
                "mysql:host=$host;dbname=$db;charset=utf8mb4",
                $user,
                $pass,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );

            // Controllo se esiste già un utente con lo stesso username oppure la stessa email.
            // Uso i segnaposto (?) con prepared statement per evitare SQL injection.
            $sqlChecker = 'SELECT id FROM utenti WHERE username = ? OR email = ? LIMIT 1';
            $stmtChecker = $pdo->prepare($sqlChecker);
            $stmtChecker->execute([$username, $email]);

            // fetch() restituisce una riga se trova un match, oppure false se è libero
            if ($stmtChecker->fetch()) {
                $errore = 'Username o email già utilizzati';
            } else {
                // Creo l'hash sicuro della password prima di salvarla nel database:
                // non si salva mai la password in chiaro.
                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                // Inserisco il nuovo utente nella tabella "utenti"
                $sqlInsert = 'INSERT INTO utenti (username, email, password_hash) VALUES (?, ?, ?)';
                $stmtInsert = $pdo->prepare($sqlInsert);
                $stmtInsert->execute([$username, $email, $password_hash]);

                $successo = 'Registrazione avvenuta con successo! Ora puoi accedere.';

                // Pulisco username ed email così non restano precompilati dopo la registrazione riuscita
                $username = '';
                $email = '';
            }
        } catch (PDOException $e) {
            // Intercetto eventuali errori di connessione o query SQL
            $errore = 'Errore nella connessione al database: ' . $e->getMessage();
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

    <!-- Mostro l'eventuale messaggio di errore sanificato con htmlspecialchars() -->
    <?php if ($errore !== ''): ?>
        <div class="error">
            <?php echo htmlspecialchars($errore, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <!-- Mostro l'eventuale messaggio di successo -->
    <?php if ($successo !== ''): ?>
        <div class="success">
            <?php echo htmlspecialchars($successo, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <!-- Il form invia i dati a questa stessa pagina tramite POST -->
    <form class="form-box" action="registrati.php" method="post">

        <label for="username">Username:</label>
        <!-- Ripristino lo username inserito se c'è un errore, così l'utente non deve riscriverlo -->
        <input type="text" id="username" name="username"
               value="<?php echo htmlspecialchars($username ?? '', ENT_QUOTES, 'UTF-8'); ?>"
               placeholder="Scegli uno username" required>

        <label for="email">Email:</label>
        <input type="email" id="email" name="email"
               value="<?php echo htmlspecialchars($email ?? '', ENT_QUOTES, 'UTF-8'); ?>"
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